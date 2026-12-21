<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;

/**
 * Super-admin finance figures for one month, in the reporting currency (academy billing currency).
 *  - Billed: invoices for the month (not drafts), after discounts.
 *  - Collected: successful payments received in the month (cash basis).
 *  - Teacher cost: payroll for the month (payouts, or an estimate if payroll hasn't been run).
 *  - Per teacher: fees from their students' enrolments (each invoice line knows its enrolment).
 */
class Cfo
{
    public static function report(string $period): array
    {
        $rep = Settings::get('academy.currency');
        $rates = Settings::get('billing.exchangeRates');
        $payrollCur = Settings::get('academy.payrollCurrency');
        $missing = [];
        $conv = function ($cents, $cur) use ($rep, $rates, &$missing) {
            if ($cur !== $rep && empty($rates[$cur])) $missing[$cur] = true;
            return (int) round($cents * ($cur === $rep ? 1 : ($rates[$cur] ?? 0) / ($rates[$rep] ?? 1)));
        };
        [$start, $end] = Fmt::monthRange($period);
        $now = now('UTC');

        $invoices = Invoice::where('period', $period)->where('status', '!=', 'DRAFT')->with('items.enrollment.course')->get();
        // Cash received: invoice payments (not those paid from advance credit, which is money already counted) + advance fees.
        $payments = Payment::where('paid_at', '>=', $start)->where('paid_at', '<', $end)->where('method', '!=', 'ADVANCE')->get();
        $advances = \App\Models\AdvancePayment::where('paid_at', '>=', $start)->where('paid_at', '<', $end)->get();
        $advRefunds = \App\Models\AdvancePayment::where('refunded_at', '>=', $start)->where('refunded_at', '<', $end)->get();
        $held = \App\Models\AdvancePayment::where('status', 'ACTIVE')->get(['remaining_cents', 'currency']);
        $open = Invoice::whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->get(['total_cents', 'paid_cents', 'currency', 'due_date']);
        $teachers = User::where('role', 'TEACHER')->whereIn('status', ['ACTIVE', 'SUSPENDED'])->with('teacherProfile')->orderBy('name')->get();
        $sessions = ClassSession::where('start_at', '>=', $start)->where('start_at', '<', $end)->where('status', 'COMPLETED')
            ->with('attendance:id,session_id,status')->get(['id', 'teacher_id', 'duration_min']);
        $payouts = Payout::where('period', $period)->get();
        $active = Enrollment::where('status', 'ACTIVE')->get(['teacher_id', 'student_id']);

        $billed = $invoices->sum(fn ($i) => $conv($i->total_cents, $i->currency));
        $discounts = $invoices->sum(fn ($i) => $conv($i->discount_cents, $i->currency));
        $paidOnPeriod = $invoices->sum(fn ($i) => $conv($i->paid_cents, $i->currency));
        $ok = $payments->where('status', 'SUCCEEDED');
        $advanceIn = $advances->sum(fn ($a) => $conv($a->amount_cents, $a->currency));
        $collected = $ok->sum(fn ($p) => $conv($p->amount_cents, $p->currency)) + $advanceIn;
        $refunded = $payments->where('status', 'REFUNDED')->sum(fn ($p) => $conv($p->amount_cents, $p->currency))
            + $advRefunds->sum(fn ($a) => $conv($a->refunded_cents, $a->currency));
        $advanceHeld = $held->sum(fn ($a) => $conv($a->remaining_cents, $a->currency));

        $ageing = ['current' => 0, 'd1_30' => 0, 'd31_60' => 0, 'd61_90' => 0, 'd90' => 0];
        foreach ($open as $i) {
            $bal = $conv($i->total_cents - $i->paid_cents, $i->currency);
            $days = (int) floor(($now->getTimestamp() - $i->due_date->getTimestamp()) / 86400);
            $k = $days <= 0 ? 'current' : ($days <= 30 ? 'd1_30' : ($days <= 60 ? 'd31_60' : ($days <= 90 ? 'd61_90' : 'd90')));
            $ageing[$k] += $bal;
        }
        $byMethod = [];
        foreach ($ok as $p) $byMethod[$p->method] = ($byMethod[$p->method] ?? 0) + $conv($p->amount_cents, $p->currency);
        foreach ($advances as $a) $byMethod[$a->method] = ($byMethod[$a->method] ?? 0) + $conv($a->amount_cents, $a->currency);
        arsort($byMethod);

        $perTeacher = [];
        foreach ($teachers as $t) {
            $mine = $sessions->where('teacher_id', $t->id);
            $absent = $mine->filter(fn ($s) => $s->attendance->contains('status', 'TEACHER_ABSENT'));
            $taught = $mine->reject(fn ($s) => $absent->contains('id', $s->id));
            $minutes = (int) $taught->sum('duration_min');
            $payout = $payouts->firstWhere('teacher_id', $t->id);
            $started = $t->approved_at ?? $t->created_at;
            $costNative = $payout ? $payout->amount_cents : ($started->lt($end) ? Finance::teacherPay($t->teacherProfile, $minutes) : 0);
            $cost = $conv($costNative, $payout->currency ?? $payrollCur);
            $tBilled = 0; $tCollected = 0;
            foreach ($invoices as $inv) {
                $ratio = $inv->subtotal_cents ? $inv->total_cents / $inv->subtotal_cents : 0;
                $paidRatio = $inv->total_cents ? min(1, $inv->paid_cents / $inv->total_cents) : 0;
                foreach ($inv->items as $it) {
                    if ($it->enrollment?->teacher_id !== $t->id) continue;
                    $net = $conv((int) round($it->amount_cents * $ratio), $inv->currency);
                    $tBilled += $net;
                    $tCollected += (int) round($net * $paidRatio);
                }
            }
            $p = $t->teacherProfile;
            $perTeacher[] = [
                'id' => $t->id, 'name' => $t->name ?? $t->email, 'status' => $t->status,
                'payType' => $p->pay_type ?? 'HOURLY', 'payRate' => ($p->pay_type ?? '') === 'MONTHLY' ? $p->monthly_salary_cents : ($p->rate_cents_per_hour ?? 0),
                'students' => $active->where('teacher_id', $t->id)->pluck('student_id')->unique()->count(),
                'classes' => $taught->count(), 'teacherAbsent' => $absent->count(), 'hours' => round($minutes / 60, 1),
                'billed' => $tBilled, 'collected' => $tCollected, 'cost' => $cost, 'costNative' => $costNative,
                'payoutStatus' => $payout->status ?? 'ESTIMATE', 'margin' => $tCollected - $cost,
                'marginPct' => $tCollected ? (int) round(($tCollected - $cost) / $tCollected * 100) : null,
                'costPerHour' => $minutes ? (int) round($cost / ($minutes / 60)) : null,
            ];
        }
        usort($perTeacher, fn ($a, $b) => $b['collected'] <=> $a['collected']);

        $byCourse = []; $unattributed = 0;
        foreach ($invoices as $inv) {
            $ratio = $inv->subtotal_cents ? $inv->total_cents / $inv->subtotal_cents : 0;
            foreach ($inv->items as $it) {
                $net = $conv((int) round($it->amount_cents * $ratio), $inv->currency);
                if (!$it->enrollment) { $unattributed += $net; continue; }
                $cid = $it->enrollment->course_id;
                $byCourse[$cid] ??= ['name' => $it->enrollment->course->name, 'billed' => 0, 'students' => []];
                $byCourse[$cid]['billed'] += $net;
                $byCourse[$cid]['students'][$inv->student_id] = true;
            }
        }
        $byCourse = array_map(fn ($c) => ['name' => $c['name'], 'billed' => $c['billed'], 'students' => count($c['students'])], array_values($byCourse));
        usort($byCourse, fn ($a, $b) => $b['billed'] <=> $a['billed']);

        $teacherCost = array_sum(array_column($perTeacher, 'cost'));
        $payrollPaid = array_sum(array_map(fn ($t) => $t['payoutStatus'] === 'PAID' ? $t['cost'] : 0, $perTeacher));
        $billedStudents = $invoices->pluck('student_id')->unique()->count();
        $net = $collected - $refunded;

        return [
            'period' => $period, 'currency' => $rep, 'payrollCurrency' => $payrollCur, 'missingRates' => array_keys($missing),
            'payrollEstimated' => collect($perTeacher)->contains(fn ($t) => $t['payoutStatus'] === 'ESTIMATE' && $t['costNative'] > 0),
            'totals' => [
                'billed' => $billed, 'discounts' => $discounts, 'collected' => $collected, 'refunded' => $refunded, 'netCollected' => $net,
                'advanceReceived' => $advanceIn, 'advanceHeld' => $advanceHeld,
                'teacherCost' => $teacherCost, 'payrollPaid' => $payrollPaid, 'payrollPending' => $teacherCost - $payrollPaid,
                'margin' => $net - $teacherCost, 'marginPct' => $collected ? (int) round(($net - $teacherCost) / $collected * 100) : null,
                'collectionRate' => $billed ? (int) round($paidOnPeriod / $billed * 100) : null,
                'outstanding' => array_sum($ageing), 'billedStudents' => $billedStudents, 'arpu' => $billedStudents ? (int) round($billed / $billedStudents) : 0,
            ],
            'ageing' => $ageing,
            'byMethod' => array_map(fn ($m, $a) => ['method' => $m, 'amount' => $a], array_keys($byMethod), $byMethod),
            'byCourse' => $byCourse, 'unattributed' => $unattributed, 'perTeacher' => $perTeacher,
        ];
    }

    /** Billed, collected, teacher cost and margin for the last N months (whole units, reporting currency). */
    public static function trend(int $months = 12): array
    {
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $k = now('UTC')->startOfMonth()->subMonths($i)->format('Y-m');
            $r = self::report($k);
            $out[] = ['month' => \Carbon\Carbon::createFromFormat('Y-m-d', "$k-01")->format('M y'), 'billed' => $r['totals']['billed'] / 100,
                'collected' => $r['totals']['netCollected'] / 100, 'cost' => $r['totals']['teacherCost'] / 100, 'margin' => $r['totals']['margin'] / 100];
        }
        return $out;
    }
}
