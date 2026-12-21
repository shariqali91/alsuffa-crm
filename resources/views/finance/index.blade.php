@extends('layouts.app', ['title' => 'Finance'])
@php($F = \App\Support\Fmt::class)
@php($m = fn ($c) => $F::money($c, $r['currency']))
@php($T = $r['totals'])
@php($tone = fn ($n) => $n === null ? '' : ($n < 0 ? 'text-red-700' : ($n < 20 ? 'text-amber-700' : 'text-emerald-700')))
@php($pt = collect($r['perTeacher']))
@section('content')
<x-page-header title="Finance" :subtitle="'Super admin only · ' . $monthName . ' · all amounts in ' . $r['currency'] . ($r['payrollCurrency'] !== $r['currency'] ? ' (teacher pay converted from ' . $r['payrollCurrency'] . ')' : '')">
  <x-slot:actions>
    <form class="flex items-center gap-2" method="GET">
      <input type="month" name="period" value="{{ $period }}" class="field w-auto" aria-label="Month">
      <button class="btn btn-primary">Show</button>
      <a href="/export/finance?period={{ $period }}" class="btn btn-outline">Export CSV</a>
    </form>
  </x-slot:actions>
</x-page-header>
<div class="mb-6 space-y-3">
  @if ($r['payrollEstimated'])<x-notice>Teacher pay for {{ $monthName }} is <strong>estimated</strong> for some teachers (payroll not calculated yet). Run it in <a href="/payroll" class="underline">Payroll</a> to lock the figures.</x-notice>@endif
  @if ($r['missingRates'])<x-notice tone="warn">No exchange rate for {{ implode(', ', $r['missingRates']) }}: those amounts count as zero. Add them in <a href="/settings" class="underline">Settings → Billing</a>.</x-notice>@endif
</div>
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
  <x-stat label="Collected (cash in)" :value="e($m($T['netCollected']))" icon="wallet" :hint="($T['advanceReceived'] ? 'incl. ' . e($m($T['advanceReceived'])) . ' advance fees' : 'payments received this month') . ($T['refunded'] ? ' · after ' . e($m($T['refunded'])) . ' refunds' : '')" />
  <x-stat label="Billed" :value="e($m($T['billed']))" icon="receipt" :hint="$T['billedStudents'] . ' students · ' . e($m($T['discounts'])) . ' discounts'" />
  <x-stat label="Teacher cost" :value="e($m($T['teacherCost']))" icon="banknote" :hint="e($m($T['payrollPaid'])) . ' paid · ' . e($m($T['payrollPending'])) . ' to pay'" />
  <x-stat label="Margin" :value="'<span class=&quot;' . $tone($T['marginPct']) . '&quot;>' . e($m($T['margin'])) . '</span>'" icon="trending-up" :hint="$T['marginPct'] !== null ? $T['marginPct'] . '% of cash collected' : 'no payments yet'" />
  <x-stat label="Collection rate" :value="$T['collectionRate'] !== null ? $T['collectionRate'] . '%' : '—'" icon="percent" hint="of this month's invoices paid" />
  <x-stat label="Outstanding (all months)" :value="e($m($T['outstanding']))" icon="circle-alert" :hint="'<a href=&quot;/invoices?status=OVERDUE&quot; class=&quot;text-brand-700 hover:underline&quot;>' . e($m($r['ageing']['d1_30'] + $r['ageing']['d31_60'] + $r['ageing']['d61_90'] + $r['ageing']['d90'])) . ' overdue</a>'" />
  <x-stat label="Average fee per student" :value="e($m($T['arpu']))" icon="badge-dollar-sign" hint="billed ÷ students invoiced" />
  <x-stat label="Teachers" :value="$pt->where('status', 'ACTIVE')->count()" icon="users" :hint="$pt->sum('classes') . ' classes · ' . round($pt->sum('hours')) . ' hours'" />
</div>
<div class="card rounded-2xl mt-6">
  <x-card-header title="Last 12 months" :subtitle="'Billed, collected and teacher cost, ' . $r['currency']" />
  <div class="p-5"><x-chart type="bar" :height="280" :labels="array_column($trend, 'month')" label="Billed, collected and teacher cost by month" :series="[
    ['label' => 'Billed', 'data' => array_column($trend, 'billed'), 'color' => '#c6cbdc'],
    ['label' => 'Collected', 'data' => array_column($trend, 'collected'), 'color' => '#252c41'],
    ['label' => 'Teacher cost', 'data' => array_column($trend, 'cost'), 'color' => '#cfa83f'],
  ]" /></div>
