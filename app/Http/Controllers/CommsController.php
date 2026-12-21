<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Message;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Mailer;
use App\Support\Notify;
use App\Support\RateLimit;
use App\Support\UserError;
use Illuminate\Http\Request;

class CommsController extends Controller
{
    private const AUD = ['STUDENT' => 'STUDENTS', 'TEACHER' => 'TEACHERS', 'PARENT' => 'PARENTS'];

    public function announcements()
    {
        $u = $this->user();
        $items = Announcement::with('author:id,name')->when(!$u->isAdmin(), fn ($q) => $q->whereIn('audience', ['ALL', self::AUD[$u->role] ?? 'ALL']))->latest('created_at')->limit(50)->get();
        return view('comms.announcements', ['u' => $u, 'items' => $items]);
    }

    public function announce(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $d = $r->validate(['title' => 'required|string|min:3|max:150', 'body' => 'required|string|min:3|max:5000', 'audience' => 'required|in:ALL,STUDENTS,TEACHERS,PARENTS']);
            $a = Announcement::create($d + ['author_id' => $me->id]);
            $roles = ['ALL' => ['STUDENT', 'TEACHER', 'PARENT'], 'STUDENTS' => ['STUDENT'], 'TEACHERS' => ['TEACHER'], 'PARENTS' => ['PARENT']][$d['audience']];
            $users = User::whereIn('role', $roles)->where('status', 'ACTIVE')->get(['id', 'email']);
            Notify::inApp($users->pluck('id')->all(), 'announcement', $d['title'], mb_substr($d['body'], 0, 200), '/announcements');
            if ($r->boolean('email')) foreach ($users as $x) Mailer::send($x->email, $d['title'], $d['body']);
            Activity::log($me->id, 'announcement.create', 'Announcement', $a->id, ['audience' => $d['audience'], 'recipients' => $users->count()]);
            return "Sent to {$users->count()} people.";
        });
    }

    public function messages(Request $r)
    {
        $u = $this->user();
        if ($u->isAdmin() && $r->filled('log')) {
            return view('comms.log', ['u' => $u, 'all' => Message::with('sender:id,name,role', 'recipient:id,name,role')->latest('created_at')->limit(200)->get()]);
        }
        $contacts = Access::contacts($u);
        $last = [];
        foreach (Message::where('sender_id', $u->id)->orWhere('recipient_id', $u->id)->latest('created_at')->limit(300)->get() as $m) {
            $other = $m->sender_id === $u->id ? $m->recipient_id : $m->sender_id;
            $last[$other] ??= $m;
        }
        $people = $contacts->sortByDesc(fn ($p) => isset($last[$p->id]) ? $last[$p->id]->created_at->getTimestamp() : 0)->values();
        $other = $r->filled('to') ? $people->firstWhere('id', $r->query('to')) : null;
        $thread = collect();
        if ($other) {
            $thread = Message::where(fn ($q) => $q->where('sender_id', $u->id)->where('recipient_id', $other->id))
                ->orWhere(fn ($q) => $q->where('sender_id', $other->id)->where('recipient_id', $u->id))->oldest('created_at')->limit(200)->get();
            Message::where('sender_id', $other->id)->where('recipient_id', $u->id)->whereNull('read_at')->update(['read_at' => now('UTC')]);
        }
        return view('comms.messages', compact('u', 'people', 'last', 'other', 'thread'));
    }

    public function send(Request $r)
    {
        $me = $this->user();
        return $this->act(function () use ($r, $me) {
            if (!RateLimit::attempt("msg:{$me->id}", 30, 600)) throw new UserError("You're sending messages too quickly. Please wait a few minutes.");
            $to = $r->text('to');
            $body = trim($r->text('body'));
            if ($body === '') throw new UserError('Write a message.');
            if (mb_strlen($body) > 4000) throw new UserError('That message is too long.');
            if (!Access::contacts($me)->contains('id', $to)) abort(403, "You can't message this person.");
            Message::create(['sender_id' => $me->id, 'recipient_id' => $to, 'body' => $body]);
            Notify::inApp([$to], 'message', "New message from {$me->name}", mb_substr($body, 0, 140), "/messages?to={$me->id}");
            return redirect("/messages?to=$to");
        });
    }

    public function notifications()
    {
        $u = $this->user();
        $items = AppNotification::where('user_id', $u->id)->latest('created_at')->limit(100)->get();
        // Opening the page marks everything as read; this visit still shows which ones were new.
        AppNotification::where('user_id', $u->id)->whereNull('read_at')->update(['read_at' => now('UTC')]);
        return view('comms.notifications', ['u' => $u, 'items' => $items]);
    }

    /** Opening a notification marks it as read, then goes to the page it points to (same-site paths only). */
    public function openNotification(string $id)
    {
        $n = AppNotification::where('id', $id)->where('user_id', $this->user()->id)->first();
        if (!$n) return redirect('/notifications');
        if (!$n->read_at) $n->update(['read_at' => now('UTC')]);
        return redirect($n->link && str_starts_with($n->link, '/') && !str_starts_with($n->link, '//') ? $n->link : '/notifications');
    }

    public function readAll()
    {
        AppNotification::where('user_id', $this->user()->id)->whereNull('read_at')->update(['read_at' => now('UTC')]);
        return back();
    }
}
