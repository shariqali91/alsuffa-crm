<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\TrialRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Stats
{
    /** (present + late) / (present + late + absent), or null. */
    public static function rate(array $counts): ?int
    {
        $att = ($counts['PRESENT'] ?? 0) + ($counts['LATE'] ?? 0);
        $all = $att + ($counts['ABSENT'] ?? 0);
        return $all ? (int) round($att / $all * 100) : null;
    }

    public static function rateOf(iterable $rows): ?int
    {
        $c = [];
        foreach ($rows as $r) $c[$r->status ?? $r['status']] = ($c[$r->status ?? $r['status']] ?? 0) + 1;
        return self::rate($c);
    }

    public static function adminKpis(): array
    {
        $now = now('UTC');
        [$mStart] = Fmt::monthRange(Fmt::monthKey());
        $d30 = $now->copy()->subDays(30);
        $att = Attendance::join('class_sessions', 'class_sessions.id', '=', 'attendance.session_id')->where('class_sessions.start_at', '>=', $d30)
            ->groupBy('attendance.status')->select('attendance.status', DB::raw('count(*) as c'))->pluck('c', 'status')->all();
        // Cash in this month: invoice payments (not those paid from advance credit) + advance fees received.
        $revenue = Payment::where('status', 'SUCCEEDED')->where('method', '!=', 'ADVANCE')->where('paid_at', '>=', $mStart)->groupBy('currency')->select('currency', DB::raw('sum(amount_cents) as s'))->get()
            ->sum(fn ($r) => Currency::toReporting($r->s, $r->currency))
            + \App\Models\AdvancePayment::where('paid_at', '>=', $mStart)->groupBy('currency')->select('currency', DB::raw('sum(amount_cents) as s'))->get()
            ->sum(fn ($r) => Currency::toReporting($r->s, $r->currency));
        $outstanding = Invoice::whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->groupBy('currency')
            ->select('currency', DB::raw('sum(total_cents - paid_cents) as s'))->get()->sum(fn ($r) => Currency::toReporting($r->s, $r->currency));
        $enr = Enrollment::groupBy('status')->select('status', DB::raw('count(*) as c'))->pluck('c', 'status')->all();
        $trials = TrialRequest::where('created_at', '>=', $d30)->pluck('status');
        $decided = $trials->filter(fn ($s) => in_array($s, ['CONVERTED', 'NOT_CONVERTED', 'NO_SHOW']))->count();
        $ended = ($enr['CANCELLED'] ?? 0) + ($enr['PAUSED'] ?? 0);
        $activeE = $enr['ACTIVE'] ?? 0;
        return [
            'students' => User::where('role', 'STUDENT')->where('status', 'ACTIVE')->count(),
            'teachers' => User::where('role', 'TEACHER')->where('status', 'ACTIVE')->count(),
            'today' => ClassSession::whereBetween('start_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])->where('status', '!=', 'CANCELLED')->count(),
            'attendanceRate' => self::rate($att),
            'revenueCents' => $revenue,
            'outstandingCents' => $outstanding,
            'newApps' => User::where('created_at', '>=', $mStart)->whereIn('role', ['STUDENT', 'TEACHER'])->count(),
            'trials' => $trials->count(),
            'trialConversion' => $decided ? (int) round($trials->filter(fn ($s) => $s === 'CONVERTED')->count() / $decided * 100) : null,
            'churnPct' => $activeE + $ended ? (int) round($ended / ($activeE + $ended) * 100) : 0,
        ];
    }

    /** Billed vs collected per month (reporting currency, whole units). */
    public static function revenueByMonth(int $months = 6): array
    {
        $first = now('UTC')->startOfMonth()->subMonths($months - 1);
        $keys = [];
        for ($i = 0; $i < $months; $i++) $keys[] = $first->copy()->addMonths($i)->format('Y-m');
        $collected = [];
        $cash = Payment::where('status', 'SUCCEEDED')->where('method', '!=', 'ADVANCE')->where('paid_at', '>=', $first)->get(['paid_at', 'amount_cents', 'currency'])
            ->concat(\App\Models\AdvancePayment::where('paid_at', '>=', $first)->get(['paid_at', 'amount_cents', 'currency']));
        foreach ($cash as $p) {
            $k = $p->paid_at->format('Y-m');
            $collected[$k] = ($collected[$k] ?? 0) + Currency::toReporting($p->amount_cents, $p->currency);
        }
        $billed = [];
        foreach (Invoice::whereIn('period', $keys)->where('status', '!=', 'DRAFT')->groupBy('period', 'currency')->select('period', 'currency', DB::raw('sum(total_cents) as s'))->get() as $b) {
            $billed[$b->period] = ($billed[$b->period] ?? 0) + Currency::toReporting($b->s, $b->currency);
        }
        return array_map(fn ($k) => ['month' => Fmt::monthLabel($k, true), 'collected' => ($collected[$k] ?? 0) / 100, 'billed' => ($billed[$k] ?? 0) / 100], $keys);
    }

    /** Weekly attendance rate over the last N weeks. $teacherId limits to one teacher. */
    public static function attendanceByWeek(?string $teacherId = null, int $weeks = 8): array
    {
        $since = now('UTC')->subDays($weeks * 7);
        $rows = Attendance::join('class_sessions', 'class_sessions.id', '=', 'attendance.session_id')
            ->where('class_sessions.start_at', '>=', $since)->where('class_sessions.start_at', '<', now('UTC'))
            ->when($teacherId, fn ($q) => $q->where('class_sessions.teacher_id', $teacherId))
            ->get(['attendance.status', 'class_sessions.start_at']);
        $buckets = array_fill(0, $weeks, []);
        foreach ($rows as $r) {
            $i = min($weeks - 1, (int) floor((\Carbon\Carbon::parse($r->start_at, 'UTC')->getTimestamp() - $since->getTimestamp()) / (7 * 86400)));
            $buckets[$i][$r->status] = ($buckets[$i][$r->status] ?? 0) + 1;
        }
        return array_map(fn ($c, $i) => ['week' => $since->copy()->addDays($i * 7)->format('j M'), 'rate' => self::rate($c)], $buckets, array_keys($buckets));
    }
}
