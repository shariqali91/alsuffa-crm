@extends('layouts.app', ['title' => 'Dashboard'])
@php($F = \App\Support\Fmt::class)
@php($cur = \App\Support\Settings::get('academy.currency'))
@section('content')
<x-page-header :title="$greeting" subtitle="Here's how the academy is doing today.">
  <x-slot:actions><a class="btn btn-outline" href="/board"><x-icon name="kanban" /> Class board</a><a class="btn btn-outline" href="/people/new"><x-icon name="user-plus" /> Add account</a><x-link-button href="/classes/new">Schedule class</x-link-button></x-slot:actions>
</x-page-header>
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
  <x-stat label="Active students" :value="$k['students']" icon="users" />
  <x-stat label="Active teachers" :value="$k['teachers']" icon="graduation-cap" />
  <x-stat label="Classes today" :value="$k['today']" icon="calendar-days" />
  <x-stat label="Attendance (30 days)" :value="$k['attendanceRate'] !== null ? $k['attendanceRate'] . '%' : '—'" icon="clipboard-check" />
  <x-stat label="Revenue this month" :value="e($F::money($k['revenueCents'], $cur))" icon="wallet" />
  <x-stat label="Outstanding fees" :value="e($F::money($k['outstandingCents'], $cur))" icon="circle-alert" hint='<a href="/invoices?status=OVERDUE" class="text-brand-700 hover:underline">View overdue</a>' />
  <x-stat label="Free trials (30 days)" :value="$k['trials']" icon="user-plus" :hint="'<a href=&quot;/trials&quot; class=&quot;text-brand-700 hover:underline&quot;>' . ($k['trialConversion'] !== null ? $k['trialConversion'] . '% became students' : 'Open free trials') . '</a>'" />
  <x-stat label="Churn (enrolments ended)" :value="$k['churnPct'] . '%'" icon="trending-down" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
  <div class="card rounded-2xl"><x-card-header title="Revenue" :subtitle="'Billed vs collected, ' . $cur" />
    <div class="p-5"><x-chart type="bar" :labels="array_column($revenue, 'month')" :series="[['label' => 'Billed', 'data' => array_column($revenue, 'billed'), 'color' => '#c6cbdc'], ['label' => 'Collected', 'data' => array_column($revenue, 'collected'), 'color' => '#2c3450']]" label="Revenue: billed vs collected" /></div>
  </div>
  <div class="card rounded-2xl"><x-card-header title="Attendance rate" subtitle="Present or late, by week" />
    <div class="p-5"><x-chart type="line" :labels="array_column($att, 'week')" :series="[['label' => 'Attendance %', 'data' => array_column($att, 'rate')]]" :max="100" label="Weekly attendance rate" /></div>
  </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
  <div class="lg:col-span-2">@include('partials.upcoming', ['user' => $u, 'take' => 8])</div>
  <div class="space-y-6">
    <div class="card rounded-2xl">
      <x-card-header title="Waiting for approval"><a href="/applications" class="text-sm text-brand-700 hover:underline">Review</a></x-card-header>
      @if ($pending->isEmpty()) <x-empty>No pending applications.</x-empty> @else
        <ul class="divide-y divide-sand-100">
          @foreach ($pending as $p)
            <li class="flex items-center gap-3 px-5 py-3"><x-avatar :name="$p->name" />
              <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ $p->name }}</p><p class="text-xs text-ink-500">{{ $p->role === 'TEACHER' ? 'Teacher' : 'Student' }} · {{ $F::date($p->created_at, $u->timezone) }}</p></div>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
    <div class="card rounded-2xl">
      <x-card-header title="Flagged classes"><a href="/audits?flagged=1" class="text-sm text-brand-700 hover:underline">Audits</a></x-card-header>
      @if ($flagged->isEmpty()) <x-empty>No flagged classes.</x-empty> @else
        <ul class="divide-y divide-sand-100">
          @foreach ($flagged as $a)
            <li class="px-5 py-3"><a href="/audits/{{ $a->session_id }}" class="flex items-start gap-2 text-sm hover:text-brand-700">
              <x-icon name="flag" class="mt-0.5 h-4 w-4 shrink-0 text-red-500" />
              <span><span class="font-medium">{{ $a->session->teacher->name }}</span> · {{ $a->session->course->name }}<br><span class="text-xs text-ink-500">{{ $a->flag_reason }}</span></span>
            </a></li>
          @endforeach
        </ul>
      @endif
    </div>
    <div class="card rounded-2xl">
      <x-card-header title="Active enrolments by course" />
      <ul class="space-y-2 p-5 text-sm">
        @foreach ($byCourse as $cid => $n)<li class="flex justify-between"><span>{{ $courseNames[$cid] ?? '' }}</span><span class="font-semibold tabular-nums">{{ $n }}</span></li>@endforeach
      </ul>
    </div>
  </div>
</div>
@endsection
