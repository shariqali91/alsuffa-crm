<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Message;
use App\Models\SessionAudit;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Mailer;
use App\Support\Notify;
use App\Support\Settings;
use App\Support\UserError;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    private const PER = 30;
    public const SCORES = ['punctuality' => 'Punctuality', 'teaching_quality' => 'Teaching quality', 'conduct' => 'Conduct', 'engagement' => 'Student engagement'];

    public function index(Request $r)
    {
        $u = $this->user();
        $q = Access::scopeAudits(ClassSession::query(), $u)->where('status', 'COMPLETED')
            ->where(fn ($w) => $w->whereNotNull('recording_url')->orWhereNotNull('transcript_text')->orWhereHas('audit'));
        if ($r->filled('teacher') && $u->isAdmin()) $q->where('teacher_id', $r->query('teacher'));
        if ($r->filled('flagged')) $q->whereHas('audit', fn ($a) => $a->where('flagged', true));
        if ($r->query('reviewed') === 'no') $q->doesntHave('audit');
        if ($r->query('reviewed') === 'yes') $q->whereHas('audit', fn ($a) => $a->whereNotNull('reviewed_at'));
        if ($r->filled('q')) { $t = '%' . $r->query('q') . '%'; $q->where(fn ($w) => $w->where('transcript_text', 'like', $t)->orWhere('ai_summary', 'like', $t)); }
        $page = max(1, (int) $r->query('page', 1));
        $total = (clone $q)->count();
        return view('audits.index', [
            'u' => $u, 'sp' => $r->query(), 'page' => $page, 'pages' => (int) ceil($total / self::PER),
            'sessions' => $q->with('course:id,name', 'teacher:id,name', 'students:id,name', 'audit')->latest('start_at')->skip(($page - 1) * self::PER)->take(self::PER)->get(),
            'teachers' => $u->isAdmin() ? User::where('role', 'TEACHER')->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(Request $r, string $id)
    {
        $u = $this->user();
        $s = Access::scopeAudits(ClassSession::query(), $u)->with(['course', 'teacher', 'students', 'attendance', 'audit.reviewer:id,name'])->find($id);
        if (!$s) abort(404);
        $a = $s->audit;
        $consents = \App\Models\RecordingConsent::where('session_id', $id)->pluck('user_id')->all();
        $flagText = '';
        if ($a?->flagged) {
            $scores = collect(self::SCORES)->filter(fn ($l, $k) => $a->$k !== null)->map(fn ($l, $k) => "$l {$a->$k}/5")->join(', ');
            $flagText = implode("\n", array_merge(["Assalamu alaikum {$s->teacher->name},", '',
                'Your class on ' . Fmt::dt($s->start_at, $s->teacher->timezone) . " ({$s->course->name} with {$s->students->pluck('name')->join(', ')}) was flagged during the quality review.", '',
                'Reason: ' . ($a->flag_reason ?? '—')], $scores ? ["Scores: $scores"] : [], $a->notes ? ["Reviewer notes: {$a->notes}"] : [],
                ['', "Please keep this in mind for your next classes, and reply if you'd like to discuss it.", '', 'JazakAllah khair,', $u->name ?? Settings::get('academy.name')]));
        }
        return view('audits.show', ['u' => $u, 's' => $s, 'a' => $a, 'admin' => $u->isAdmin(), 'consents' => $consents, 'flagText' => $flagText, 'q' => $r->query('q'),
            'teacherPhone' => \App\Support\Progress::waNumber($s->teacher->phone)]);
    }

    public function save(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $s = ClassSession::findOrFail($id);
            $d = [];
            foreach (array_keys(self::SCORES) as $k) {
                $v = $r->input($k);
                if ($v !== null && $v !== '' && (!ctype_digit((string) $v) || $v < 1 || $v > 5)) throw new UserError('Scores go from 1 to 5.');
                $d[$k] = $v === null || $v === '' ? null : (int) $v;
            }
            $d['flagged'] = $r->boolean('flagged');
            $d['flag_reason'] = mb_substr(trim($r->text('flagReason')), 0, 500) ?: null;
            $d['notes'] = mb_substr(trim($r->text('notes')), 0, 5000) ?: null;
            if ($d['flagged'] && !$d['flag_reason']) throw new UserError('Add a reason when flagging a class.');
            $before = SessionAudit::where('session_id', $id)->first();
            SessionAudit::updateOrCreate(['session_id' => $id], $d + ['reviewer_id' => $me->id, 'reviewed_at' => now('UTC')]);
            if ($d['flagged'] && !$before?->flagged) Notify::inApp([$s->teacher_id], 'audit.flag', 'A class review needs your attention', $d['flag_reason'] ?? '', "/audits/$id");
            Activity::log($me->id, $d['flagged'] ? 'audit.flag' : 'audit.review', 'ClassSession', $id, $d);
            return 'Review saved.';
        });
    }

    /** Admin tells the teacher why a class was flagged: a message, a notification and an email; the review records when. */
    public function notifyTeacher(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $body = trim($r->text('body'));
            if (mb_strlen($body) < 10) throw new UserError('Write a short message for the teacher.');
            $body = mb_substr($body, 0, 4000);
            $s = ClassSession::with('teacher', 'audit')->find($id);
            if (!$s?->audit?->flagged) throw new UserError("This class isn't flagged.");
            $link = Settings::get('audit.teacherCanView') ? "/audits/$id" : "/messages?to={$me->id}";
            Message::create(['sender_id' => $me->id, 'recipient_id' => $s->teacher_id, 'body' => $body]);
            Notify::inApp([$s->teacher_id], 'audit.flag.message', 'Message about a flagged class', mb_substr($body, 0, 160), $link);
            Mailer::send($s->teacher->email, 'About your class review', $body);
            $s->audit->update(['teacher_notified_at' => now('UTC')]);
            Activity::log($me->id, 'audit.flag.notify-teacher', 'ClassSession', $id, ['teacherId' => $s->teacher_id]);
            return "Sent to {$s->teacher->name}: in Messages, notifications and email.";
        });
    }
}
