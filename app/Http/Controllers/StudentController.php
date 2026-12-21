<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\LessonReport;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Currency;
use App\Support\Fmt;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    private const PER = 25;

    public function index(Request $r)
    {
        $u = $this->need('ADMIN', 'TEACHER');
        $ids = Access::visibleStudentIds($u);
        $page = max(1, (int) $r->query('page', 1));
        $q = User::where('role', 'STUDENT')->whereIn('status', $r->filled('status') ? [$r->query('status')] : ['ACTIVE', 'SUSPENDED']);
        if ($ids !== null) $q->whereIn('id', $ids);
        if ($r->filled('q')) {
            $t = '%' . $r->query('q') . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('email', 'like', $t)->orWhere('country', 'like', $t)->orWhere('region', 'like', $t));
        }
        if ($r->filled('course') || $r->filled('teacher')) {
            $q->whereHas('studentEnrollments', fn ($e) => $e->when($r->filled('course'), fn ($x) => $x->where('course_id', $r->query('course')))
                ->when($r->filled('teacher') && $u->isAdmin(), fn ($x) => $x->where('teacher_id', $r->query('teacher'))));
        }
        $total = (clone $q)->count();
        return view('students.index', [
            'u' => $u, 'total' => $total, 'page' => $page, 'pages' => (int) ceil($total / self::PER), 'sp' => $r->query(),
            'students' => $q->with(['studentProfile.parent:id,name', 'studentEnrollments' => fn ($e) => $e->where('status', 'ACTIVE')->with('course:id,name', 'teacher:id,name')])
                ->orderBy('name')->skip(($page - 1) * self::PER)->take(self::PER)->get(),
            'courses' => Course::orderBy('name')->get(['id', 'name']),
            'teachers' => $u->isAdmin() ? User::where('role', 'TEACHER')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(string $id)
    {
        $u = $this->user();
        if (!Access::canViewStudent($u, $id)) abort(404);
        $s = User::with(['studentProfile.parent', 'studentEnrollments' => fn ($q) => $q->with('course', 'teacher:id,name', 'feePlan')->orderBy('created_at')])->find($id);
        if (!$s || $s->role !== 'STUDENT') abort(404);
        $admin = $u->isAdmin();
        $att = Attendance::with('session.course:id,name')->where('user_id', $id)
            ->join('class_sessions', 'class_sessions.id', '=', 'attendance.session_id')->orderByDesc('class_sessions.start_at')
            ->select('attendance.*')->limit(60)->get();
        return view('students.show', [
            'u' => $u, 's' => $s, 'admin' => $admin, 'p' => $s->studentProfile, 'att' => $att,
            'counts' => array_count_values($att->pluck('status')->all()),
            'reports' => LessonReport::with('course:id,name')->where('student_id', $id)->when($u->isTeacher(), fn ($q) => $q->where('teacher_id', $u->id))->latest('date')->limit(10)->get(),
            'invoices' => ($admin || $u->isParent() || $u->id === $id) ? Invoice::where('student_id', $id)->latest('issued_at')->limit(12)->get() : collect(),
            'showFinance' => $admin || $u->isParent() || $u->id === $id,
            'billing' => Currency::forStudent($id),
            'courses' => $admin ? Course::where('active', true)->get(['id', 'name']) : collect(),
            'teachers' => $admin ? User::where('role', 'TEACHER')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name']) : collect(),
            'plans' => $admin ? FeePlan::with('course:id,name')->where('active', true)->get() : collect(),
            'months' => self::months(),
            'approvals' => \App\Models\ReportApproval::with('approver:id,name')->where('student_id', $id)->get()->keyBy('period'),
            'advances' => ($admin || $u->isParent() || $u->id === $id) ? \App\Models\AdvancePayment::where('student_id', $id)->latest('paid_at')->limit(10)->get() : collect(),
            'credit' => \App\Support\Finance::advanceBalance($id),
        ]);
    }

    /** The last 6 months, newest first, for report pickers. */
    public static function months(): array
    {
        return array_map(fn ($i) => now('UTC')->startOfMonth()->subMonths($i)->format('Y-m'), range(0, 5));
    }

    /** One invoice per student per month, so all of a student's active fee plans must use one currency. */
    private function assertPlanFits(string $studentId, ?string $planId, ?string $exceptEnrollment = null): void
    {
        if (!$planId) return;
        $plan = FeePlan::find($planId);
        if (!$plan) throw new UserError('Choose a valid fee plan.');
        $clash = Enrollment::with('feePlan')->where('student_id', $studentId)->whereIn('status', ['ACTIVE', 'PAUSED'])->whereNotNull('fee_plan_id')
            ->when($exceptEnrollment, fn ($q) => $q->where('id', '!=', $exceptEnrollment))->get()
            ->first(fn ($e) => $e->feePlan && $e->feePlan->currency !== $plan->currency);
        if ($clash) throw new UserError("This student already pays in {$clash->feePlan->currency}. Choose a {$clash->feePlan->currency} fee plan so everything fits on one invoice.");
    }

    public static function assertNotEnrolled(string $studentId, string $courseId): void
    {
        if (Enrollment::where('student_id', $studentId)->where('course_id', $courseId)->whereIn('status', ['ACTIVE', 'PAUSED'])->exists()) {
            throw new UserError('This student is already enrolled in that course. Change the existing enrolment instead.');
        }
    }

    public function enroll(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $d = $r->validate(['studentId' => 'required|string', 'teacherId' => 'required|string', 'courseId' => 'required|string', 'feePlanId' => 'nullable|string', 'schedule' => 'nullable|string|max:200'],
                ['teacherId.required' => 'Choose a teacher.', 'courseId.required' => 'Choose a course.']);
            if (!User::where('id', $d['studentId'])->where('role', 'STUDENT')->exists()) throw new UserError('Student not found.');
            if (!User::where('id', $d['teacherId'])->where('role', 'TEACHER')->exists()) throw new UserError('Choose a teacher.');
            if (!empty($d['feePlanId']) && !FeePlan::where('id', $d['feePlanId'])->where('course_id', $d['courseId'])->exists()) throw new UserError('That fee plan belongs to a different course.');
            self::assertNotEnrolled($d['studentId'], $d['courseId']);
            $planId = $d['feePlanId'] ?: Currency::defaultPlanId($d['studentId'], $d['courseId']);
            $this->assertPlanFits($d['studentId'], $planId);
            $e = Enrollment::create(['student_id' => $d['studentId'], 'teacher_id' => $d['teacherId'], 'course_id' => $d['courseId'], 'fee_plan_id' => $planId, 'schedule' => $d['schedule'] ?? null]);
            Activity::log($me->id, 'enrollment.create', 'Enrollment', $e->id, $d);
            return 'Student assigned.';
        });
    }

    public function updateEnrollment(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $d = $r->validate(['status' => 'required|in:ACTIVE,PAUSED,COMPLETED,CANCELLED', 'teacherId' => 'required|string', 'feePlanId' => 'nullable|string']);
            $e = Enrollment::findOrFail($id);
            if (!empty($d['feePlanId']) && !FeePlan::where('id', $d['feePlanId'])->where('course_id', $e->course_id)->exists()) throw new UserError('That fee plan belongs to a different course.');
            if (in_array($d['status'], ['ACTIVE', 'PAUSED'], true)) $this->assertPlanFits($e->student_id, $d['feePlanId'] ?? null, $id);
            $e->update(['status' => $d['status'], 'teacher_id' => $d['teacherId'], 'fee_plan_id' => $d['feePlanId'] ?: null]);
            Activity::log($me->id, 'enrollment.update', 'Enrollment', $id, $d);
            return 'Enrolment updated.';
        });
    }

    public function update(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $s = User::where('role', 'STUDENT')->findOrFail($id);
            $email = strtolower(trim($r->text('parentEmail')));
            $parentId = null;
            if ($email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new UserError('Enter a valid parent email.');
                $p = User::where('email', $email)->first();
                if ($p && $p->role !== 'PARENT') throw new UserError('That email belongs to a non-parent account.');
                $parentId = $p?->id ?? User::forceCreate(['email' => $email, 'name' => $r->input('parentName') ?: 'Parent', 'role' => 'PARENT', 'status' => 'ACTIVE',
                    'approved_at' => now('UTC'), 'password' => Hash::make(Str::random(40)), 'phone' => $r->input('parentPhone') ?: null])->id;
            }
            $pct = (int) $r->input('scholarshipPercent', 0);
            if ($pct < 0 || $pct > 100) throw new UserError('Scholarship must be between 0 and 100%.');
            $data = ['family_code' => $r->input('familyCode') ?: null, 'scholarship_percent' => $pct, 'current_level' => $r->input('currentLevel') ?: null, 'parent_id' => $parentId];
            if ($r->filled('guardianPhone')) $data['guardian_phone'] = mb_substr($r->text('guardianPhone'), 0, 40);
            $s->studentProfile()->updateOrCreate(['user_id' => $s->id], $data);
            Activity::log($me->id, 'student.update', 'User', $id, $data);
            return $email ? 'Saved. Parent account linked; they can sign in with Google using that email.' : 'Saved.';
        });
    }

    public function status(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $status = $r->input('status');
            if (!in_array($status, ['ACTIVE', 'SUSPENDED'], true)) throw new UserError('Unknown status.');
            if ($id === $me->id) throw new UserError("You can't change your own status.");
            $t = User::findOrFail($id);
            if ($t->role === 'SUPER_ADMIN') throw new UserError("A super admin account can't be suspended here.");
            if ($t->role === 'ADMIN' && $me->role !== 'SUPER_ADMIN') throw new UserError("Only a super admin can change another admin's account.");
            $t->update(['status' => $status]);
            Activity::log($me->id, 'user.' . strtolower($status), 'User', $id);
            return 'Status set to ' . strtolower($status) . '.';
        });
    }
}
