<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonReport;
use App\Models\RecordingConsent;
use App\Models\ScheduleChange;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use App\Support\ClassRecord;
use App\Support\Fmt;
use App\Support\Google;
use App\Support\Notify;
use App\Support\Scheduling;
use App\Support\Settings;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClassController extends Controller
{
    private const PER = 25;
    public const STATUSES = ['PRESENT', 'LATE', 'ABSENT', 'EXCUSED', 'TEACHER_ABSENT', 'CANCELLED'];

    public function index(Request $r)
    {
        $u = $this->user();
        $view = $r->query('view', 'upcoming');
        $page = max(1, (int) $r->query('page', 1));
        $q = Access::scopeSessions(ClassSession::query(), $u);
        if ($view === 'upcoming') $q->where('start_at', '>=', now('UTC')->subHour());
        if ($view === 'past') $q->where('start_at', '<', now('UTC'));
        if ($r->filled('teacher') && $u->isAdmin()) $q->where('teacher_id', $r->query('teacher'));
        if ($r->filled('course')) $q->where('course_id', $r->query('course'));
        if ($r->filled('status')) $q->where('status', $r->query('status'));
        if ($from = Fmt::validDate($r->query('from'))) $q->where('start_at', '>=', $from . ' 00:00:00');
        if ($to = Fmt::validDate($r->query('to'))) $q->where('start_at', '<', \Carbon\Carbon::parse($to)->addDay()->format('Y-m-d 00:00:00'));
        if ($r->filled('trial')) $q->where('is_trial', true);
        if ($r->filled('q')) {
            $term = '%' . $r->query('q') . '%';
            $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhereHas('students', fn ($s) => $s->where('name', 'like', $term)));
        }
        $total = (clone $q)->count();
        $sessions = $q->with(['course:id,name', 'teacher:id,name', 'students:id,name', 'attendance:id,session_id,user_id,status'])
            ->orderBy('start_at', $view === 'past' ? 'desc' : 'asc')->skip(($page - 1) * self::PER)->take(self::PER)->get();
        // Students and parents only see their own family's names, never classmates' (privacy of minors).
        $mine = $u->isStaff() ? null : (Access::visibleStudentIds($u) ?? []);
        return view('classes.index', [
            'u' => $u, 'sessions' => $sessions, 'view' => $view, 'page' => $page, 'pages' => (int) ceil($total / self::PER), 'mine' => $mine,
            'teachers' => $u->isAdmin() ? User::where('role', 'TEACHER')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name']) : collect(),
            'courses' => Course::orderBy('name')->get(['id', 'name']), 'sp' => $r->query(),
        ]);
    }

    public function create(Request $r)
    {
        $u = $this->admin();
        return view('classes.create', [
            'u' => $u, 'googleOn' => Google::configured(), 'defaultEnrollment' => $r->query('enrollment'),
            'enrollments' => Enrollment::with('student:id,name,timezone', 'teacher:id,name', 'course:id,name')->where('status', 'ACTIVE')->get()->sortBy('student.name'),
            'teachers' => User::where('role', 'TEACHER')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name']),
            'courses' => Course::where('active', true)->get(['id', 'name']),
            'students' => User::where('role', 'STUDENT')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name', 'timezone']),
        ]);
    }

    /** Creates a one-off or weekly recurring class (1:1 via an enrolment, or a group). */
    public function store(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $d = $r->validate([
                'mode' => 'required|in:enrollment,group', 'date' => ['required', 'regex:/^\d{4}-\d{2}-\d{2}$/'], 'time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
                'timezone' => 'required|string', 'durationMin' => 'required|integer|min:10|max:240', 'repeat' => 'in:none,weekly',
                'weeks' => 'nullable|integer|min:1|max:26', 'title' => 'nullable|string|max:150',
            ], ['date.required' => 'Pick a start date.', 'time.required' => 'Pick a time.']);
            $enrollmentId = null;
            if ($d['mode'] === 'enrollment') {
                $e = Enrollment::with('student', 'course')->find($r->text('enrollmentId'));
                if (!$e) throw new UserError('Choose a student enrolment.');
                [$teacherId, $courseId, $studentIds, $enrollmentId] = [$e->teacher_id, $e->course_id, [$e->student_id], $e->id];
                $title = $d['title'] ?: "{$e->course->name} — {$e->student->name}";
            } else {
                $studentIds = array_values(array_filter((array) $r->input('studentIds', [])));
                if (!$r->filled('teacherId') || !$r->filled('courseId') || !$studentIds) throw new UserError('Choose a teacher, course and at least one student.');
                if (!User::where('id', $r->input('teacherId'))->where('role', 'TEACHER')->exists()) throw new UserError('Choose a teacher.');
                [$teacherId, $courseId] = [$r->input('teacherId'), $r->input('courseId')];
                $title = $d['title'] ?: 'Group class';
            }
            // Occurrences in the chosen time zone, stored as UTC.
            $starts = [];
            if (($d['repeat'] ?? 'none') === 'none') {
                $starts[] = Fmt::zonedToUtc("{$d['date']} {$d['time']}", $d['timezone']);
            } else {
                $first = \Carbon\Carbon::parse($d['date'] . ' 12:00:00', 'UTC');
                $days = (array) $r->input('days', []) ?: [$first->format('D')];
                for ($i = 0; $i < ($d['weeks'] ?? 4) * 7; $i++) {
                    $day = $first->copy()->addDays($i);
                    if (in_array($day->format('D'), $days, true)) $starts[] = Fmt::zonedToUtc($day->format('Y-m-d') . " {$d['time']}", $d['timezone']);
                }
            }
            if (!$starts) throw new UserError('No dates matched. Check the selected days.');
            if (count($starts) > 120) throw new UserError('That creates too many classes at once (max 120).');
            if (in_array(null, $starts, true)) throw new UserError('Pick a valid date and time.');
            if ($starts[0]->isPast()) throw new UserError('That time is in the past. Pick a future date and time.');
            foreach ($starts as $s) {
                if ($c = Scheduling::findClash($teacherId, $s, $d['durationMin'])) throw new UserError("Teacher already has \"{$c->title}\" at " . Fmt::dt($c->start_at, $d['timezone']) . '.');
            }
            $seriesId = count($starts) > 1 ? (string) Str::ulid() : null;
            $created = DB::transaction(function () use ($starts, $title, $courseId, $teacherId, $enrollmentId, $seriesId, $d, $studentIds) {
                $out = [];
                foreach ($starts as $startAt) {
                    $c = ClassSession::create(compact('title') + ['course_id' => $courseId, 'teacher_id' => $teacherId, 'enrollment_id' => $enrollmentId, 'series_id' => $seriesId, 'start_at' => $startAt, 'duration_min' => $d['durationMin']]);
                    $c->students()->attach($studentIds);
                    $out[] = $c;
                }
                return $out;
            });
            $meet = 0;
            foreach ($created as $c) if (Scheduling::ensureLink($c)) $meet++;
            Activity::log($me->id, 'class.create', 'ClassSession', $created[0]->id, ['count' => count($created), 'seriesId' => $seriesId, 'meetLinks' => $meet]);
            return redirect("/classes/{$created[0]->id}?created=1");
        });
    }

    public function show(Request $r, string $id)
    {
        $u = $this->user();
        $s = ClassSession::with(['course', 'teacher', 'students.studentProfile', 'attendance.markedBy:id,name', 'reports', 'changes.by:id,name', 'audit', 'trial'])->find($id);
        if (!$s || !Access::canViewSession($u, $s)) abort(404);
        $admin = $u->isAdmin();
        $manage = $admin || $s->teacher_id === $u->id;
        $visible = $u->isStaff() ? $s->students : $s->students->filter(fn ($x) => $x->id === $u->id || $x->studentProfile?->parent_id === $u->id);
        return view('classes.show', [
            'u' => $u, 's' => $s, 'admin' => $admin, 'manage' => $manage, 'visible' => $visible,
            'canJoin' => $s->teacher_id === $u->id || ($u->isStudent() && $s->students->contains('id', $u->id)),
            'seeArtifacts' => $admin || $s->teacher_id === $u->id,
            'googleOn' => Google::configured(),
            'series' => $s->series_id ? ClassSession::where('series_id', $s->series_id)->where('status', 'SCHEDULED')->where('start_at', '>', $s->start_at)->count() : 0,
            'join' => $r->query('join'), 'created' => $r->has('created'),
        ]);
    }

    private function manageable(string $id): array
    {
        $me = $this->need('ADMIN', 'TEACHER');
        $s = ClassSession::with('students', 'teacher')->find($id);
        if (!$s) abort(404, 'Class not found.');
        if (!$me->isAdmin() && $s->teacher_id !== $me->id) abort(403, 'Not your class.');
        return [$me, $s];
    }

    private function reason(Request $r): string
    {
        $reason = trim($r->text('reason'));
        if (mb_strlen($reason) < 3) throw new UserError('Give a reason.');
        return mb_substr($reason, 0, 300);
    }

    public function reschedule(Request $r, string $id)
    {
        return $this->act(function () use ($r, $id) {
            [$me, $s] = $this->manageable($id);
            if ($s->status !== 'SCHEDULED') throw new UserError('Only scheduled classes can be rescheduled.');
            $reason = $this->reason($r);
            $tz = $r->input('timezone') ?: $me->timezone;
            $startAt = Fmt::zonedToUtc($r->input('date') . ' ' . $r->input('time'), $tz);
            if (!$startAt) throw new UserError('Pick a valid date and time.');
            if ($startAt->isPast()) throw new UserError('That time is in the past. Pick a future date and time.');
            if ($c = Scheduling::findClash($s->teacher_id, $startAt, $s->duration_min, $s->id)) throw new UserError("Teacher already has \"{$c->title}\" at " . Fmt::dt($c->start_at, $tz) . '.');
            $from = $s->start_at->copy();
            DB::transaction(function () use ($s, $startAt, $reason, $from, $me) {
                $s->update(['start_at' => $startAt]);
                ScheduleChange::create(['session_id' => $s->id, 'type' => 'RESCHEDULE', 'reason' => $reason, 'from_start' => $from, 'to_start' => $startAt, 'by_id' => $me->id]);
            });
            if ($s->calendar_event_id) { try { Google::updateMeetEvent($s->calendar_event_id, $startAt, $s->duration_min); } catch (\Throwable) {} }
            foreach ($s->students as $st) Notify::send($st->id, 'classRescheduled', ['title' => $s->title, 'time' => Fmt::dt($startAt, $st->timezone), 'reason' => $reason], "/classes/{$s->id}");
            Activity::log($me->id, 'class.reschedule', 'ClassSession', $s->id, ['from' => $from, 'to' => $startAt, 'reason' => $reason]);
            return 'Class rescheduled and everyone notified.';
        });
    }

    private function cancelOne(ClassSession $t, string $reason, User $me): void
    {
        DB::transaction(function () use ($t, $reason, $me) {
            $t->update(['status' => 'CANCELLED', 'cancel_reason' => $reason]);
            ScheduleChange::create(['session_id' => $t->id, 'type' => 'CANCEL', 'reason' => $reason, 'from_start' => $t->start_at, 'by_id' => $me->id]);
            foreach ($t->students as $st) {
                Attendance::updateOrCreate(['session_id' => $t->id, 'user_id' => $st->id], ['status' => 'CANCELLED', 'source' => 'MANUAL', 'marked_by_id' => $me->id]);
            }
        });
        if ($t->calendar_event_id) Google::cancelMeetEvent($t->calendar_event_id);
    }

    public function cancel(Request $r, string $id)
    {
        return $this->act(function () use ($r, $id) {
            [$me, $s] = $this->manageable($id);
            if ($s->status !== 'SCHEDULED') throw new UserError('This class is not scheduled.');
            $reason = $this->reason($r);
            $targets = $r->input('scope') === 'series' && $s->series_id
                ? ClassSession::with('students')->where('series_id', $s->series_id)->where('status', 'SCHEDULED')->where('start_at', '>=', $s->start_at)->get()
                : collect([$s]);
            foreach ($targets as $t) $this->cancelOne($t, $reason, $me);
            $more = $targets->count() > 1 ? ' (and ' . ($targets->count() - 1) . ' later classes)' : '';
            foreach ($s->students as $st) Notify::send($st->id, 'classCancelled', ['title' => $s->title, 'time' => Fmt::dt($s->start_at, $st->timezone) . $more, 'reason' => $reason], "/classes/{$s->id}");
            Activity::log($me->id, 'class.cancel', 'ClassSession', $s->id, ['reason' => $reason, 'count' => $targets->count()]);
            return $targets->count() . ' class' . ($targets->count() > 1 ? 'es' : '') . ' cancelled.';
        });
    }

    public function makeup(Request $r, string $id)
    {
        return $this->act(function () use ($r, $id) {
            [$me, $s] = $this->manageable($id);
            $reason = $this->reason($r);
            $tz = $r->input('timezone') ?: $me->timezone;
            $startAt = Fmt::zonedToUtc($r->input('date') . ' ' . $r->input('time'), $tz);
            if (!$startAt || $startAt->isPast()) throw new UserError('Pick a future date and time.');
            if ($c = Scheduling::findClash($s->teacher_id, $startAt, $s->duration_min)) throw new UserError("Teacher already has \"{$c->title}\" at " . Fmt::dt($c->start_at, $tz) . '.');
            $m = ClassSession::create(['title' => "Make-up: {$s->title}", 'course_id' => $s->course_id, 'teacher_id' => $s->teacher_id, 'enrollment_id' => $s->enrollment_id,
                'start_at' => $startAt, 'duration_min' => $s->duration_min, 'is_makeup' => true, 'makeup_for_id' => $s->id]);
            $m->students()->attach($s->students->pluck('id'));
            ScheduleChange::create(['session_id' => $s->id, 'type' => 'MAKEUP', 'reason' => $reason, 'from_start' => $s->start_at, 'to_start' => $startAt, 'by_id' => $me->id]);
            Scheduling::attachMeet($m->id);
            foreach ($s->students as $st) Notify::send($st->id, 'classRescheduled', ['title' => $m->title, 'time' => Fmt::dt($startAt, $st->timezone), 'reason' => $reason], "/classes/{$m->id}");
            Activity::log($me->id, 'class.makeup', 'ClassSession', $m->id, ['for' => $s->id, 'reason' => $reason]);
            return redirect("/classes/{$m->id}")->with('ok', 'Make-up class created and the family notified.');
        });
    }

    public function attendance(Request $r, string $id)
    {
        return $this->act(function () use ($r, $id) {
            [$me, $s] = $this->manageable($id);
            // Only students seated in this class can be marked; anything else in the form is ignored.
            foreach ($s->students as $st) {
                $status = $r->input("status_{$st->id}");
                if (!$status) continue;
                if (!in_array($status, self::STATUSES, true)) throw new UserError('Unknown attendance status.');
                Attendance::updateOrCreate(['session_id' => $s->id, 'user_id' => $st->id],
                    ['status' => $status, 'note' => mb_substr($r->text("note_{$st->id}"), 0, 500) ?: null, 'source' => 'MANUAL', 'marked_by_id' => $me->id]);
            }
            $this->saveRecord($r, $me, $s);
            if ($s->status === 'SCHEDULED' && $s->start_at->isPast()) $s->update(['status' => 'COMPLETED']);
            Activity::log($me->id, 'attendance.mark', 'ClassSession', $s->id);
            return 'Class record saved.';
        });
    }

    /**
     * Teacher presence, when the class really started, how long it ran, and a note. Only fields that were sent are changed.
     * Only an admin can say the teacher didn't join; a teacher filling in the record was there.
     */
    private function saveRecord(Request $r, User $me, ClassSession $s): void
    {
        if (!$r->hasAny(['teacherStatus', 'startedAt', 'actualMinutes', 'outcomeNote'])) return;
        $data = [];
        $status = $r->input('teacherStatus');
        if ($status !== null && $status !== '') {
            if (!in_array($status, ['PRESENT', 'LATE', 'ABSENT'], true)) throw new UserError('Unknown teacher attendance.');
            if (!$me->isAdmin() && $status === 'ABSENT') throw new UserError('Only the office can mark a teacher absent.');
            $data['teacher_status'] = $status;
        } elseif (!$me->isAdmin() && !$s->teacher_status) {
            $data['teacher_status'] = 'PRESENT';
        }
        if ($r->filled('startedAt')) {
            if (!preg_match('/^\d{2}:\d{2}$/', $r->input('startedAt'))) throw new UserError('Enter the start time as HH:MM.');
            $tz = $me->timezone ?: 'UTC';
            $day = $s->start_at->copy()->setTimezone($tz)->format('Y-m-d');
            $at = Fmt::zonedToUtc("$day " . $r->input('startedAt'), $tz);
            // A start time far before the scheduled one was meant for the next day (classes that cross midnight).
            if ($at && $at->lt($s->start_at->copy()->subHours(12))) $at = $at->addDay();
            if (!$at || abs($at->getTimestamp() - $s->start_at->getTimestamp()) > 6 * 3600) throw new UserError('That start time is too far from the scheduled time.');
            $data['teacher_joined_at'] = $at;
            if (!isset($data['teacher_status']) || $data['teacher_status'] !== 'ABSENT') {
                $data['teacher_status'] = $at->getTimestamp() - $s->start_at->getTimestamp() > ClassRecord::GRACE * 60 ? 'LATE' : ($data['teacher_status'] ?? 'PRESENT');
            }
        }
        if ($r->filled('actualMinutes')) {
            $m = $r->input('actualMinutes');
            if (!ctype_digit((string) $m) || (int) $m > 300) throw new UserError('Class length must be between 0 and 300 minutes.');
            $data['actual_minutes'] = (int) $m;
        }
        if (($data['teacher_status'] ?? null) === 'ABSENT') { $data['actual_minutes'] = 0; $data['teacher_joined_at'] = null; }
        if ($r->has('outcomeNote')) $data['outcome_note'] = mb_substr(trim($r->text('outcomeNote')), 0, 500) ?: null;
        if (!$data) return;
        $s->forceFill($data + ['record_source' => 'MANUAL'])->save();
        Activity::log($me->id, 'class.record', 'ClassSession', $s->id, array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format(DATE_ATOM) : $v, $data));
    }

    public function report(Request $r, string $id)
    {
        return $this->act(function () use ($r, $id) {
            [$me, $s] = $this->manageable($id);
            if (!$s->students->contains('id', $r->input('studentId'))) throw new UserError('Student is not in this class.');
            $d = $r->validate([
                'covered' => 'required|string|min:2|max:1000', 'homework' => 'nullable|string|max:1000', 'rating' => 'required|integer|min:1|max:5',
                'surah' => 'nullable|string|max:60', 'ayahFrom' => 'nullable|integer|min:1|max:286', 'ayahTo' => 'nullable|integer|min:1|max:286',
                'juz' => 'nullable|integer|min:1|max:30', 'pagesMemorized' => 'nullable|numeric|min:0|max:604', 'sabaq' => 'nullable|string|max:200',
                'sabqi' => 'nullable|string|max:200', 'manzil' => 'nullable|string|max:200', 'lessonTitle' => 'nullable|string|max:200', 'grade' => 'nullable|string|max:10',
            ], ['covered.required' => 'Describe what was covered.', 'covered.min' => 'Describe what was covered.']);
            $data = ['covered' => $d['covered'], 'homework' => $d['homework'] ?? null, 'rating' => $d['rating'], 'surah' => $d['surah'] ?? null,
                'ayah_from' => $d['ayahFrom'] ?? null, 'ayah_to' => $d['ayahTo'] ?? null, 'juz' => $d['juz'] ?? null, 'pages_memorized' => $d['pagesMemorized'] ?? null,
                'sabaq' => $d['sabaq'] ?? null, 'sabqi' => $d['sabqi'] ?? null, 'manzil' => $d['manzil'] ?? null, 'lesson_title' => $d['lessonTitle'] ?? null, 'grade' => $d['grade'] ?? null];
            LessonReport::updateOrCreate(['session_id' => $s->id, 'student_id' => $r->input('studentId')],
                $data + ['teacher_id' => $s->teacher_id, 'course_id' => $s->course_id, 'date' => $s->start_at]);
            Activity::log($me->id, 'progress.report', 'ClassSession', $s->id, ['studentId' => $r->input('studentId')]);
            return 'Lesson report saved.';
        });
    }

    public function sync(string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($me, $id) {
            $res = Google::syncArtifacts($id);
            Activity::log($me->id, 'class.sync-artifacts', 'ClassSession', $id, ['result' => $res]);
            if (!str_starts_with($res, 'synced')) throw new UserError("Nothing synced ($res).");
            return 'Recording, transcript and notes updated.';
        });
    }

    /** Admin: paste a Meet link for this class, or (with Google connected) create one. */
    public function meetLink(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $s = ClassSession::findOrFail($id);
            if ($r->filled('link')) {
                $url = Scheduling::meetUrl($r->text('link'));
                if (!$url) throw new UserError('That is not a Google Meet link. Paste a link like https://meet.google.com/abc-defg-hij');
                $s->forceFill(['meet_link' => $url, 'meet_code' => Scheduling::meetCode($url)])->save();
                Activity::log($me->id, 'class.meet-link', 'ClassSession', $id, ['link' => $url, 'manual' => true]);
                return 'Meet link saved. The teacher and students can join with it.';
            }
            $ok = Scheduling::ensureLink($s);
            Activity::log($me->id, 'class.meet-link', 'ClassSession', $id, ['ok' => $ok]);
            if (!$ok) throw new UserError("Could not make a Meet link. Paste one here, set the teacher's Meet room on their page, or connect the academy Google account in Settings.");
            return 'Meet link added.';
        });
    }

    public function bulkCancel(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $ids = array_values(array_filter((array) $r->input('ids', [])));
            $reason = trim($r->text('reason'));
            if (mb_strlen($reason) < 3) throw new UserError('Give a reason for cancelling.');
            if (!$ids) throw new UserError('Select at least one class.');
            $n = 0;
            foreach (ClassSession::with('students')->whereIn('id', $ids)->where('status', 'SCHEDULED')->get() as $s) {
                $this->cancelOne($s, $reason, $me);
                foreach ($s->students as $st) Notify::send($st->id, 'classCancelled', ['title' => $s->title, 'time' => Fmt::dt($s->start_at, $st->timezone), 'reason' => $reason], "/classes/{$s->id}");
                $n++;
            }
            Activity::log($me->id, 'class.bulk-cancel', 'ClassSession', null, ['ids' => $ids, 'reason' => $reason]);
            return "$n classes cancelled.";
        });
    }

    /**
     * Join gate: only the assigned teacher and seated students, from 10 minutes before start until the end,
     * after recording consent (plus guardian consent for minors). Then on to Google Meet.
     */
    public function join(string $id)
    {
        $u = $this->user();
        $s = ClassSession::with('students')->find($id);
        if (!$s) return redirect('/classes');
        $back = fn ($why) => redirect("/classes/$id?join=$why");
        $isTeacher = $s->teacher_id === $u->id;
        $isStudent = $u->isStudent() && $s->students->contains('id', $u->id);
        if (!$isTeacher && !$isStudent) return $back('not-assigned');
        if ($s->status !== 'SCHEDULED') return $back('not-scheduled');
        $now = now('UTC');
        if ($now->lt($s->start_at->copy()->subMinutes(10))) return $back('too-early');
        if ($now->gt($s->endAt())) return $back('ended');
        if (!RecordingConsent::where('user_id', $u->id)->where('version', Settings::get('consent.version'))->exists()) return redirect("/consent?session=$id");
        if ($isStudent) {
            $p = StudentProfile::where('user_id', $u->id)->first();
            if ($p && ($p->age ?? 18) < 18 && !$p->guardian_consent_at) return $back('guardian-consent');
            Attendance::firstOrCreate(['session_id' => $id, 'user_id' => $u->id],
                ['status' => $now->diffInMinutes($s->start_at, true) > 10 && $now->gt($s->start_at) ? 'LATE' : 'PRESENT', 'source' => 'AUTO', 'joined_at' => $now]);
        }
        if ($isTeacher && !$s->teacher_joined_at && $s->record_source !== 'MANUAL') {
            $s->forceFill(['teacher_joined_at' => $now, 'record_source' => 'CRM',
                'teacher_status' => $now->getTimestamp() - $s->start_at->getTimestamp() > ClassRecord::GRACE * 60 ? 'LATE' : 'PRESENT'])->save();
        }
        Activity::log($u->id, 'class.join', 'ClassSession', $id);
        if (!Scheduling::ensureLink($s)) {
            // Tell the office once per class, so the message the user sees is true.
            if (\Illuminate\Support\Facades\Cache::add("no-meet-link:$id", 1, now()->addHours(6))) {
                Notify::inApp(Notify::adminIds(), 'class', 'Class has no Meet link', "{$u->name} tried to join \"{$s->title}\" (" . Fmt::dt($s->start_at, 'Asia/Karachi') . ") but it has no Google Meet link. Add one now.", "/classes/$id");
            }
            return $back('no-link');
        }
        return redirect()->away($s->meet_link);
    }

    public function consentPage(Request $r)
    {
        return view('classes.consent', ['u' => $this->user(), 'session' => $r->query('session'), 'consent' => Settings::get('consent')]);
    }

    /** Records recording consent (for the user, and on behalf of their children when a parent accepts). */
    public function consent(Request $r)
    {
        return $this->act(function () use ($r) {
            $me = $this->user();
            $sessionId = $r->input('sessionId') ?: null;
            if (!$r->boolean('agree')) throw new UserError('Please tick the box to continue.');
            if ($sessionId) {
                $s = ClassSession::find($sessionId);
                if (!$s || !Access::canViewSession($me, $s)) abort(403, 'Not your class.');
            }
            $version = Settings::get('consent.version');
            RecordingConsent::create(['user_id' => $me->id, 'session_id' => $sessionId, 'version' => $version, 'ip' => $r->ip()]);
            if ($me->isStudent()) {
                $p = StudentProfile::where('user_id', $me->id)->first();
                if ($p && ($p->age ?? 18) < 18 && !$p->guardian_consent_at) throw new UserError('A parent or guardian must give consent for students under 18. Ask them to sign in, or contact the academy.');
            }
            if ($me->isParent()) StudentProfile::where('parent_id', $me->id)->update(['guardian_consent_at' => now('UTC')]);
            Activity::log($me->id, 'consent.recording', 'ClassSession', $sessionId, ['version' => $version]);
            return redirect($sessionId ? "/classes/$sessionId/join" : '/dashboard');
        });
    }
}
