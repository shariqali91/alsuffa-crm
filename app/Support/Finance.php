<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;

class Finance
{
    private static function nextNumber(string $prefix, string $kind): string
    {
        $ym = now('UTC')->format('Ym');
        $n = ($kind === 'invoice' ? Invoice::count() : Payment::count() + \App\Models\AdvancePayment::count()) + 1;
        // Skip numbers already taken (e.g. after deletions) so numbers stay unique.
        while (true) {
            $candidate = sprintf('%s-%s-%04d', $prefix, $ym, $n);
            $taken = $kind === 'invoice' ? Invoice::where('number', $candidate)->exists()
                : (Payment::where('receipt_number', $candidate)->exists() || \App\Models\AdvancePayment::where('receipt_number', $candidate)->exists());
            if (!$taken) return $candidate;
            $n++;
        }
    }
    public static function nextInvoiceNumber(): string { return self::nextNumber('INV', 'invoice'); }
    public static function nextReceiptNumber(): string { return self::nextNumber('RCT', 'payment'); }

    /** Invoices for every student with active, billable enrolments. Skips students already invoiced for the period. */
    public static function generateMonthlyInvoices(string $period, bool $draft = false): array
    {
        [$start, $end] = Fmt::monthRange($period);
        $students = User::where('role', 'STUDENT')->where('status', 'ACTIVE')
            ->whereHas('studentEnrollments', fn ($q) => $q->where('status', 'ACTIVE')->whereNotNull('fee_plan_id'))
            ->with(['studentProfile', 'studentEnrollments' => fn ($q) => $q->where('status', 'ACTIVE')->whereNotNull('fee_plan_id')->with('feePlan', 'course')])
            ->withCount(['invoices' => fn ($q) => $q->where('period', $period)])
            ->get();

        // Families with 2+ active students get the sibling discount.
        $family = [];
        foreach ($students as $s) if ($code = $s->studentProfile?->family_code) $family[$code] = ($family[$code] ?? 0) + 1;

        $created = [];
        foreach ($students as $s) {
            if ($s->invoices_count) continue;
            $items = [];
            $currency = $s->studentEnrollments->first()?->feePlan?->currency ?? Settings::get('academy.currency');
            foreach ($s->studentEnrollments as $e) {
                $plan = $e->feePlan;
                if ($plan->currency !== $currency) continue; // one invoice, one currency
                if ($plan->billing_type === 'MONTHLY') {
                    $items[] = ['description' => "{$e->course->name} — {$plan->name} ($period)", 'quantity' => 1, 'unit_cents' => $plan->amount_cents, 'amount_cents' => $plan->amount_cents, 'enrollment_id' => $e->id];
                } else {
                    $classes = ClassSession::where('enrollment_id', $e->id)->where('start_at', '>=', $start)->where('start_at', '<', $end)->where('status', '!=', 'CANCELLED')->count();
                    if ($classes > 0) $items[] = ['description' => "{$e->course->name} — $classes classes ($period)", 'quantity' => $classes, 'unit_cents' => $plan->amount_cents, 'amount_cents' => $classes * $plan->amount_cents, 'enrollment_id' => $e->id];
                }
            }
            if (!$items) continue;
            $subtotal = array_sum(array_column($items, 'amount_cents'));
            $pct = $s->studentProfile?->scholarship_percent ?? 0;
            $code = $s->studentProfile?->family_code;
            if ($code && ($family[$code] ?? 0) > 1) $pct += Settings::get('billing.siblingDiscountPercent');
            $pct = min($pct, 100);
            $discount = (int) round($subtotal * $pct / 100);
            $due = now('UTC')->addDays((int) Settings::get('billing.invoiceDueDays'));

            $inv = Invoice::create([
                'number' => self::nextInvoiceNumber(), 'student_id' => $s->id, 'period' => $period, 'status' => $draft ? 'DRAFT' : 'UNPAID',
                'currency' => $currency, 'subtotal_cents' => $subtotal, 'discount_cents' => $discount, 'total_cents' => $subtotal - $discount,
                'due_date' => $due, 'notes' => $pct ? "Includes {$pct}% discount (sibling / scholarship)." : null,
            ]);
            $inv->items()->createMany($items);
            $created[] = $inv->id;
            if (!$draft) self::applyAdvance($inv);
            if (!$draft) Notify::send($s->id, 'invoiceDue', ['number' => $inv->number, 'amount' => Fmt::money($inv->total_cents, $currency), 'due' => $due->format('D M j Y')], "/invoices/{$inv->id}");
        }
        return $created;
    }

    /** Recomputes the paid amount and status from successful payments. */
    public static function recalc(string $invoiceId): ?Invoice
    {
        $inv = Invoice::with('payments')->find($invoiceId);
        if (!$inv) return null;
        $paid = (int) $inv->payments->where('status', 'SUCCEEDED')->sum('amount_cents');
        $refunded = $inv->payments->contains('status', 'REFUNDED') && $paid === 0;
        $status = match (true) {
            $refunded => 'REFUNDED',
            $inv->status === 'DRAFT' => 'DRAFT',
            $paid >= $inv->total_cents => 'PAID', // includes $0 invoices (full scholarship)
            $paid > 0 => 'PARTIALLY_PAID',
            default => $inv->due_date->isPast() ? 'OVERDUE' : 'UNPAID',
        };
        $inv->update(['paid_cents' => $paid, 'status' => $status]);
        return $inv;
    }

