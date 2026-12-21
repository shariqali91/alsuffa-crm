<?php

namespace App\Http\Controllers;

use App\Models\AdvancePayment;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Currency;
use App\Support\Fmt;
use App\Support\Settings;
use App\Models\Payment;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Finance;
use App\Support\JazzCash;
use App\Support\UserError;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private const PER = 40;

    public function index(Request $r)
    {
        $u = $this->admin();
        $q = Payment::query()
            ->when($r->filled('status'), fn ($x) => $x->where('status', $r->query('status')))
            ->when($r->filled('method'), fn ($x) => $x->where('method', $r->query('method')))
            ->when(Fmt::validDate($r->query('from')), fn ($x, $from) => $x->where('created_at', '>=', $from . ' 00:00:00'))
            ->when(Fmt::validDate($r->query('to')), fn ($x, $to) => $x->where('created_at', '<', \Carbon\Carbon::parse($to)->addDay()->format('Y-m-d 00:00:00')))
            ->when($r->filled('q'), function ($x) use ($r) {
                $t = '%' . $r->query('q') . '%';
                $x->where(fn ($w) => $w->where('receipt_number', 'like', $t)->orWhere('reference', 'like', $t)
                    ->orWhereHas('invoice', fn ($i) => $i->where('number', 'like', $t)->orWhereHas('student', fn ($s) => $s->where('name', 'like', $t))));
            });
        $page = max(1, (int) $r->query('page', 1));
        $total = (clone $q)->count();
        return view('payments.index', ['u' => $u, 'sp' => $r->query(), 'page' => $page, 'pages' => (int) ceil($total / self::PER),
            'payments' => $q->with('invoice.student:id,name')->latest('created_at')->skip(($page - 1) * self::PER)->take(self::PER)->get(),
            'pending' => Payment::where('status', 'PENDING')->count(),
            'openInvoices' => Invoice::with('student:id,name')->whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->orderBy('due_date')->get(),
            'students' => self::studentFees(),
            'advances' => AdvancePayment::with('student:id,name')->latest('paid_at')->limit(50)->get(),
            'heldByCur' => AdvancePayment::where('status', 'ACTIVE')->groupBy('currency')->selectRaw('currency, sum(remaining_cents) c')->pluck('c', 'currency')]);
    }

    /** Active students with their billing currency and monthly fee (sum of active monthly plans), for the advance form. */
    public static function studentFees(): array
    {
        $out = [];
        foreach (User::where('role', 'STUDENT')->where('status', 'ACTIVE')->with(['studentEnrollments' => fn ($q) => $q->where('status', 'ACTIVE')->with('feePlan')])->orderBy('name')->get(['id', 'name', 'country']) as $s) {
            $cur = Currency::forStudent($s->id)['currency'];
            $monthly = $s->studentEnrollments->filter(fn ($e) => $e->feePlan && $e->feePlan->currency === $cur)
                ->sum(fn ($e) => $e->feePlan->billing_type === 'MONTHLY' ? $e->feePlan->amount_cents : $e->feePlan->amount_cents * $e->feePlan->classes_per_month);
            $out[] = ['id' => $s->id, 'name' => $s->name, 'currency' => $cur, 'monthly' => (int) $monthly];
        }
        return $out;
    }

    /**
     * Records a payment from the Payments page. Regular: pays an existing invoice. Advance: money paid ahead, held as
     * credit and used automatically for the student's invoices.
     */
    public function record(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $type = $r->input('type');
            if (!in_array($type, ['REGULAR', 'ADVANCE'], true)) throw new UserError('Choose Regular or Advance.');
            $method = $r->input('method');
            if (!in_array($method, InvoiceController::METHODS, true)) throw new UserError('Choose how the money was paid.');
            $v = $r->input('amount');
            if (!is_numeric($v) || $v <= 0) throw new UserError('Amount must be more than 0.');
            $amount = (int) round($v * 100);
            $ref = mb_substr(trim($r->text('reference')), 0, 120) ?: null;
            if ($type === 'REGULAR') {
                $inv = Invoice::find($r->text('invoiceId'));
                if (!$inv) throw new UserError('Choose the invoice this payment is for.');
                InvoiceController::payableCheck($inv, $amount);
                $p = Finance::recordPayment($inv->id, $amount, $method, 'SUCCEEDED', $ref, null, $me->id);
                Activity::log($me->id, 'payment.record', 'Payment', $p->id, ['invoiceId' => $inv->id, 'amountCents' => $amount, 'method' => $method]);
                return "Payment {$p->receipt_number} recorded on {$inv->number}.";
            }
            $student = User::where('id', $r->input('studentId'))->where('role', 'STUDENT')->first();
            if (!$student) throw new UserError('Choose the student who paid in advance.');
            $months = $r->filled('months') ? (int) $r->input('months') : null;
            if ($months !== null && ($months < 1 || $months > 24)) throw new UserError('Months must be between 1 and 24.');
            $currency = Currency::forStudent($student->id)['currency'];
            $a = Finance::recordAdvance($student->id, $amount, $currency, $method, $ref, $months, mb_substr($r->text('note'), 0, 300) ?: null, $me->id, $r->boolean('settleOpen'));
            Activity::log($me->id, 'payment.advance', 'AdvancePayment', $a->id, ['studentId' => $student->id, 'amountCents' => $amount, 'currency' => $currency, 'months' => $months]);
            $used = $a->amount_cents - $a->remaining_cents;
            return "Advance {$a->receipt_number} of " . Fmt::money($amount, $currency) . " recorded for {$student->name}"
                . ($used ? '; ' . Fmt::money($used, $currency) . ' paid their unpaid invoices' : '') . '; ' . Fmt::money($a->remaining_cents, $currency) . ' held as credit.';
        });
    }

    /** Gives back the unused part of an advance (the money itself is returned outside the app). */
    public function refundAdvance(string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($me, $id) {
            $a = AdvancePayment::findOrFail($id);
            if ($a->status !== 'ACTIVE' || $a->remaining_cents <= 0) throw new UserError('Nothing left to refund on this advance.');
            $left = $a->remaining_cents;
            $a->update(['remaining_cents' => 0, 'refunded_cents' => $a->refunded_cents + $left, 'status' => 'REFUNDED', 'refunded_at' => now('UTC')]);
            Activity::log($me->id, 'payment.advance-refund', 'AdvancePayment', $id, ['amountCents' => $left]);
            return 'Unused ' . Fmt::money($left, $a->currency) . ' marked as refunded. Return it through the original method.';
        });
    }

    public function verify(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $decision = $r->input('decision');
            if (!in_array($decision, ['approve', 'reject'], true)) throw new UserError('Choose approve or reject.');
            $p = Payment::with('invoice')->findOrFail($id);
            if ($p->status !== 'PENDING') throw new UserError('This payment has already been reviewed.');
            if ($decision === 'approve') InvoiceController::payableCheck($p->invoice, $p->amount_cents);
            $p->update(['status' => $decision === 'approve' ? 'SUCCEEDED' : 'FAILED', 'paid_at' => $decision === 'approve' ? now('UTC') : null, 'recorded_by_id' => $me->id]);
            Finance::recalc($p->invoice_id);
            if ($decision === 'approve') Finance::paymentNotice($p->fresh());
            Activity::log($me->id, "payment.$decision", 'Payment', $id);
            return $decision === 'approve' ? 'Payment approved.' : 'Payment rejected.';
        });
    }

    public function refund(string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($me, $id) {
            $p = Payment::findOrFail($id);
            if ($p->status !== 'SUCCEEDED') throw new UserError('Only successful payments can be refunded.');
            $p->update(['status' => 'REFUNDED']);
            if ($p->method === 'ADVANCE' && ($a = $p->advance)) {
                // Paid from credit: the money goes back to the family's advance balance.
                $a->update(['remaining_cents' => $a->remaining_cents + $p->amount_cents, 'status' => 'ACTIVE']);
                Finance::recalc($p->invoice_id);
                Activity::log($me->id, 'payment.refund', 'Payment', $id, ['amountCents' => $p->amount_cents, 'toAdvance' => $a->id]);
                return 'Returned to the advance credit (' . Fmt::money($a->remaining_cents, $a->currency) . ' now available).';
            }
            Finance::recalc($p->invoice_id);
            Activity::log($me->id, 'payment.refund', 'Payment', $id, ['amountCents' => $p->amount_cents]);
            return 'Marked as refunded. Return the money through the original method.';
        });
    }

    /** Builds the signed JazzCash form and auto-submits it to the hosted checkout page. PKR invoices only. */
    public function jazzcashStart(string $id)
    {
        $u = $this->need('STUDENT', 'PARENT');
        abort_unless(JazzCash::configured(), 503, 'JazzCash is not set up');
        $inv = Invoice::findOrFail($id);
        if (!Access::canViewInvoice($u, $inv)) abort(403);
        abort_unless($inv->currency === 'PKR', 400, 'JazzCash accepts PKR invoices only');
        abort_unless($inv->balance() > 0, 400, 'Nothing to pay');
        $fields = JazzCash::fields('T' . now('UTC')->format('YmdHisv'), $inv->balance(), $inv->number, "Al-Suffa invoice {$inv->number}", url('/payments/jazzcash/return'));
        return response()->view('payments.jazzcash', ['url' => JazzCash::url(), 'fields' => $fields]);
    }

    /** JazzCash posts the result here. The hash is verified before anything is recorded. */
    public function jazzcashReturn(Request $r)
    {
        $f = array_map('strval', $r->all());
        $inv = Invoice::where('number', $f['pp_BillReference'] ?? '')->first();
        if (!$inv) return redirect('/invoices', 303);
        $valid = JazzCash::configured() && !empty($f['pp_SecureHash']) && hash_equals(JazzCash::hash($f), strtoupper($f['pp_SecureHash']));
        if (!$valid || ($f['pp_ResponseCode'] ?? '') !== '000') {
            Activity::log(null, 'payment.jazzcash.failed', 'Invoice', $inv->id, ['code' => $f['pp_ResponseCode'] ?? null, 'valid' => $valid]);
            return redirect("/invoices/{$inv->id}?jc=failed", 303);
        }
        $ref = $f['pp_TxnRefNo'] ?? '';
        if (!Payment::where('reference', $ref)->where('method', 'JAZZCASH')->exists()) {
            $p = Finance::recordPayment($inv->id, (int) $f['pp_Amount'], 'JAZZCASH', 'SUCCEEDED', $ref);
            Activity::log(null, 'payment.jazzcash', 'Payment', $p->id, ['invoiceId' => $inv->id]);
        }
        return redirect("/invoices/{$inv->id}?paid=1", 303);
    }
}
