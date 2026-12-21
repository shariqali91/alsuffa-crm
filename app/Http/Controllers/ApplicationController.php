<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Activity;
use App\Support\Currency;
use App\Support\Notify;
use App\Support\Settings;
use App\Support\UserError;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index(Request $r)
    {
        $u = $this->admin();
        $status = $r->query('show') === 'rejected' ? 'REJECTED' : 'PENDING';
        // Free trial bookings are handled in Free trials, not here.
        $apps = User::with('studentProfile', 'teacherProfile')->where('status', $status)
            ->whereDoesntHave('trialRequests', fn ($q) => $q->whereIn('status', ['REQUESTED', 'SCHEDULED', 'COMPLETED']))->oldest()->get();
        return view('applications.index', [
            'u' => $u, 'status' => $status, 'apps' => $apps,
            'courses' => Course::where('active', true)->get(['id', 'name']),
            'teachers' => User::where('role', 'TEACHER')->where('status', 'ACTIVE')->with('teacherProfile')->orderBy('name')->get(),
            'payrollCurrency' => Settings::get('academy.payrollCurrency'),
        ]);
    }

    private function approveOne(string $actorId, User $u): void
    {
        $u->forceFill(['status' => 'ACTIVE', 'approved_at' => now('UTC'), 'rejection_note' => null])->save();
        Activity::log($actorId, 'user.approve', 'User', $u->id, ['role' => $u->role]);
        Notify::send($u->id, 'approved', [], '/dashboard');
    }

    public function approve(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $u = User::find($r->text('userId'));
            if (!$u) throw new UserError('Application not found.');
            if (!in_array($u->status, ['PENDING', 'REJECTED'], true)) throw new UserError('This application has already been decided.');
            // Teachers: pay is agreed at onboarding (per hour or a fixed monthly salary).
            $pay = $u->role === 'TEACHER' ? TeacherController::parsePay($r) : null;
            if ($u->role === 'STUDENT' && $r->filled('teacherId') && $r->filled('courseId')) {
                StudentController::assertNotEnrolled($u->id, $r->input('courseId'));
                $planId = $r->input('feePlanId') ?: Currency::defaultPlanId($u->id, $r->input('courseId'));
            }
            $this->approveOne($me->id, $u);
            if ($pay) {
                $u->teacherProfile()->updateOrCreate(['user_id' => $u->id], $pay);
                Activity::log($me->id, 'teacher.pay', 'User', $u->id, $pay);
            }
            if (isset($planId)) {
                Enrollment::create(['student_id' => $u->id, 'teacher_id' => $r->input('teacherId'), 'course_id' => $r->input('courseId'), 'fee_plan_id' => $planId, 'schedule' => $r->input('schedule') ?: null]);
                Activity::log($me->id, 'enrollment.create', 'User', $u->id, ['teacherId' => $r->input('teacherId'), 'courseId' => $r->input('courseId')]);
            }
            return "{$u->name} approved.";
        });
    }

    public function bulk(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $ids = array_values(array_filter((array) $r->input('ids', [])));
            if (!$ids) throw new UserError('Select at least one application.');
            if (User::whereIn('id', $ids)->where('role', 'TEACHER')->exists()) throw new UserError('Approve teachers one at a time, so you can set their pay.');
            $users = User::whereIn('id', $ids)->where('status', 'PENDING')->get();
            foreach ($users as $u) $this->approveOne($me->id, $u);
            return $users->count() . ' approved.';
        });
    }

    public function reject(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $u = User::findOrFail($r->text('userId'));
            $note = mb_substr(trim($r->text('note')), 0, 500);
            $u->forceFill(['status' => 'REJECTED', 'rejection_note' => $note ?: null])->save();
            Activity::log($me->id, 'user.reject', 'User', $u->id, ['note' => $note]);
            Notify::send($u->id, 'rejected', ['note' => $note]);
            return 'Application rejected.';
        });
    }
}
