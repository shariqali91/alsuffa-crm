@extends('layouts.app', ['title' => 'Invoices'])
@php($F = \App\Support\Fmt::class)
@php($admin = $u->isAdmin())
@section('content')
<x-page-header title="Invoices" :subtitle="'Billed ' . $F::money($billed, $rep) . ' · collected ' . $F::money($paid, $rep) . ' · outstanding ' . $F::money($billed - $paid, $rep) . ($currencies > 1 ? ' (≈ in ' . $rep . ', from ' . $currencies . ' currencies)' : '')">
  <x-slot:actions>@if ($admin)<a class="btn btn-outline" href="/export/invoices?{{ http_build_query($sp) }}"><x-icon name="download" /> CSV</a><x-link-button href="/invoices/new" variant="outline">New invoice</x-link-button>@endif</x-slot:actions>
</x-page-header>
@if (!empty($credit))
  <x-notice tone="success" class="mb-4">You have {{ collect($credit)->map(fn ($c, $cur) => $F::money($c, $cur))->join(' and ') }} paid in advance. It is used automatically to pay your next invoices.</x-notice>
@endif
@if ($admin)
  <div class="card rounded-2xl mb-4">
    <x-card-header title="Monthly invoices" subtitle="Creates one invoice per student from their fee plans, with sibling and scholarship discounts. Runs automatically on the 1st of each month." />
    <x-form action="/invoices/generate" id="generate" class="flex flex-wrap items-center gap-3 p-5">
      <input type="month" name="period" value="{{ $F::monthKey() }}" class="field w-auto" required aria-label="Month to invoice">
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="draft" value="1" class="accent-brand-700"> Create as drafts (don't email yet)</label>
      <x-submit>Generate invoices</x-submit>
    </x-form>
  </div>
@endif
<x-filters :values="$sp" :defs="[
  ['type' => 'text', 'name' => 'q', 'label' => 'Invoice # or student'],
  ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array_map(fn ($s) => [$s, $F::label($s)], \App\Http\Controllers\InvoiceController::STATUSES)],
  ['type' => 'select', 'name' => 'period', 'label' => 'Month', 'options' => $periods->map(fn ($p) => [$p, $p])->all()],
]" />
<div class="card rounded-2xl">
  <x-form action="/invoices/reminders" id="reminders" :message="false">
    @if ($invoices->isEmpty())<x-empty>No invoices.</x-empty>@else
      <x-table>
        <thead><tr>@if ($admin)<th class="th w-8"><span class="sr-only">Select</span></th>@endif<th class="th">Invoice</th><th class="th">Student</th><th class="th">Month</th><th class="th">Total</th><th class="th">Paid</th><th class="th">Due</th><th class="th">Status</th><th class="th"><span class="sr-only">PDF</span></th></tr></thead>
        <tbody>
          @foreach ($invoices as $i)
            <tr class="hover:bg-sand-50">
              @if ($admin)<td class="td"><input type="checkbox" name="ids[]" value="{{ $i->id }}" class="accent-brand-700" aria-label="Select invoice"></td>@endif
              <td class="td"><a href="/invoices/{{ $i->id }}" class="font-mono text-sm font-medium hover:text-brand-700">{{ $i->number }}</a></td>
              <td class="td">{{ $i->student->name }}</td><td class="td">{{ $i->period ?? '—' }}</td>
              <td class="td tabular-nums">{{ $F::money($i->total_cents, $i->currency) }}</td><td class="td tabular-nums">{{ $F::money($i->paid_cents, $i->currency) }}</td>
              <td class="td whitespace-nowrap">{{ $F::date($i->due_date, $u->timezone) }}</td><td class="td"><x-status :s="$i->status" /></td>
              <td class="td"><a href="/pdf/invoice/{{ $i->id }}" target="_blank" class="text-sm text-brand-700 hover:underline">PDF</a></td>
            </tr>
          @endforeach
        </tbody>
      </x-table>
    @endif
    <x-pager :page="$page" :pages="$pages" :params="$sp" />
    @if ($admin && $invoices->isNotEmpty())
      <div class="flex flex-wrap items-center gap-3 border-t border-sand-100 px-5 py-3">
        <x-submit size="sm" variant="secondary">Send payment reminders to selected</x-submit>
        <span class="text-xs text-ink-500">Email to student and guardian, plus WhatsApp if configured.</span>
        @if (session('form') === 'reminders' && session('error'))<span class="text-sm text-red-700" role="alert">{{ session('error') }}</span>@endif
      </div>
    @endif
  </x-form>
</div>
@endsection
