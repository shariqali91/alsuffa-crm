<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Currency;
use App\Support\Finance;
use App\Support\Fmt;
use App\Support\JazzCash;
use App\Support\Notify;
use App\Support\Settings;
use App\Support\Uploads;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    private const PER = 40;
    public const STATUSES = ['DRAFT', 'UNPAID', 'PAID', 'PARTIALLY_PAID', 'OVERDUE', 'REFUNDED'];
    public const METHODS = ['BANK_TRANSFER', 'CASH', 'JAZZCASH', 'EASYPAISA'];

    /** Payments only go on issued invoices, and never for more than what is still owed. */
    public static function payableCheck(Invoice $inv, int $amountCents): void
    {
        if ($inv->status === 'DRAFT') throw new UserError('This invoice is still a draft. Issue it before recording payments.');
        if ($inv->status === 'REFUNDED') throw new UserError('This invoice was refunded.');
        $balance = $inv->total_cents - $inv->paid_cents;
        if ($balance <= 0) throw new UserError('This invoice is already fully paid.');
        if ($amountCents > $balance) throw new UserError('That is more than the balance due (' . Fmt::money($balance, $inv->currency) . ').');
    }

    private function query(Request $r)
    {
        $u = $this->user();
        if ($u->isTeacher()) abort(404);
        $ids = Access::visibleStudentIds($u);
        return Invoice::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('student_id', $ids))
            ->when(!$u->isAdmin(), fn ($q) => $q->where('status', '!=', 'DRAFT'))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->query('status')))
            ->when($r->filled('period'), fn ($q) => $q->where('period', $r->query('period')))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', '%' . $r->query('q') . '%')
                ->orWhereHas('student', fn ($s) => $s->where('name', 'like', '%' . $r->query('q') . '%'))));
    }

    public function index(Request $r)
    {
        $u = $this->user();
        $q = $this->query($r);
        $page = max(1, (int) $r->query('page', 1));
        $total = (clone $q)->count();
        // Families pay in different currencies: convert before adding up (rates in Settings → Billing).
        $byCur = (clone $q)->groupBy('currency')->select('currency', DB::raw('sum(total_cents) t'), DB::raw('sum(paid_cents) p'))->get();
        return view('invoices.index', [
            'u' => $u, 'sp' => $r->query(), 'page' => $page, 'pages' => (int) ceil($total / self::PER),
            'invoices' => $q->with('student:id,name')->orderByDesc('issued_at')->orderByDesc('number')->skip(($page - 1) * self::PER)->take(self::PER)->get(),
            'billed' => $byCur->sum(fn ($c) => Currency::toReporting($c->t, $c->currency)), 'paid' => $byCur->sum(fn ($c) => Currency::toReporting($c->p, $c->currency)),
            'currencies' => $byCur->count(), 'rep' => Settings::get('academy.currency'),
            'periods' => Invoice::whereNotNull('period')->distinct()->orderByDesc('period')->limit(12)->pluck('period'),
            'credit' => $u->isAdmin() ? [] : \App\Models\AdvancePayment::whereIn('student_id', Access::visibleStudentIds($u) ?? [])->where('status', 'ACTIVE')
                ->groupBy('currency')->selectRaw('currency, sum(remaining_cents) c')->pluck('c', 'currency')->all(),
        ]);
    }

    public function show(Request $r, string $id)
    {
        $u = $this->user();
        $inv = Invoice::with(['items', 'payments' => fn ($q) => $q->orderByDesc('id'), 'student.studentProfile.parent'])->find($id);
        if (!$inv || !Access::canViewInvoice($u, $inv) || (!$u->isAdmin() && $inv->status === 'DRAFT')) abort(404);
        $balance = $inv->total_cents - $inv->paid_cents;
        return view('invoices.show', ['u' => $u, 'inv' => $inv, 'admin' => $u->isAdmin(), 'balance' => $balance,
            'payable' => $balance > 0 && $inv->isOpen(), 'b' => Settings::get('billing'), 'jazzcash' => JazzCash::configured(), 'sp' => $r->query()]);
    }

    public function create()
    {
        $this->admin();
        return view('invoices.create', ['students' => User::where('role', 'STUDENT')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name', 'email']),
            'currencies' => Settings::get('academy.currencies'), 'due' => now('UTC')->addDays((int) Settings::get('billing.invoiceDueDays'))->format('Y-m-d')]);
    }

    public function store(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $studentId = $r->text('studentId');
            if (!User::where('id', $studentId)->where('role', 'STUDENT')->exists()) throw new UserError('Choose a student.');
            $chosen = strtoupper(trim($r->text('currency')));
            if ($chosen && !preg_match('/^[A-Z]{3}$/', $chosen)) throw new UserError('Choose a currency.');
            $currency = $chosen ?: Currency::forStudent($studentId)['currency'];
            $items = [];
            foreach (range(0, 3) as $i) {
                $desc = trim($r->text("desc_$i"));
                if ($desc === '') continue;
                $qty = $r->input("qty_$i", 1);
                $unit = $r->input("unit_$i", 0);
                if ($unit === null || $unit === '') $unit = 0;
                if (!is_numeric($unit) || $unit < 0) throw new UserError("Price for \"$desc\" must be 0 or more.");
                if (!ctype_digit((string) $qty) || $qty < 1 || $qty > 1000) throw new UserError("Quantity for \"$desc\" must be a whole number from 1 to 1000.");
                $unitCents = (int) round($unit * 100);
                $items[] = ['description' => mb_substr($desc, 0, 200), 'quantity' => (int) $qty, 'unit_cents' => $unitCents, 'amount_cents' => $unitCents * (int) $qty];
            }
            if (!$items) throw new UserError('Add at least one line item.');
            $subtotal = array_sum(array_column($items, 'amount_cents'));
            $disc = $r->input('discount', 0) ?: 0;
            if (!is_numeric($disc) || $disc < 0) throw new UserError('Discount must be 0 or more.');
            $discount = (int) round($disc * 100);
            if ($discount > $subtotal) throw new UserError("Discount can't be more than the subtotal.");
            $due = $r->filled('dueDate') ? Fmt::dateOnly($r->input('dueDate')) : now('UTC')->addDays(7);
            if (!$due) throw new UserError('Pick a valid due date.');
            $inv = Invoice::create(['number' => Finance::nextInvoiceNumber(), 'student_id' => $studentId, 'currency' => $currency, 'subtotal_cents' => $subtotal, 'discount_cents' => $discount,
                'total_cents' => $subtotal - $discount, 'due_date' => $due, 'notes' => $r->input('notes') ?: null, 'status' => $r->boolean('draft') ? 'DRAFT' : 'UNPAID']);
            $inv->items()->createMany($items);
            // Advance fees already paid cover the invoice first.
            if ($inv->status === 'UNPAID') Finance::applyAdvance($inv);
            $inv->refresh();
            if ($inv->status === 'UNPAID') Notify::send($studentId, 'invoiceDue', ['number' => $inv->number, 'amount' => Fmt::money($inv->total_cents, $currency), 'due' => $due->format('D M j Y')], "/invoices/{$inv->id}");
            Activity::log($me->id, 'invoice.create', 'Invoice', $inv->id, ['total' => $inv->total_cents]);
            return redirect("/invoices/{$inv->id}")->with('ok', 'Invoice created.');
        });
    }

    public function update(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $inv = Invoice::findOrFail($id);
            $disc = $r->input('discount', 0) ?: 0;
            if (!is_numeric($disc) || $disc < 0) throw new UserError('Discount must be 0 or more.');
            $discount = (int) round($disc * 100);
            if ($discount > $inv->subtotal_cents) throw new UserError("Discount can't be more than the subtotal.");
            if ($inv->paid_cents > $inv->subtotal_cents - $discount) throw new UserError('That discount would make the total less than what has already been paid.');
            $due = Fmt::dateOnly($r->text('dueDate'));
            if (!$due) throw new UserError('Pick a valid due date.');
            $was = $inv->status;
            $data = ['due_date' => $due, 'notes' => $r->input('notes') ?: null, 'discount_cents' => $discount, 'total_cents' => $inv->subtotal_cents - $discount];
            if (in_array($r->input('status'), ['DRAFT', 'UNPAID', 'REFUNDED'], true)) $data['status'] = $r->input('status');
            $inv->update($data);
            if (($data['status'] ?? null) !== 'REFUNDED') Finance::recalc($id);
            if ($was === 'DRAFT' && ($data['status'] ?? null) === 'UNPAID' && Finance::applyAdvance($inv->fresh())) $inv->refresh();
            if ($was === 'DRAFT' && ($data['status'] ?? null) === 'UNPAID' && $inv->status === 'UNPAID') {
                Notify::send($inv->student_id, 'invoiceDue', ['number' => $inv->number, 'amount' => Fmt::money($data['total_cents'], $inv->currency), 'due' => $due->format('D M j Y')], "/invoices/$id");
            }
            Activity::log($me->id, 'invoice.update', 'Invoice', $id, $data);
            return 'Invoice updated.';
        });
    }

    public function generate(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $period = $r->text('period');
            if (!preg_match('/^\d{4}-\d{2}$/', $period)) throw new UserError('Use YYYY-MM.');
            $ids = Finance::generateMonthlyInvoices($period, $r->boolean('draft'));
            Activity::log($me->id, 'invoice.generate', 'Invoice', null, ['period' => $period, 'count' => count($ids)]);
            return $ids ? count($ids) . " invoices created for $period." : "No new invoices: everyone with an active fee plan already has one for $period.";
        });
    }

    public function reminders(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $invoices = Invoice::whereIn('id', (array) $r->input('ids', []))->whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->get();
            if ($invoices->isEmpty()) throw new UserError('Select unpaid invoices first.');
            foreach ($invoices as $inv) {
                Notify::send($inv->student_id, 'invoiceDue', ['number' => $inv->number, 'amount' => Fmt::money($inv->balance(), $inv->currency), 'due' => $inv->due_date->format('D M j Y')], "/invoices/{$inv->id}", true);
                $inv->update(['last_reminder_at' => now('UTC')]);
            }
            Activity::log($me->id, 'invoice.remind', 'Invoice', null, ['count' => $invoices->count()]);
            return "Reminders sent for {$invoices->count()} invoices.";
        });
    }

    private static function amount(Request $r, ?int $default = null): int
    {
        $v = $r->input('amount');
        if (($v === null || $v === '') && $default !== null) return $default;
        if (!is_numeric($v)) throw new UserError('Enter an amount.');
        if ($v <= 0) throw new UserError('Amount must be more than 0.');
        return (int) round($v * 100);
    }

    public function manualPayment(Request $r, string $id)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $id) {
            $inv = Invoice::findOrFail($id);
            $amount = self::amount($r);
            $method = $r->input('method');
            if (!in_array($method, self::METHODS, true)) throw new UserError('Choose a payment method.');
            self::payableCheck($inv, $amount);
            $upload = Uploads::save($r->file('receipt'), 'receipt', $me->id);
            $p = Finance::recordPayment($id, $amount, $method, 'SUCCEEDED', $r->input('reference') ?: null, $upload, $me->id);
            Activity::log($me->id, 'payment.record', 'Payment', $p->id, ['invoiceId' => $id, 'amountCents' => $amount, 'method' => $method]);
            return "Payment {$p->receipt_number} recorded.";
        });
    }

    /** Student / parent uploads a bank-transfer, JazzCash or Easypaisa receipt for admin verification. */
    public function proof(Request $r, string $id)
    {
        $me = $this->need('STUDENT', 'PARENT');
        return $this->act(function () use ($r, $me, $id) {
            // The invoice comes from the address; a different invoiceId sent in the form is ignored.
            $inv = Invoice::find($id);
            $claimed = $r->input('invoiceId');
            if (!$inv || ($claimed && $claimed !== $id) || !Access::canViewInvoice($me, $inv)) abort(403, 'Not your invoice.');
            $method = $r->input('method');
            if (!in_array($method, ['BANK_TRANSFER', 'JAZZCASH', 'EASYPAISA'], true)) throw new UserError('Choose a payment method.');
            $amount = self::amount($r, $inv->balance());
            self::payableCheck($inv, $amount);
            $ref = trim($r->text('reference'));
            if (mb_strlen($ref) < 3) throw new UserError('Enter the transaction ID.');
            Uploads::validate($r->file('receipt'), 'receipt');
            if (!Uploads::present($r->file('receipt'))) throw new UserError('Attach a screenshot or PDF of your receipt.');
            $upload = Uploads::save($r->file('receipt'), 'receipt', $me->id);
            $p = Finance::recordPayment($id, $amount, $method, 'PENDING', mb_substr($ref, 0, 100), $upload);
            $how = strtolower(str_replace('_', ' ', $method));
            Notify::academy("Payment to verify: {$inv->number}", "A $how receipt for " . Fmt::money($amount, $inv->currency) . " was uploaded for invoice {$inv->number}. Reference: $ref.", '/payments?status=PENDING');
            Notify::inApp(Notify::adminIds(), 'payment.pending', 'Payment to verify', "{$inv->number}: " . Fmt::money($amount, $inv->currency) . " via $how", '/payments?status=PENDING');
            Activity::log($me->id, 'payment.submit-proof', 'Payment', $p->id, ['invoiceId' => $id, 'method' => $method]);
            return "Thank you. We'll confirm your payment within 1 working day.";
        });
    }
}
