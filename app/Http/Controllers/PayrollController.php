<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Support\Activity;
use App\Support\Finance;
use App\Support\Fmt;
use App\Support\Notify;
use App\Support\UserError;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index(Request $r)
    {
        $u = $this->need('ADMIN', 'TEACHER');
        $payouts = Payout::with('teacher:id,name')->when(!$u->isAdmin(), fn ($q) => $q->where('teacher_id', $u->id))
            ->when($r->filled('period'), fn ($q) => $q->where('period', $r->query('period')))
            ->orderByDesc('period')->limit(200)->get()->sortBy([['period', 'desc'], ['teacher.name', 'asc']]);
        return view('payroll.index', ['u' => $u, 'payouts' => $payouts, 'lastMonth' => now('UTC')->startOfMonth()->subMonth()->format('Y-m')]);
    }

    public function run(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $period = $r->text('period');
            if (!preg_match('/^\d{4}-\d{2}$/', $period)) throw new UserError('Use YYYY-MM.');
            $res = Finance::calculatePayouts($period);
            Activity::log($me->id, 'payroll.calculate', 'Payout', null, ['period' => $period, 'teachers' => count($res)]);
            return 'Payouts calculated for ' . count($res) . " teachers ($period).";
        });
    }

    public function markPaid(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $p = Payout::findOrFail($id);
            if ($p->status === 'PAID') throw new UserError('This payout is already marked as paid.');
            $p->update(['status' => 'PAID', 'paid_at' => now('UTC'), 'reference' => $r->input('reference') ?: null]);
            Notify::inApp([$p->teacher_id], 'payout', 'Payout sent', "Your payout for {$p->period} (" . Fmt::money($p->amount_cents, $p->currency) . ') has been paid.', '/payroll');
            Activity::log($me->id, 'payroll.paid', 'Payout', $id, ['amountCents' => $p->amount_cents]);
            return 'Marked as paid.';
        });
    }
}
