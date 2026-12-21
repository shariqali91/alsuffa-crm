@extends('layouts.app', ['title' => 'Invoice ' . $inv->number])
@php($F = \App\Support\Fmt::class)
@php($m = fn ($c) => $F::money($c, $inv->currency))
@php($sp_ = $inv->student->studentProfile)
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div><h1 class="font-display text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">Invoice {{ $inv->number }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ $inv->student->name }} · {{ $inv->period ?? 'one-off' }} · due {{ $F::date($inv->due_date, $u->timezone) }} · <x-status :s="$inv->status" /></p></div>
  <a href="/pdf/invoice/{{ $inv->id }}" target="_blank" class="btn btn-primary"><x-icon name="download" /> Download PDF</a>
</div>
<div class="mb-4 space-y-3">
  @if (!empty($sp['paid']))<x-notice tone="success">Payment received, JazakAllah khair. It may take a moment to show here.</x-notice>@endif
  @if (($sp['jc'] ?? '') === 'failed')<x-notice tone="error">JazzCash payment failed or was cancelled.</x-notice>@endif
</div>
<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <div class="card rounded-2xl">
      <div class="flex flex-wrap justify-between gap-6 p-5 text-sm">
        <div><p class="text-xs tracking-wide text-ink-500 uppercase">Billed to</p><p class="mt-1 font-medium">{{ $inv->student->name }}</p><p class="text-ink-500">{{ $sp_?->parent?->name ?? $sp_?->guardian_name }}</p><p class="text-ink-500">{{ $sp_?->parent?->email ?? $inv->student->email }}</p></div>
        <div class="text-end"><p class="text-xs tracking-wide text-ink-500 uppercase">Issued</p><p class="mt-1">{{ $F::date($inv->issued_at, $u->timezone) }}</p></div>
      </div>
      <x-table>
        <thead><tr><th class="th">Description</th><th class="th text-end">Qty</th><th class="th text-end">Unit</th><th class="th text-end">Amount</th></tr></thead>
        <tbody>
          @foreach ($inv->items as $it)<tr><td class="td">{{ $it->description }}</td><td class="td text-end tabular-nums">{{ $it->quantity }}</td><td class="td text-end tabular-nums">{{ $m($it->unit_cents) }}</td><td class="td text-end tabular-nums">{{ $m($it->amount_cents) }}</td></tr>@endforeach
          <tr><td colspan="3" class="td text-end text-ink-500">Subtotal</td><td class="td text-end tabular-nums">{{ $m($inv->subtotal_cents) }}</td></tr>
          @if ($inv->discount_cents > 0)<tr><td colspan="3" class="td text-end text-ink-500">Discount</td><td class="td text-end tabular-nums">−{{ $m($inv->discount_cents) }}</td></tr>@endif
          <tr><td colspan="3" class="td text-end font-semibold">Total</td><td class="td text-end font-semibold tabular-nums">{{ $m($inv->total_cents) }}</td></tr>
          <tr><td colspan="3" class="td text-end text-ink-500">Paid</td><td class="td text-end tabular-nums">{{ $m($inv->paid_cents) }}</td></tr>
          <tr><td colspan="3" class="td text-end font-semibold text-brand-800">Balance due</td><td class="td text-end font-display text-lg font-semibold text-brand-800 tabular-nums">{{ $m(max(0, $balance)) }}</td></tr>
        </tbody>
      </x-table>
      @if ($inv->notes)<div class="border-t border-sand-100 p-5 text-sm text-ink-500">{{ $inv->notes }}</div>@endif
    </div>
    <div class="card rounded-2xl">
      <x-card-header title="Payments" />
      @if ($inv->payments->isEmpty())<x-empty>No payments yet.</x-empty>@else
        <x-table>
          <thead><tr><th class="th">Receipt</th><th class="th">Date</th><th class="th">Method</th><th class="th">Reference</th><th class="th">Amount</th><th class="th">Status</th><th class="th"><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            @foreach ($inv->payments as $p)
              <tr>
                <td class="td font-mono text-xs">@if ($p->status === 'SUCCEEDED')<a href="/pdf/receipt/{{ $p->id }}" target="_blank" class="text-brand-700 hover:underline">{{ $p->receipt_number }}</a>@else{{ $p->receipt_number }}@endif</td>
                <td class="td whitespace-nowrap">{{ $F::dt($p->paid_at ?? $p->created_at, $u->timezone, 'j M Y') }}</td>
                <td class="td">{{ $p->method === 'ADVANCE' ? 'Advance credit' : $F::label($p->method) }}</td>
                <td class="td text-xs">{{ $p->reference }}@if ($p->receipt_upload_id) · <a href="/files/{{ $p->receipt_upload_id }}" target="_blank" class="text-brand-700 hover:underline">proof</a>@endif</td>
                <td class="td tabular-nums">{{ $F::money($p->amount_cents, $p->currency) }}</td>
                <td class="td"><x-status :s="$p->status" /></td>
                <td class="td">
                  @if ($admin && $p->status === 'PENDING')
                    <div class="flex gap-1">
                      <x-form :action="'/payments/' . $p->id . '/verify'" :id="'ok-' . $p->id"><input type="hidden" name="decision" value="approve"><x-submit size="sm">Approve</x-submit></x-form>
                      <x-form :action="'/payments/' . $p->id . '/verify'" :id="'no-' . $p->id"><input type="hidden" name="decision" value="reject"><x-submit size="sm" variant="outline">Reject</x-submit></x-form>
                    </div>
                  @endif
                  @if ($admin && $p->status === 'SUCCEEDED')<x-form :action="'/payments/' . $p->id . '/refund'" :id="'refund-' . $p->id" confirm="Refund this payment?"><x-submit size="sm" variant="ghost">{{ $p->method === 'ADVANCE' ? 'Return to credit' : 'Refund' }}</x-submit></x-form>@endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </x-table>
      @endif
    </div>
  </div>
  <div class="space-y-6">
    @if ($payable && !$admin)
      <div class="card rounded-2xl">
        <x-card-header title="Pay this invoice" :subtitle="'Balance ' . $m($balance)" />
        <div class="space-y-4 p-5">
          @if ($jazzcash && $inv->currency === 'PKR')
            <form method="POST" action="/invoices/{{ $inv->id }}/jazzcash">@csrf<button class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#c4161c] px-4 py-2.5 text-sm font-medium text-white hover:opacity-90"><x-icon name="smartphone" /> Pay with JazzCash</button></form>
          @endif
          <div class="rounded-xl bg-sand-50 p-4 text-sm">
            <p class="flex items-center gap-2 font-medium"><x-icon name="landmark" class="h-4 w-4 text-brand-700" /> Bank transfer, JazzCash or Easypaisa</p>
            <dl class="mt-2 space-y-1 text-ink-700">
              @foreach ([['Bank', $b['bankName'], ''], ['Title', $b['accountTitle'], ''], ['IBAN', $b['iban'], 'font-mono'], ['JazzCash', $b['jazzcashNumber'], 'font-mono'], ['Easypaisa', $b['easypaisaNumber'], 'font-mono']] as [$k, $v, $c])
                <div><dt class="inline text-ink-500">{{ $k }}: </dt><dd class="inline {{ $c }}">{{ $v }}</dd></div>
              @endforeach
            </dl>
            <p class="mt-2 text-xs text-ink-500">Use {{ $inv->number }} as the reference, then upload your receipt below.</p>
          </div>
          <x-form :action="'/invoices/' . $inv->id . '/proof'" id="proof" files class="space-y-3">
            <input type="hidden" name="invoiceId" value="{{ $inv->id }}">
            <select name="method" class="field" aria-label="Method"><option value="BANK_TRANSFER">Bank transfer</option><option value="JAZZCASH">JazzCash</option><option value="EASYPAISA">Easypaisa</option></select>
            <input name="amount" type="number" step="0.01" min="0.01" class="field" value="{{ $balance / 100 }}" aria-label="Amount">
            <input name="reference" class="field" placeholder="Transaction ID" aria-label="Transaction ID" required>
            <input name="receipt" type="file" accept="image/*,.pdf" class="field" required aria-label="Receipt" data-max="4194304">
            <x-submit variant="secondary" class="w-full">Submit receipt</x-submit>
          </x-form>
        </div>
      </div>
    @endif
    @if ($admin)
      <div class="card rounded-2xl">
        <x-card-header title="Record a payment" subtitle="Bank transfer, cash, JazzCash or Easypaisa" />
        <x-form :action="'/invoices/' . $inv->id . '/payment'" id="record" files class="space-y-3 p-5">
          <input name="amount" type="number" step="0.01" min="0.01" class="field" value="{{ max(0, $balance) / 100 }}" aria-label="Amount" required>
          <select name="method" class="field" aria-label="Method">@foreach (\App\Http\Controllers\InvoiceController::METHODS as $mm)<option value="{{ $mm }}">{{ $F::label($mm) }}</option>@endforeach</select>
          <input name="reference" class="field" placeholder="Reference / transaction ID" aria-label="Reference or transaction ID">
          <x-field label="Receipt (optional)"><input name="receipt" type="file" accept="image/*,.pdf" class="field" data-max="4194304"></x-field>
          <x-submit class="w-full">Record payment</x-submit>
        </x-form>
      </div>
      <div class="card rounded-2xl">
        <x-card-header title="Edit invoice" />
        <x-form :action="'/invoices/' . $inv->id" id="edit" class="space-y-3 p-5">
          <x-field label="Status" hint="Paid / partly paid / overdue are set from payments and the due date.">
            <select name="status" class="field"><option value="">Automatic ({{ $F::label($inv->status) }})</option>
              @foreach (['DRAFT' => 'Draft', 'UNPAID' => 'Issue (unpaid)', 'REFUNDED' => 'Refunded'] as $v => $l)<option value="{{ $v }}" @selected($inv->status === $v)>{{ $l }}</option>@endforeach</select>
          </x-field>
          <x-field label="Due date"><input name="dueDate" type="date" class="field" value="{{ $inv->due_date->format('Y-m-d') }}"></x-field>
          <x-field :label="'Discount (' . $inv->currency . ')'"><input name="discount" type="number" step="0.01" min="0" class="field" value="{{ $inv->discount_cents / 100 }}"></x-field>
          <x-field label="Notes"><textarea name="notes" rows="2" class="field">{{ $inv->notes }}</textarea></x-field>
          <x-submit variant="secondary" class="w-full">Save changes</x-submit>
        </x-form>
      </div>
    @endif
  </div>
</div>
@endsection