</div>
<div class="card rounded-2xl mt-6">
  <x-card-header title="Teachers: revenue, cost and margin" subtitle="Revenue = fees from each teacher's students (after discounts). Collected = the part of those fees already paid. Margin = collected − teacher cost." />
  @if ($pt->isEmpty())<x-empty />@else
    <x-table>
      <thead><tr><th class="th">Teacher</th><th class="th">Pay basis</th><th class="th">Students</th><th class="th">Classes</th><th class="th">Hours</th><th class="th text-end">Revenue</th><th class="th text-end">Collected</th><th class="th text-end">Teacher cost</th><th class="th text-end">Margin</th><th class="th text-end">Cost / hour</th></tr></thead>
      <tbody>
        @foreach ($pt as $t)
          <tr class="hover:bg-sand-50">
            <td class="td"><a href="/teachers/{{ $t['id'] }}" class="font-medium hover:text-brand-700">{{ $t['name'] }}</a>@if ($t['teacherAbsent'] > 0)<span class="block text-xs text-red-700">absent from {{ $t['teacherAbsent'] }} class{{ $t['teacherAbsent'] > 1 ? 'es' : '' }} (unpaid)</span>@endif</td>
            <td class="td text-sm">{{ $t['payType'] === 'MONTHLY' ? 'Monthly · ' . $F::money($t['payRate'], $r['payrollCurrency']) : 'Hourly · ' . $F::money($t['payRate'], $r['payrollCurrency']) . '/h' }}
              <span class="block text-xs text-ink-500">{{ $t['payoutStatus'] === 'ESTIMATE' ? 'estimate' : $F::label($t['payoutStatus']) }} · {{ $F::money($t['costNative'], $r['payrollCurrency']) }}</span></td>
            <td class="td tabular-nums">{{ $t['students'] }}</td><td class="td tabular-nums">{{ $t['classes'] }}</td><td class="td tabular-nums">{{ $t['hours'] }}</td>
            <td class="td text-end tabular-nums">{{ $m($t['billed']) }}</td><td class="td text-end tabular-nums">{{ $m($t['collected']) }}</td><td class="td text-end tabular-nums">{{ $m($t['cost']) }}</td>
            <td class="td text-end font-semibold tabular-nums {{ $tone($t['marginPct']) }}">{{ $m($t['margin']) }}<span class="block text-xs font-normal">{{ $t['marginPct'] !== null ? $t['marginPct'] . '%' : '—' }}</span></td>
            <td class="td text-end tabular-nums">{{ $t['costPerHour'] !== null ? $m($t['costPerHour']) : '—' }}</td>
          </tr>
        @endforeach
        <tr class="bg-sand-50 font-semibold"><td class="td">Total</td><td class="td"></td><td class="td"></td><td class="td tabular-nums">{{ $pt->sum('classes') }}</td><td class="td tabular-nums">{{ number_format($pt->sum('hours'), 1) }}</td>
          <td class="td text-end tabular-nums">{{ $m($pt->sum('billed')) }}</td><td class="td text-end tabular-nums">{{ $m($pt->sum('collected')) }}</td><td class="td text-end tabular-nums">{{ $m($T['teacherCost']) }}</td><td class="td text-end tabular-nums">{{ $m($pt->sum('margin')) }}</td><td class="td"></td></tr>
      </tbody>
    </x-table>
  @endif
  @if ($r['unattributed'] > 0)<p class="px-5 py-3 text-xs text-ink-500">{{ $m($r['unattributed']) }} of this month's billing is from one-off invoices not linked to a teacher (books, assessments…).</p>@endif
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
  <div class="card rounded-2xl"><x-card-header title="Money owed (ageing)" subtitle="Unpaid balances by how late they are" />
    <ul class="divide-y divide-sand-100 text-sm">
      @foreach ([['Not yet due', 'current', 'gray'], ['1–30 days late', 'd1_30', 'amber'], ['31–60 days late', 'd31_60', 'amber'], ['61–90 days late', 'd61_90', 'red'], ['Over 90 days late', 'd90', 'red']] as [$label, $k, $t])
        <li class="flex items-center justify-between px-5 py-2.5"><span>{{ $label }}</span><x-badge :tone="$r['ageing'][$k] ? $t : 'gray'">{{ $m($r['ageing'][$k]) }}</x-badge></li>
      @endforeach
      <li class="flex items-center justify-between px-5 py-2.5 font-semibold"><span>Total</span><span>{{ $m($T['outstanding']) }}</span></li>
      <li class="flex items-center justify-between px-5 py-2.5 text-ink-700"><span>Advance fees held <span class="block text-xs text-ink-500">paid ahead; used on the next invoices</span></span><span class="tabular-nums">{{ $m($T['advanceHeld']) }}</span></li>
    </ul>
  </div>
  <div class="card rounded-2xl"><x-card-header title="Revenue by course" :subtitle="'Billed in ' . $monthName" />
    @if (!$r['byCourse'])<x-empty />@else
      <ul class="divide-y divide-sand-100 text-sm">@foreach ($r['byCourse'] as $c)<li class="flex items-center justify-between gap-3 px-5 py-2.5"><span class="min-w-0"><span class="block truncate">{{ $c['name'] }}</span><span class="text-xs text-ink-500">{{ $c['students'] }} student{{ $c['students'] === 1 ? '' : 's' }}</span></span><span class="tabular-nums">{{ $m($c['billed']) }}</span></li>@endforeach</ul>
    @endif
  </div>
  <div class="card rounded-2xl"><x-card-header title="How families paid" :subtitle="'Payments received in ' . $monthName" />
    @if (!$r['byMethod'])<x-empty>No payments this month.</x-empty>@else
      <ul class="divide-y divide-sand-100 text-sm">@foreach ($r['byMethod'] as $x)<li class="flex items-center justify-between px-5 py-2.5"><span>{{ $F::label($x['method']) }}</span><span class="tabular-nums">{{ $m($x['amount']) }}</span></li>@endforeach</ul>
    @endif
  </div>
</div>
<p class="mt-6 text-xs text-ink-500">Exchange rates used for reporting are set in Settings → Billing. Collected is cash received in the month (it can include payments for earlier invoices); revenue per teacher is based on this month's invoices.</p>
@endsection
