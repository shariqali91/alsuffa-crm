@extends('layouts.app', ['title' => 'Dashboard'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header :title="$greeting" subtitle="Your classes and students at a glance." />
@if ($hasTrials)
  <a href="/my-trials" class="mb-4 flex items-center gap-3 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-900 hover:bg-violet-100">
    <x-badge tone="violet">Free trial</x-badge>
    <span class="flex-1">
      @if ($nextTrial) Next trial: <strong>{{ $nextTrial->student->name }}</strong>, {{ $F::dt($nextTrial->session->start_at, $u->timezone, 'D j M, g:i A') }}. First impressions matter. @endif
      @if ($trialsToAssess > 0) {{ $trialsToAssess }} trial{{ $trialsToAssess === 1 ? '' : 's' }} need{{ $trialsToAssess === 1 ? 's' : '' }} your assessment. @endif
    </span>
    <span class="font-medium">View trials →</span>
  </a>
@endif
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
  <x-stat label="Active students" :value="$students" />
  <x-stat label="Classes today" :value="$today" />
  <x-stat label="Attendance (30 days)" :value="($attRate ?? '—') . '%'" />
  <x-stat label="Reports to write" :value="$needsReportCount" :hint="$needsReportCount ? 'from the last 2 weeks' : 'all caught up'" />
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
  <div class="lg:col-span-2">@include('partials.upcoming', ['user' => $u, 'take' => 8])</div>
  <div class="card rounded-2xl">
    <x-card-header title="Lesson reports to write" subtitle="Classes from the last 2 weeks" />
    @if ($needsReport->isEmpty()) <x-empty>All caught up, mashaAllah.</x-empty> @else
      <ul class="divide-y divide-sand-100">
        @foreach ($needsReport as $s)
          <li><a href="/classes/{{ $s->id }}#report" class="block px-5 py-3 hover:bg-sand-50">
            <p class="text-sm font-medium">{{ $s->students->pluck('name')->join(', ') }}</p>
            <p class="text-xs text-ink-500">{{ $s->course->name }} · {{ $F::dt($s->start_at, $u->timezone, 'D j M, g:i A') }}</p>
          </a></li>
        @endforeach
      </ul>
    @endif
  </div>
</div>
@endsection
