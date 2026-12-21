@extends('layouts.app', ['title' => $u->isAdmin() ? 'Teacher payroll' : 'My payouts'])
@php($F = \App\Support\Fmt::class)
@php($admin = $u->isAdmin())
@section('content')
<x-page-header :title="$admin ? 'Teacher payroll' : 'My payouts'" subtitle="Monthly-salary teachers get their fixed salary; hourly teachers get completed class hours × their rate. Classes where the teacher was absent are not paid." />
@if ($admin)
  <div class="card rounded-2xl mb-4">
    <x-card-header title="Calculate payouts" subtitle="Recalculates pending payouts for the month. Paid payouts are never changed." />
    <x-form action="/payroll/run" id="payroll" class="flex flex-wrap items-center gap-3 p-5">
      <input type="month" name="period" value="{{ $lastMonth }}" class="field w-auto" required aria-label="Payroll month">
      <x-submit>Calculate</x-submit>
      <a href="/export/payroll" class="ms-auto text-sm text-brand-700 hover:underline">Export CSV</a>
    </x-form>
  </div>
@endif
<div class="card rounded-2xl">
  @if ($payouts->isEmpty())<x-empty>No payouts yet.</x-empty>@else
    <x-table>
      <thead><tr><th class="th">Month</th>@if ($admin)<th class="th">Teacher</th>@endif<th class="th">Classes</th><th class="th">Hours</th><th class="th">Amount</th><th class="th">Status</th><th class="th">Paid</th>@if ($admin)<th class="th"><span class="sr-only">Actions</span></th>@endif</tr></thead>
      <tbody>
        @foreach ($payouts as $p)
          <tr>
            <td class="td">{{ $p->period }}</td>@if ($admin)<td class="td">{{ $p->teacher->name }}</td>@endif
            <td class="td tabular-nums">{{ $p->classes_count }}</td><td class="td tabular-nums">{{ number_format($p->minutes / 60, 1) }}</td>
            <td class="td font-medium tabular-nums">{{ $F::money($p->amount_cents, $p->currency) }}</td><td class="td"><x-status :s="$p->status" /></td>
            <td class="td text-sm text-ink-500">{{ $p->paid_at ? $F::date($p->paid_at, $u->timezone) . ' ' . $p->reference : '—' }}</td>
            @if ($admin)<td class="td">@if ($p->status === 'PENDING')
              <x-form :action="'/payroll/' . $p->id . '/paid'" :id="'pay-' . $p->id" class="flex gap-1" :confirm="'Mark ' . $F::money($p->amount_cents, $p->currency) . ' to ' . $p->teacher->name . ' as paid?'">
                <input name="reference" class="field w-32 py-1 text-xs" placeholder="Reference" aria-label="Payment reference"><x-submit size="sm">Mark paid</x-submit>
              </x-form>@endif</td>@endif
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
</div>
@endsection