    public static function recordPayment(string $invoiceId, int $amountCents, string $method, string $status, ?string $reference = null, ?string $receiptUploadId = null, ?string $recordedById = null): Payment
    {
        $inv = Invoice::findOrFail($invoiceId);
        $p = Payment::create([
            'invoice_id' => $inv->id, 'amount_cents' => $amountCents, 'currency' => $inv->currency, 'method' => $method, 'status' => $status,
            'reference' => $reference, 'receipt_upload_id' => $receiptUploadId, 'recorded_by_id' => $recordedById,
            'receipt_number' => self::nextReceiptNumber(), 'paid_at' => $status === 'SUCCEEDED' ? now('UTC') : null,
        ]);
        self::recalc($inv->id);
        if ($status === 'SUCCEEDED') self::paymentNotice($p);
        return $p;
    }

    /** Credit (unused advance fees) a student has, per currency. */
    public static function advanceBalance(string $studentId): array
    {
        return \App\Models\AdvancePayment::where('student_id', $studentId)->where('status', 'ACTIVE')->where('remaining_cents', '>', 0)
            ->groupBy('currency')->selectRaw('currency, sum(remaining_cents) c')->pluck('c', 'currency')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * Records an advance fee: cash received before invoices exist. It is held as credit and, if asked, used at once
     * for the student's unpaid invoices. Returns the advance.
     */
    public static function recordAdvance(string $studentId, int $amountCents, string $currency, string $method, ?string $reference, ?int $months, ?string $note, ?string $byId, bool $settleOpen = true): \App\Models\AdvancePayment
    {
        $a = \App\Models\AdvancePayment::create([
            'student_id' => $studentId, 'amount_cents' => $amountCents, 'remaining_cents' => $amountCents, 'currency' => $currency, 'method' => $method,
            'reference' => $reference, 'receipt_number' => self::nextReceiptNumber(), 'months' => $months, 'note' => $note, 'recorded_by_id' => $byId, 'paid_at' => now('UTC'),
        ]);
        if ($settleOpen) {
            foreach (Invoice::where('student_id', $studentId)->where('currency', $currency)->whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->orderBy('due_date')->get() as $inv) {
                self::applyAdvance($inv);
            }
        }
        Notify::send($studentId, 'paymentReceived', ['amount' => Fmt::money($amountCents, $currency), 'number' => 'advance ' . $a->receipt_number], '/invoices');
        return $a->fresh();
    }

    /** Pays as much of an issued invoice as possible from the student's advance credit (same currency, oldest first). */
    public static function applyAdvance(Invoice $inv): int
    {
        if (!in_array($inv->status, ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'], true)) return 0;
        $used = 0;
        return \Illuminate\Support\Facades\DB::transaction(function () use ($inv, &$used) {
            $credits = \App\Models\AdvancePayment::where('student_id', $inv->student_id)->where('currency', $inv->currency)->where('status', 'ACTIVE')
                ->where('remaining_cents', '>', 0)->orderBy('paid_at')->lockForUpdate()->get();
            $balance = $inv->total_cents - $inv->paid_cents;
            foreach ($credits as $a) {
                if ($balance <= 0) break;
                $take = min($balance, $a->remaining_cents);
                Payment::create(['invoice_id' => $inv->id, 'advance_id' => $a->id, 'amount_cents' => $take, 'currency' => $inv->currency, 'method' => 'ADVANCE',
                    'status' => 'SUCCEEDED', 'reference' => "From advance {$a->receipt_number}", 'receipt_number' => self::nextReceiptNumber(), 'paid_at' => now('UTC')]);
                $a->remaining_cents -= $take;
                if ($a->remaining_cents === 0) $a->status = 'USED';
                $a->save();
                $balance -= $take;
                $used += $take;
            }
            if ($used) self::recalc($inv->id);
            return $used;
        });
    }

    public static function paymentNotice(Payment $p): void
    {
        $p->loadMissing('invoice');
        Notify::send($p->invoice->student_id, 'paymentReceived', ['amount' => Fmt::money($p->amount_cents, $p->currency), 'number' => $p->invoice->number], "/invoices/{$p->invoice_id}");
    }

    public static function markOverdue(): int
    {
        return Invoice::where('status', 'UNPAID')->where('due_date', '<', now('UTC'))->update(['status' => 'OVERDUE']);
    }

    /** A teacher's pay for a month: fixed salary, or hours taught × hourly rate. */
    public static function teacherPay($profile, int $minutes): int
    {
        if (!$profile) return 0;
        return $profile->pay_type === 'MONTHLY' ? (int) $profile->monthly_salary_cents : (int) round($minutes / 60 * $profile->rate_cents_per_hour);
    }

    /** Payroll: salary, or completed hours × rate. Classes where the teacher was absent don't count. Paid months aren't changed. */
    public static function calculatePayouts(string $period): array
    {
        [$start, $end] = Fmt::monthRange($period);
        $out = [];
        foreach (User::where('role', 'TEACHER')->where('status', 'ACTIVE')->with('teacherProfile')->get() as $t) {
            $sessions = ClassSession::where('teacher_id', $t->id)->where('start_at', '>=', $start)->where('start_at', '<', $end)
                ->where('status', 'COMPLETED')->whereDoesntHave('attendance', fn ($q) => $q->where('status', 'TEACHER_ABSENT'))
                ->get(['duration_min']);
            $minutes = (int) $sessions->sum('duration_min');
            $existing = Payout::where('teacher_id', $t->id)->where('period', $period)->first();
            if ($existing?->status === 'PAID') { $out[] = $existing; continue; }
            $out[] = Payout::updateOrCreate(['teacher_id' => $t->id, 'period' => $period], [
                'classes_count' => $sessions->count(), 'minutes' => $minutes, 'amount_cents' => self::teacherPay($t->teacherProfile, $minutes),
                'currency' => $existing->currency ?? Settings::get('academy.payrollCurrency'),
            ]);
        }
        return $out;
    }
}
