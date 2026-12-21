@extends('layouts.app', ['title' => 'Payments'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Payments" :subtitle="$pending ? $pending . ' payment' . ($pending > 1 ? 's' : '') . ' waiting for verification' : 'All payments are verified.'">
  <x-slot:actions><a class="btn btn-outline" href="/export/payments?{{ http_build_query($sp) }}"><x-icon name="download" /> CSV</a></x-slot:actions>
</x-page-header>
@php($O = fn ($n, $d = null) => \App\Support\Ui::old('record', $n, $d))
<div class="card rounded-2xl mb-4" x-data="{ type: '{{ $O('type', request('type') === 'advance' ? 'ADVANCE' : 'REGULAR') }}', student: '{{ $O('studentId', request('student', '')) }}', months: '{{ $O('months', '') }}', students: @js($students),
    get s() { return this.students.find(x => x.id === this.student) },
    fee(c, cur) { return (c / 100).toLocaleString('en', { maximumFractionDigits: 2 }) + ' ' + cur } }">
  <x-card-header title="Record a payment" subtitle="Regular: pays an invoice. Advance: paid ahead and held as credit, which settles the student's invoices automatically." />
  <x-form action="/payments" id="record" class="space-y-4 p-5">
    <fieldset class="grid w-full grid-cols-2 gap-1 rounded-lg border border-sand-300 bg-white p-1 sm:w-96">
      <legend class="sr-only">Payment type</legend>
      @foreach (['REGULAR' => 'Regular', 'ADVANCE' => 'Advance'] as $v => $l)
        <label class="cursor-pointer rounded-md px-3 py-1.5 text-center text-sm text-ink-700 has-[:checked]:bg-brand-700 has-[:checked]:font-medium has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
          <input type="radio" name="type" value="{{ $v }}" x-model="type" class="sr-only"> {{ $l }}</label>
      @endforeach
    </fieldset>
    <div class="grid gap-3 sm:grid-cols-4">
      <x-field label="Invoice" class="sm:col-span-2" x-show="type === 'REGULAR'">
        <select name="invoiceId" class="field" :disabled="type !== 'REGULAR'">
          <option value="">Choose an unpaid invoice…</option>
          @foreach ($openInvoices as $i)<option value="{{ $i->id }}" @selected($O('invoiceId') === $i->id)>{{ $i->number }} · {{ $i->student->name }} · {{ \App\Support\Fmt::money($i->balance(), $i->currency) }} due</option>@endforeach
        </select>
      </x-field>
      <x-field label="Student" class="sm:col-span-2" x-show="type === 'ADVANCE'" x-cloak>
        <select name="studentId" class="field" x-model="student" :disabled="type !== 'ADVANCE'">
          <option value="">Choose a student…</option>
          @foreach ($students as $st)<option value="{{ $st['id'] }}" @selected($O('studentId', request('student')) === $st['id'])>{{ $st['name'] }} ({{ $st['currency'] }})</option>@endforeach
        </select>
      </x-field>
      <x-field label="Months covered (optional)" x-show="type === 'ADVANCE'" x-cloak>
        <input name="months" type="number" min="1" max="24" class="field" x-model="months" :disabled="type !== 'ADVANCE'"
          @input="if (s && s.monthly && months) $refs.amount.value = (s.monthly * months / 100).toFixed(2)">
      </x-field>
      <x-field label="Amount">
        <input x-ref="amount" name="amount" type="number" step="0.01" min="0.01" class="field" value="{{ $O('amount') }}" required>
      </x-field>
      <x-field label="Paid by">
        <select name="method" class="field">@foreach (\App\Http\Controllers\InvoiceController::METHODS as $mm)<option value="{{ $mm }}" @selected($O('method', 'BANK_TRANSFER') === $mm)>{{ \App\Support\Fmt::label($mm) }}</option>@endforeach</select>
      </x-field>
      <x-field label="Reference (optional)"><input name="reference" class="field" value="{{ $O('reference') }}" placeholder="Transaction ID"></x-field>
      <x-field label="Note (optional)" class="sm:col-span-2" x-show="type === 'ADVANCE'" x-cloak><input name="note" class="field" :disabled="type !== 'ADVANCE'" value="{{ $O('note') }}" placeholder="e.g. Ramadan, 3 months"></x-field>
    </div>
    <p class="text-sm text-ink-500" x-show="type === 'ADVANCE' && s" x-cloak>
      <span x-text="s ? 'Charged in ' + s.currency + (s.monthly ? ' · monthly fee ' + fee(s.monthly, s.currency) : ' · no monthly fee plan yet') : ''"></span>
    </p>
    <label class="flex items-center gap-2 text-sm" x-show="type === 'ADVANCE'" x-cloak><input type="checkbox" name="settleOpen" value="1" checked class="accent-brand-700" :disabled="type !== 'ADVANCE'"> Use it for this student's unpaid invoices first</label>
    <x-submit><span x-text="type === 'ADVANCE' ? 'Record advance' : 'Record payment'">Record payment</span></x-submit>
  </x-form>
</div>

<x-filters :values="$sp" :defs="[
  ['type' => 'text', 'name' => 'q', 'label' => 'Receipt, reference, invoice, student'],
  ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array_map(fn ($s) => [$s, $F::label($s)], ['PENDING', 'SUCCEEDED', 'FAILED', 'REFUNDED'])],
  ['type' => 'select', 'name' => 'method', 'label' => 'Method', 'options' => array_map(fn ($s) => [$s, $F::label($s)], ['JAZZCASH', 'EASYPAISA', 'BANK_TRANSFER', 'CASH'])],
  ['type' => 'date', 'name' => 'from', 'label' => 'From'], ['type' => 'date', 'name' => 'to', 'label' => 'To'],
]" />
<div class="card rounded-2xl">
  @if ($payments->isEmpty())<x-empty />@else
    <x-table>
      <thead><tr><th class="th">Receipt</th><th class="th">Date</th><th class="th">Student</th><th class="th">Invoice</th><th class="th">Method</th><th class="th">Reference</th><th class="th">Amount</th><th class="th">Status</th><th class="th"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        @foreach ($payments as $p)
          <tr>
            <td class="td font-mono text-xs">@if ($p->status === 'SUCCEEDED')<a class="text-brand-700 hover:underline" href="/pdf/receipt/{{ $p->id }}" target="_blank">{{ $p->receipt_number }}</a>@else{{ $p->receipt_number }}@endif</td>
            <td class="td whitespace-nowrap">{{ $F::dt($p->paid_at ?? $p->created_at, $u->timezone, 'j M Y') }}</td>
            <td class="td">{{ $p->invoice->student->name }}</td>
            <td class="td"><a class="font-mono text-xs hover:text-brand-700" href="/invoices/{{ $p->invoice_id }}">{{ $p->invoice->number }}</a></td>
            <td class="td">{{ $F::label($p->method) }}</td>
            <td class="td text-xs">{{ $p->reference }}@if ($p->receipt_upload_id) · <a href="/files/{{ $p->receipt_upload_id }}" target="_blank" class="text-brand-700 hover:underline">proof</a>@endif</td>
            <td class="td tabular-nums">{{ $F::money($p->amount_cents, $p->currency) }}</td>
            <td class="td"><x-status :s="$p->status" /></td>
            <td class="td">@if ($p->status === 'PENDING')
              <div class="flex gap-1">
                <x-form :action="'/payments/' . $p->id . '/verify'" :id="'ok-' . $p->id"><input type="hidden" name="decision" value="approve"><x-submit size="sm">Approve</x-submit></x-form>
                <x-form :action="'/payments/' . $p->id . '/verify'" :id="'no-' . $p->id"><input type="hidden" name="decision" value="reject"><x-submit size="sm" variant="outline">Reject</x-submit></x-form>
              </div>@endif</td>
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
  <x-pager :page="$page" :pages="$pages" :params="$sp" />
