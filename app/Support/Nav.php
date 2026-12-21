<?php

namespace App\Support;

use App\Models\Message;
use App\Models\TrialRequest;
use App\Models\User;

/** Sidebar menu per role, with counts on the items that need attention. */
class Nav
{
    public static function items(User $u): array
    {
        $N = fn ($href, $key, $icon, $badge = 0) => ['href' => $href, 'label' => I18n::t($key), 'icon' => $icon, 'badge' => $badge];
        $msgs = Message::where('recipient_id', $u->id)->whereNull('read_at')->count();
        if ($u->isAdmin()) {
            $apps = User::where('status', 'PENDING')->whereDoesntHave('trialRequests', fn ($q) => $q->whereIn('status', ['REQUESTED', 'SCHEDULED', 'COMPLETED']))->count();
            $trials = TrialRequest::whereIn('status', ['REQUESTED', 'COMPLETED'])->count();
            $nav = [
                $N('/dashboard', 'dashboard', 'layout-dashboard'), $N('/board', 'board', 'kanban'), $N('/trials', 'trials', 'sparkles', $trials), $N('/applications', 'applications', 'inbox', $apps),
                $N('/students', 'students', 'users'), $N('/teachers', 'teachers', 'graduation-cap'), $N('/courses', 'courses', 'book-open'),
                $N('/classes', 'classes', 'calendar-days'), $N('/attendance', 'attendance', 'clipboard-check'), $N('/progress', 'progress', 'trending-up'), $N('/reports/monthly', 'monthlyReports', 'scroll-text'),
                $N('/audits', 'audits', 'shield-check'), $N('/invoices', 'invoices', 'receipt'), $N('/payments', 'payments', 'wallet'), $N('/payroll', 'payroll', 'banknote'),
            ];
            if ($u->role === 'SUPER_ADMIN') $nav[] = $N('/finance', 'finance', 'chart-pie');
            array_push($nav, $N('/announcements', 'announcements', 'megaphone'), $N('/messages', 'messages', 'message-square', $msgs),
                $N('/activity', 'activity', 'history'), $N('/settings', 'settings', 'settings'));
        } elseif ($u->isTeacher()) {
            $trials = TrialRequest::where('teacher_id', $u->id)->where('status', 'SCHEDULED')->count();
            $nav = [
                $N('/dashboard', 'dashboard', 'layout-dashboard'), $N('/classes', 'classes', 'calendar-days'), $N('/my-trials', 'trials', 'sparkles', $trials),
                $N('/students', 'students', 'users'), $N('/attendance', 'attendance', 'clipboard-check'), $N('/progress', 'progress', 'trending-up'),
                $N('/audits', 'audits', 'shield-check'), $N('/payroll', 'payouts', 'banknote'), $N('/announcements', 'announcements', 'megaphone'),
                $N('/messages', 'messages', 'message-square', $msgs),
            ];
        } else {
            $nav = [
                $N('/dashboard', 'dashboard', 'layout-dashboard'), $N('/classes', 'classes', 'calendar-days'), $N('/attendance', 'attendance', 'clipboard-check'),
                $N('/progress', 'progress', 'trending-up'), $N('/invoices', 'invoices', 'receipt'), $N('/announcements', 'announcements', 'megaphone'),
                $N('/messages', 'messages', 'message-square', $msgs),
            ];
        }
        $nav[] = $N('/profile', 'profile', 'circle-user');
        return $nav;
    }
}
