<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\FeePlan;
use App\Models\TrialRequest;
use App\Models\User;
use App\Support\Activity;
use App\Support\Currency;
use App\Support\Fmt;
use App\Support\Mailer;
use App\Support\Notify;
use App\Support\Scheduling;
use App\Support\Settings;
use App\Support\Trials;
use App\Support\UserError;
use Illuminate\Http\Request;

class TrialController extends Controller
{
    public const TABS = [
        'new' => ['New requests', ['REQUESTED']], 'scheduled' => ['Scheduled', ['SCHEDULED']], 'decide' => ['Decide', ['COMPLETED']],
        'converted' => ['Converted', ['CONVERTED']], 'lost' => ['Not converted', ['NOT_CONVERTED', 'NO_SHOW']],
    ];

    public function index(Request $r)
    {
        $u = $this->admin();
        $tab = array_key_exists($r->query('tab'), self::TABS) ? $r->query('tab') : 'new';
        $trials = TrialRequest::with(['student.studentProfile.parent', 'course', 'teacher:id,name', 'session'])->whereIn('status', self::TABS[$tab][1])
            ->orderBy('created_at', $tab === 'new' ? 'asc' : 'desc')->limit(100)->get();
        $extra = $trials->mapWithKeys(function ($t) use ($tab) {
            $billing = $tab === 'decide' ? Currency::forStudent($t->student_id) : null;
            return [$t->id => [
                'suggestions' => $tab === 'new' ? Trials::suggest($t->course_id, $t->prefer_female_teacher) : [],
                'billing' => $billing,
                'plans' => $billing ? FeePlan::where('course_id', $t->course_id)->where('currency', $billing['currency'])->where('active', true)->get() : collect(),
            ]];
        });
        $recent = TrialRequest::where('created_at', '>=', now('UTC')->subDays(30))->pluck('status');
        $decided = $recent->filter(fn ($s) => in_array($s, Trials::DECIDED, true))->count();
        return view('trials.index', [
            'u' => $u, 'tab' => $tab, 'trials' => $trials, 'extra' => $extra,
            'counts' => TrialRequest::groupBy('status')->selectRaw('status, count(*) c')->pluck('c', 'status'),
            'recent' => $recent->count(), 'decided30' => $decided, 'converted30' => $recent->filter(fn ($s) => $s === 'CONVERTED')->count(),
            'stats' => Trials::statsByTeacher(), 'teachers' => User::where('role', 'TEACHER')->where('status', 'ACTIVE')->with('teacherProfile')->orderBy('name')->get(),
        ]);
    }