</div>

<div class="card rounded-2xl mt-6">
  <x-card-header title="Advance fees" :subtitle="'Credit held now: ' . ($heldByCur->isEmpty() ? 'none' : $heldByCur->map(fn ($c, $cur) => $F::money($c, $cur))->join(' · ')) . '. Used automatically on the student\'s next invoices.'" />
  @if ($advances->isEmpty())<x-empty>No advance fees yet.</x-empty>@else
    <x-table>
      <thead><tr><th class="th">Receipt</th><th class="th">Date</th><th class="th">Student</th><th class="th">Paid</th><th class="th">Months</th><th class="th">Credit left</th><th class="th">Status</th><th class="th"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        @foreach ($advances as $a)
          <tr>
            <td class="td font-mono text-xs"><a class="text-brand-700 hover:underline" href="/pdf/advance/{{ $a->id }}" target="_blank">{{ $a->receipt_number }}</a></td>
            <td class="td whitespace-nowrap">{{ $F::dt($a->paid_at, $u->timezone, 'j M Y') }}</td>
            <td class="td"><a class="hover:text-brand-700" href="/students/{{ $a->student_id }}">{{ $a->student->name }}</a></td>
            <td class="td tabular-nums">{{ $F::money($a->amount_cents, $a->currency) }}<span class="block text-xs text-ink-500">{{ $F::label($a->method) }}{{ $a->reference ? ' · ' . $a->reference : '' }}</span></td>
            <td class="td">{{ $a->months ?? '—' }}</td>
            <td class="td font-medium tabular-nums">{{ $F::money($a->remaining_cents, $a->currency) }}</td>
            <td class="td"><x-badge :tone="$a->status === 'ACTIVE' ? 'green' : ($a->status === 'REFUNDED' ? 'violet' : 'gray')">{{ $a->status === 'USED' ? 'Used up' : $F::label($a->status) }}</x-badge></td>
            <td class="td">@if ($a->status === 'ACTIVE' && $a->remaining_cents > 0)
              <x-form :action="'/advances/' . $a->id . '/refund'" :id="'adv-refund-' . $a->id" :confirm="'Refund the unused ' . $F::money($a->remaining_cents, $a->currency) . ' to ' . $a->student->name . '?'"><x-submit size="sm" variant="ghost">Refund unused</x-submit></x-form>
            @endif</td>
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
</div>
@endsection
