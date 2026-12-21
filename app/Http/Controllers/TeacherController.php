<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAudit;
use App\Models\User;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Scheduling;
use App\Support\Settings;
use App\Support\Stats;
use App\Support\Trials;
use App\Support\UserError;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    public function index(Request $r)
    {
        $this->admin();
        [$start, $end] = Fmt::monthRange(Fmt::monthKey());
        $q = User::where('role', 'TEACHER')->whereIn('status', ['ACTIVE', 'SUSPENDED'])->with('teacherProfile')
            ->withCount(['teacherEnrollments as students' => fn ($e) => $e->where('status', 'ACTIVE'),
                'teachingSessions as classes' => fn ($s) => $s->where('status', 'COMPLETED')->where('start_at', '>=', $start)->where('start_at', '<', $end)])
            ->orderBy('name');
        if ($r->filled('q')) { $t = '%' . $r->query('q') . '%'; $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('email', 'like', $t)); }
        $teachers = $q->get();
        if ($r->filled('course')) $teachers = $teachers->filter(fn ($t) => $t->teacherProfile?->teaches($r->query('course')))->values();
        $scores = [];
        foreach (SessionAudit::whereNotNull('reviewed_at')->with('session:id,teacher_id')->get() as $a) {
            foreach (['punctuality', 'teaching_quality', 'conduct', 'engagement'] as $k) if ($a->$k !== null) $scores[$a->session->teacher_id][] = $a->$k;
        }
        return view('teachers.index', ['teachers' => $teachers, 'courses' => Course::pluck('name', 'id'), 'scores' => $scores, 'trialStats' => Trials::statsByTeacher(),
            'cur' => Settings::get('academy.payrollCurrency'), 'sp' => $r->query()]);
    }

    public function show(string $id)
    {
        $u = $this->admin();
        $t = User::with(['teacherProfile', 'teacherEnrollments' => fn ($q) => $q->where('status', 'ACTIVE')->with('student:id,name', 'course:id,name'), 'payouts' => fn ($q) => $q->orderByDesc('period')->limit(6)])->find($id);
        if (!$t || $t->role !== 'TEACHER') abort(404);
        $att = Attendance::whereHas('session', fn ($q) => $q->where('teacher_id', $id)->where('start_at', '>=', now('UTC')->subDays(30)))->pluck('status');
        return view('teachers.show', [
            'u' => $u, 't' => $t, 'p' => $t->teacherProfile, 'courses' => Course::orderBy('name')->get(['id', 'name']),
            'upcoming' => ClassSession::with('course:id,name', 'students:id,name')->where('teacher_id', $id)->where('status', 'SCHEDULED')->where('start_at', '>=', now('UTC'))->orderBy('start_at')->limit(8)->get(),
            'audits' => SessionAudit::with('session.course:id,name')->whereHas('session', fn ($q) => $q->where('teacher_id', $id))->latest('updated_at')->limit(8)->get(),
            'flagged' => SessionAudit::with('session.course:id,name', 'session.students:id,name')->where('flagged', true)->whereHas('session', fn ($q) => $q->where('teacher_id', $id))->latest('updated_at')->get(),
            'attRate' => Stats::rate(array_count_values($att->all())), 'teacherAbsent' => $att->filter(fn ($s) => $s === 'TEACHER_ABSENT')->count(),
            'cur' => Settings::get('academy.payrollCurrency'),
        ]);
    }

    /** Teacher pay: per class hour or a fixed monthly salary. Only the chosen amount is saved, so switching keeps the other on file. */
    public static function parsePay(Request $r): array
    {
        $type = $r->input('payType', 'HOURLY');
        if (!in_array($type, ['HOURLY', 'MONTHLY'], true)) throw new UserError('Choose per hour or fixed monthly salary.');
        $hourly = $type === 'HOURLY';
        $label = $hourly ? 'hourly rate' : 'monthly salary';
        $v = $r->input($hourly ? 'rate' : 'salary');
        if (!is_numeric($v) || $v <= 0) throw new UserError("Enter the $label.");
        if ($v > 10000000) throw new UserError("The $label looks too large.");
        $cents = (int) round($v * 100);
        return $hourly ? ['pay_type' => $type, 'rate_cents_per_hour' => $cents] : ['pay_type' => $type, 'monthly_salary_cents' => $cents];
    }

    public function update(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $t = User::where('role', 'TEACHER')->findOrFail($id);
            $room = null;
            if ($r->filled('meetRoom') && !($room = Scheduling::meetUrl($r->text('meetRoom')))) throw new UserError('The Meet room must be a Google Meet link, like https://meet.google.com/abc-defg-hij');
            $data = self::parsePay($r) + ['course_ids' => array_values(array_filter((array) $r->input('courseIds', []))), 'availability' => $r->input('availability') ?: null, 'meet_room' => $room];
            $t->teacherProfile()->updateOrCreate(['user_id' => $t->id], $data);
            $filled = Scheduling::fillFromRoom($t->id);
            Activity::log($me->id, 'teacher.update', 'User', $id, $data + ['classesGivenRoom' => $filled]);
            return 'Teacher updated.' . ($filled ? " $filled upcoming " . ($filled === 1 ? 'class now uses' : 'classes now use') . ' their Meet room.' : '');
        });
    }
}