    /** Books the free trial: activates the student's account, creates the trial class (with Meet link) and briefs the teacher. */
    public function schedule(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $trial = TrialRequest::with('student.studentProfile.parent', 'course')->find($r->text('trialId'));
            if (!$trial) throw new UserError('Trial not found.');
            if ($trial->status !== 'REQUESTED') throw new UserError('This trial is already scheduled.');
            $teacher = User::where('id', $r->input('teacherId'))->where('role', 'TEACHER')->where('status', 'ACTIVE')->first();
            if (!$teacher) throw new UserError('Choose a teacher.');
            $s = $trial->student;
            $tz = $r->input('timezone') ?: $s->timezone;
            $startAt = Fmt::zonedToUtc($r->input('date') . ' ' . $r->input('time'), $tz);
            if (!$startAt) throw new UserError('Pick a valid date and time.');
            if ($startAt->isPast()) throw new UserError('That time is in the past. Pick a future date and time.');
            $dur = (int) $r->input('durationMin', 30);
            if ($dur < 15 || $dur > 90) throw new UserError('Choose a length between 15 and 90 minutes.');
            if ($c = Scheduling::findClash($teacher->id, $startAt, $dur)) throw new UserError("{$teacher->name} already has \"{$c->title}\" at " . Fmt::dt($c->start_at, $tz) . '.');

            if ($s->status !== 'ACTIVE') $s->forceFill(['status' => 'ACTIVE', 'approved_at' => now('UTC')])->save();
            $session = ClassSession::create(['title' => "Free trial — {$trial->course->name} — {$s->name}", 'course_id' => $trial->course_id, 'teacher_id' => $teacher->id,
                'start_at' => $startAt, 'duration_min' => $dur, 'is_trial' => true]);
            $session->students()->attach($s->id);
            $trial->update(['status' => 'SCHEDULED', 'teacher_id' => $teacher->id, 'session_id' => $session->id, 'scheduled_at' => now('UTC')]);
            $meet = Scheduling::attachMeet($session->id);

            $academy = Settings::get('academy.name');
            $p = $s->studentProfile;
            $family = implode("\n", ['Assalamu alaikum ' . ($p?->parent?->name ?? $p?->guardian_name ?? $s->name) . ',', '',
                "{$s->name}'s free trial class for {$trial->course->name} is booked:",
                Fmt::dt($startAt, $s->timezone) . ' (' . Fmt::tzLabel($s->timezone) . "), $dur minutes, with {$teacher->name}.", '',
                'Sign in at ' . url('/login') . ' and press "Join class" up to 10 minutes before the start.', '', 'JazakAllah khair,', $academy]);
            Mailer::send(array_filter([$s->email, $p?->parent?->email ?? $p?->guardian_email]), 'Your free trial class is booked', $family);
            Notify::inApp([$s->id], 'trial', 'Your free trial class is booked', Fmt::dt($startAt, $s->timezone) . " with {$teacher->name}", "/classes/{$session->id}");
            $brief = implode("\n", array_merge(["Assalamu alaikum {$teacher->name},", '',
                'You have a FREE TRIAL class: ' . Fmt::dt($startAt, $teacher->timezone) . " ($dur min), {$trial->course->name}.",
                "Student: {$s->name}" . ($p?->age ? ", {$p->age} years" : '') . ($s->country ? ", {$s->country}" : '') . '. Level: ' . ($p?->current_level ?? 'not given') . '.'],
                $p?->guardian_name ? ["Parent/guardian: {$p->guardian_name}" . ($p->guardian_relation ? " ({$p->guardian_relation})" : '') . '.'] : [],
                ['', 'This is the family\'s first impression of Al-Suffa: join 5 minutes early, greet warmly, find their level gently, give one small win, and explain what regular classes would look like.',
                    'After the class, fill in the short trial assessment on the class page.']));
            Notify::inApp([$teacher->id], 'trial', 'Free trial class booked — first impressions matter', "{$s->name}, " . Fmt::dt($startAt, $teacher->timezone), "/classes/{$session->id}");
            Mailer::send($teacher->email, "Free trial class: {$s->name}, " . Fmt::dt($startAt, $teacher->timezone, 'D j M, g:i A'), $brief);
            Activity::log($me->id, 'trial.schedule', 'TrialRequest', $trial->id, ['teacherId' => $teacher->id, 'sessionId' => $session->id, 'meet' => $meet]);
            return "Trial booked with {$teacher->name}" . ($meet ? '; Meet link and invites sent.' : '. (No Meet link: connect Google in Settings.)');
        });
    }

    /** Teacher (or admin) records how the trial went. */
    public function assess(Request $r)
    {
        $me = $this->need('ADMIN', 'TEACHER');
        return $this->act(function () use ($r, $me) {
            $trial = TrialRequest::with('student', 'session')->find($r->text('trialId'));
            if (!$trial?->session) throw new UserError('Trial class not found.');
            if (!$me->isAdmin() && $trial->session->teacher_id !== $me->id) abort(403, 'Not your trial.');
            if (!in_array($trial->status, ['SCHEDULED', 'COMPLETED'], true)) throw new UserError('This trial has already been decided.');
            $d = $r->validate(['levelFound' => 'required|string|min:2|max:300', 'recommendation' => 'required|string|min:2|max:300', 'interest' => 'required|in:HIGH,MEDIUM,LOW', 'teacherNotes' => 'nullable|string|max:2000'],
                ['levelFound.*' => "Describe the student's level.", 'recommendation.*' => 'Recommend a course and how many classes a week.', 'interest.*' => 'Choose how interested the family seemed.']);
            $trial->update(['level_found' => $d['levelFound'], 'recommendation' => $d['recommendation'], 'interest' => $d['interest'], 'teacher_notes' => $d['teacherNotes'] ?? null, 'status' => 'COMPLETED', 'completed_at' => now('UTC')]);
            if ($trial->session->status === 'SCHEDULED') $trial->session->update(['status' => 'COMPLETED']);
            Notify::inApp(Notify::adminIds(), 'trial', 'Trial assessed — decide next step', "{$trial->student->name}: {$d['recommendation']} (interest " . strtolower($d['interest']) . ')', '/trials?tab=decide');
            Notify::academy("Trial assessed: {$trial->student->name}", "Level: {$d['levelFound']}\nRecommendation: {$d['recommendation']}\nInterest: {$d['interest']}\n" . ($d['teacherNotes'] ?? ''), '/trials?tab=decide');
            Activity::log($me->id, 'trial.assess', 'TrialRequest', $trial->id, $d);
            return 'Assessment saved. The academy will follow up with the family.';
        });
    }

    /** Convert to a paying student (enrolment in local currency), not converted, or no-show. */
    public function decide(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $trial = TrialRequest::with('student', 'course')->find($r->text('trialId'));
            if (!$trial) throw new UserError('Trial not found.');
            if (in_array($trial->status, Trials::DECIDED, true)) throw new UserError('This trial has already been decided.');
            $decision = $r->input('decision');
            if (!in_array($decision, Trials::DECIDED, true)) throw new UserError('Choose an outcome.');
            $note = trim($r->text('outcomeNote')) ?: null;
            if ($decision !== 'CONVERTED' && !$note) throw new UserError('Add a short reason.');
            if ($decision === 'CONVERTED') {
                $courseId = $r->input('courseId') ?: $trial->course_id;
                $teacherId = $r->input('teacherId') ?: $trial->teacher_id;
                if (!$teacherId) throw new UserError('Choose a teacher.');
                StudentController::assertNotEnrolled($trial->student_id, $courseId);
                $planId = $r->input('feePlanId') ?: Currency::defaultPlanId($trial->student_id, $courseId);
                Enrollment::create(['student_id' => $trial->student_id, 'teacher_id' => $teacherId, 'course_id' => $courseId, 'fee_plan_id' => $planId, 'schedule' => $r->input('schedule') ?: null]);
                if ($trial->student->status !== 'ACTIVE') $trial->student->forceFill(['status' => 'ACTIVE', 'approved_at' => now('UTC')])->save();
                Notify::inApp([$teacherId], 'trial', 'Your trial student joined', "{$trial->student->name} enrolled after the free trial. JazakAllah khair!", "/students/{$trial->student_id}");
            }
            $trial->update(['status' => $decision, 'outcome_note' => $note, 'decided_at' => now('UTC'), 'decided_by_id' => $me->id]);
            Activity::log($me->id, 'trial.' . strtolower($decision), 'TrialRequest', $trial->id, ['outcomeNote' => $note]);
            return $decision === 'CONVERTED' ? "{$trial->student->name} is now enrolled. Schedule their classes from the student page." : 'Outcome saved.';
        });
    }

    /** A teacher's own free-trial classes. */
    public function mine()
    {
        $u = $this->user();
        if ($u->isAdmin()) return redirect('/trials');
        $this->need('TEACHER');
        $trials = TrialRequest::with('student.studentProfile', 'course', 'session')->where('teacher_id', $u->id)->whereNotNull('session_id')->latest('scheduled_at')->limit(100)->get();
        $due = fn ($t) => $t->status === 'SCHEDULED' && $t->session && $t->session->start_at->isPast();
        $toAssess = $trials->filter($due);
        $upcoming = $trials->filter(fn ($t) => $t->status === 'SCHEDULED' && !$due($t))->sortBy(fn ($t) => $t->session->start_at);
        $rest = $trials->filter(fn ($t) => $t->status !== 'SCHEDULED');
        return view('trials.mine', ['u' => $u, 'rows' => $toAssess->concat($upcoming)->concat($rest), 'toAssess' => $toAssess->count(), 'due' => $due]);
    }
}
