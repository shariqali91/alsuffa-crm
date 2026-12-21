<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LessonReport;
use App\Models\ReportApproval;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Notify;
use App\Support\UserError;
use Illuminate\Http\Request;

/**
 * Monthly reports wait for an admin's approval before students and parents can see them.
 * Admins review every active student's month on one screen and approve one by one or in bulk.
 */
class MonthlyReportController extends Controller
{
    public function index(Request $r)
    {
        $u = $this->admin();
        $months = StudentController::months();
        $period = in_array($r->query('period'), $months, true) ? $r->query('period') : $months[0];
        [$start, $end] = Fmt::monthRange($period);
        $students = User::where('role', 'STUDENT')->where('status', 'ACTIVE')->with('studentProfile.parent:id,name')->orderBy('name')->get(['id', 'name', 'country', 'region']);
        $ids = $students->pluck('id');
        $lessons = LessonReport::whereIn('student_id', $ids)->where('date', '>=', $start)->where('date', '<', $end)->selectRaw('student_id, count(*) as n')->groupBy('student_id')->pluck('n', 'student_id');
        $classes = Attendance::whereIn('user_id', $ids)->where('status', '!=', 'CANCELLED')
            ->whereHas('session', fn ($q) => $q->where('start_at', '>=', $start)->where('start_at', '<', $end))
            ->selectRaw('user_id, count(*) as n')->groupBy('user_id')->pluck('n', 'user_id');
        $approved = ReportApproval::with('approver:id,name')->where('period', $period)->whereIn('student_id', $ids)->get()->keyBy('student_id');
        $rows = $students->map(fn ($s) => ['s' => $s, 'lessons' => (int) ($lessons[$s->id] ?? 0), 'classes' => (int) ($classes[$s->id] ?? 0), 'approval' => $approved[$s->id] ?? null]);
        $status = in_array($r->query('status'), ['waiting', 'approved'], true) ? $r->query('status') : '';
        $counts = ['all' => $rows->count(), 'waiting' => $rows->whereNull('approval')->count(), 'approved' => $rows->whereNotNull('approval')->count()];
        if ($status === 'waiting') $rows = $rows->whereNull('approval');
        if ($status === 'approved') $rows = $rows->whereNotNull('approval');
        return view('reports.monthly', ['u' => $u, 'rows' => $rows->values(), 'period' => $period, 'months' => $months, 'status' => $status, 'counts' => $counts]);
    }

    public function approve(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $period = $this->period($r);
            $ids = array_values(array_filter((array) $r->input('studentIds', [])));
            if (!$ids) throw new UserError('Choose at least one student.');
            $students = User::where('role', 'STUDENT')->whereIn('id', $ids)->with('studentProfile:id,user_id,parent_id')->get();
            $n = 0;
            foreach ($students as $s) if (self::release($s, $period, $me)) $n++;
            $label = Fmt::monthLabel($period);
            return $n === 0 ? 'Already approved.' : ($n === 1 ? "$label report approved. The family can see it now." : "$n reports for $label approved. Families can see them now.");
        });
    }

    public function withdraw(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $period = $this->period($r);
            $id = $r->text('studentId');
            ReportApproval::where('student_id', $id)->where('period', $period)->delete();
            Activity::log($me->id, 'report.approval.withdrawn', 'User', $id, ['period' => $period]);
            return 'Approval withdrawn. The family can no longer open this report.';
        });
    }

    /** Approves one month and tells the student and parent it's ready. Returns false when it was already approved. */
    public static function release(User $student, string $period, User $by): bool
    {
        $a = ReportApproval::firstOrCreate(['student_id' => $student->id, 'period' => $period], ['approved_by' => $by->id, 'approved_at' => now('UTC')]);
        if (!$a->wasRecentlyCreated) return false;
        Activity::log($by->id, 'report.approved', 'User', $student->id, ['period' => $period]);
        $label = Fmt::monthLabel($period);
        $parentId = $student->studentProfile?->parent_id ?? StudentProfile::where('user_id', $student->id)->value('parent_id');
        Notify::inApp([$student->id, $parentId], 'report', "$label report is ready", "{$student->name}'s monthly report for $label is ready to view.", "/progress?student={$student->id}");
        return true;
    }

    private function period(Request $r): string
    {
        $p = $r->text('period');
        if (!in_array($p, StudentController::months(), true)) throw new UserError('Choose a month.');
        return $p;
    }
}
