<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\LessonReport;
use App\Models\ReportApproval;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Progress;
use App\Support\ShareLink;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    private const PER = 25;

    public function index(Request $r)
    {
        $u = $this->user();
        $ids = Access::visibleStudentIds($u);
        $students = User::where('role', 'STUDENT')->where('status', 'ACTIVE')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get(['id', 'name']);
        $want = $r->query('student');
        $studentId = $want && $students->contains('id', $want) ? $want : ($u->isStudent() ? $u->id : ($students->count() === 1 ? $students->first()->id : null));
        $q = LessonReport::query()
            ->when($studentId, fn ($x) => $x->where('student_id', $studentId), fn ($x) => $x->when($ids !== null, fn ($y) => $y->whereIn('student_id', $ids)))
            ->when($r->filled('course'), fn ($x) => $x->where('course_id', $r->query('course')))
            ->when($u->isTeacher(), fn ($x) => $x->where('teacher_id', $u->id));
        $page = max(1, (int) $r->query('page', 1));
        $total = (clone $q)->count();
        return view('progress.index', [
            'u' => $u, 'students' => $students, 'studentId' => $studentId, 'courses' => Course::orderBy('name')->get(['id', 'name']),
            'reports' => $q->with('student:id,name', 'course:id,name')->latest('date')->skip(($page - 1) * self::PER)->take(self::PER)->get(),
            'page' => $page, 'pages' => (int) ceil($total / self::PER), 'sp' => $r->query(),
            'latestHifz' => $studentId ? LessonReport::where('student_id', $studentId)->whereNotNull('pages_memorized')->latest('date')->first() : null,
            'months' => $u->isStaff() ? StudentController::months() : ($studentId ? ReportApproval::periodsFor($studentId) : []),
            'approvals' => $studentId ? ReportApproval::where('student_id', $studentId)->pluck('approved_at', 'period') : collect(),
        ]);
    }

    /**
     * WhatsApp click-to-chat link with the parent's number and a ready-made progress message (JSON).
     * Nothing is sent automatically: WhatsApp opens and the teacher/admin presses Send.
     */
    public function whatsapp(Request $r)
    {
        $me = $this->user();
        if (!$me->isStaff()) return response()->json(['error' => 'Not allowed.'], 403);
        $studentId = $r->text('studentId');
        if (!Access::canViewStudent($me, $studentId)) return response()->json(['error' => 'Not your student.'], 403);
        $period = Fmt::validPeriod($r->text('period'));
        $p = Progress::load($studentId, $period);
        if (!$p) return response()->json(['error' => 'Student not found.'], 404);
        // The family's link only works for approved months. An admin sending it approves it; a teacher waits for an admin.
        if (!ReportApproval::isApproved($studentId, $period)) {
            if (!$me->isAdmin()) return response()->json(['error' => 'This month\'s report is waiting for admin approval. Ask the office to approve it first.'], 409);
            MonthlyReportController::release($p['student'], $period, $me);
        }
        $link = url('/r/' . ShareLink::make($studentId, $period));
        $text = Progress::message($p, $link);
        $sp = $p['student']->studentProfile;
        $phone = Progress::waNumber($sp?->parent?->phone ?? $sp?->guardian_phone ?? (($sp?->age ?? 0) >= 18 ? $p['student']->phone : null));
        Activity::log($me->id, 'report.whatsapp', 'User', $studentId, ['period' => $period, 'by' => $me->isAdmin() ? 'admin' : 'teacher', 'hasPhone' => (bool) $phone]);
        return response()->json([
            'url' => 'https://wa.me/' . ($phone ?? '') . '?text=' . rawurlencode($text),
            'warning' => $phone ? null : 'No parent WhatsApp number is saved, so choose the contact in WhatsApp.',
        ]);
    }
}
