<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\LessonReport;
use App\Models\SessionAudit;
use App\Models\StudentProfile;
use App\Models\TrialRequest;
use App\Models\User;
use App\Support\I18n;
use App\Support\Stats;

class DashboardController extends Controller
{
    public function index()
    {
        $u = $this->user();
        $greeting = I18n::t('welcome') . ', ' . $u->firstName();
        if ($u->isAdmin()) return $this->admin_($u, $greeting);
        if ($u->isTeacher()) return $this->teacher($u, $greeting);
        if ($u->isParent()) return $this->parent($u, $greeting);
        return $this->student($u, $greeting);
    }

    private function admin_(User $u, string $greeting)
    {
        $byCourse = Enrollment::where('status', 'ACTIVE')->groupBy('course_id')->selectRaw('course_id, count(*) c')->pluck('c', 'course_id');
        return view('dashboard.admin', [
            'u' => $u, 'greeting' => $greeting, 'k' => Stats::adminKpis(), 'revenue' => Stats::revenueByMonth(), 'att' => Stats::attendanceByWeek(),
            'pending' => User::where('status', 'PENDING')->latest()->limit(5)->get(),
            'flagged' => SessionAudit::with('session.teacher:id,name', 'session.course:id,name')->where('flagged', true)->latest('updated_at')->limit(5)->get(),
            'byCourse' => $byCourse, 'courseNames' => Course::whereIn('id', $byCourse->keys())->pluck('name', 'id'),
        ]);
    }

    private function teacher(User $u, string $greeting)
    {
        $reportQ = fn () => ClassSession::where('teacher_id', $u->id)->where('status', 'COMPLETED')->doesntHave('reports')
            ->where('start_at', '>=', now('UTC')->subDays(14))
            ->whereHas('attendance', fn ($q) => $q->whereIn('status', ['PRESENT', 'LATE']));
        $trials = TrialRequest::with('student:id,name', 'session:id,start_at')->where('teacher_id', $u->id)->where('status', 'SCHEDULED')->get();
        return view('dashboard.teacher', [
            'u' => $u, 'greeting' => $greeting,
            'students' => Enrollment::where('teacher_id', $u->id)->where('status', 'ACTIVE')->count(),
            'today' => ClassSession::where('teacher_id', $u->id)->where('status', 'SCHEDULED')->whereBetween('start_at', [now('UTC')->startOfDay(), now('UTC')->endOfDay()])->count(),
            'needsReportCount' => $reportQ()->count(),
            'needsReport' => $reportQ()->with('course:id,name', 'students:id,name')->orderByDesc('start_at')->limit(6)->get(),
            'attRate' => Stats::rateOf(Attendance::whereHas('session', fn ($q) => $q->where('teacher_id', $u->id)->where('start_at', '>=', now('UTC')->subDays(30)))->get(['status'])),
            'trialsToAssess' => $trials->filter(fn ($t) => $t->session && $t->session->start_at->isPast())->count(),
            'nextTrial' => $trials->filter(fn ($t) => $t->session && $t->session->start_at->isFuture())->sortBy(fn ($t) => $t->session->start_at)->first(),
            'hasTrials' => $trials->isNotEmpty(),
        ]);
    }

    private function student(User $u, string $greeting)
    {
        return view('dashboard.student', [
            'u' => $u, 'greeting' => $greeting,
            'attRate' => Stats::rateOf(Attendance::where('user_id', $u->id)->whereHas('session', fn ($q) => $q->where('start_at', '>=', now('UTC')->subDays(30)))->get(['status'])),
            'invoices' => Invoice::where('student_id', $u->id)->whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->orderBy('due_date')->get(),
            'enrollments' => Enrollment::with('course:id,name', 'teacher:id,name')->where('student_id', $u->id)->where('status', 'ACTIVE')->get(),
        ]);
    }

    private function parent(User $u, string $greeting)
    {
        $kids = StudentProfile::with(['user.studentEnrollments' => fn ($q) => $q->with('course:id,name', 'teacher:id,name')])->where('parent_id', $u->id)->get();
        $data = $kids->map(fn ($k) => [
            'k' => $k,
            'rate' => Stats::rateOf(Attendance::where('user_id', $k->user_id)->whereHas('session', fn ($q) => $q->where('start_at', '>=', now('UTC')->subDays(30)))->get(['status'])),
            'due' => Invoice::where('student_id', $k->user_id)->whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->get(),
            'last' => LessonReport::where('student_id', $k->user_id)->latest('date')->first(),
            'reports' => array_slice(\App\Models\ReportApproval::periodsFor($k->user_id), 0, 3), // approved months only
        ]);
        return view('dashboard.parent', ['u' => $u, 'greeting' => $greeting, 'data' => $data, 'kids' => $kids]);
    }
}
