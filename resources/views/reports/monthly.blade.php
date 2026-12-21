@extends('layouts.app', ['title' => 'Monthly reports'])
@php($F = \App\Support\Fmt::class)
@php($G = \App\Support\Geo::class)
@php($label = $F::monthLabel($period))
@section('content')
<x-page-header title="Monthly reports" subtitle="Families can open a student's monthly report only after you approve it." />

{{-- Month and status --}}
<div class="mb-5 flex flex-wrap items-center gap-3">
  <form method="GET" class="flex items-center gap-2">
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <select name="period" class="field w-auto" aria-label="Month" onchange="this.form.submit()">
      @foreach ($months as $m)<option value="{{ $m }}" @selected($m === $period)>{{ $F::monthLabel($m) }}</option>@endforeach
    </select>
  </form>
  <nav class="flex flex-wrap gap-1.5" aria-label="Filter by status">
    @foreach (['' => ['All', $counts['all']], 'waiting' => ['Waiting for approval', $counts['waiting']], 'approved' => ['Approved', $counts['approved']]] as $k => [$l, $n])
      <a href="/reports/monthly?period={{ $period }}{{ $k ? "&status=$k" : '' }}" @if ($status === $k) aria-current="page" @endif
        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm {{ $status === $k ? 'border-brand-700 bg-brand-700 text-white' : 'border-sand-300 bg-white text-ink-700 hover:border-sand-400' }}">
        {{ $l }} <span class="tabular-nums {{ $status === $k ? 'text-brand-100' : 'text-ink-400' }}">{{ $n }}</span>
      </a>
    @endforeach
  </nav>
</div>

<div class="card rounded-2xl">
  @if ($rows->isEmpty())
    <x-empty>{{ $status === 'waiting' ? "Every $label report is approved." : 'No students here.' }}</x-empty>
  @else
    <x-form action="/reports/monthly/approve" id="bulk-approve" :message="true">
      <input type="hidden" name="period" value="{{ $period }}">
      <div x-data="{ n: 0, count() { this.n = $root.querySelectorAll('input[name=\'studentIds[]\']:checked').length } }" @change="count()">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-200 px-5 py-3">
          <label class="flex items-center gap-2 text-sm text-ink-700">
            <input type="checkbox" class="accent-brand-700" @change="$root.querySelectorAll('input[name=\'studentIds[]\']').forEach(c => c.checked = $event.target.checked); count()"> Select all waiting
          </label>
          <button type="submit" class="btn btn-primary btn-sm" :disabled="n === 0"><x-icon name="check" /> <span x-text="n ? 'Approve ' + n + ' selected' : 'Approve selected'">Approve selected</span></button>
        </div>
        <ul class="divide-y divide-sand-100">
          @foreach ($rows as $row)
            @php($s = $row['s'])
            @php($a = $row['approval'])
            @php($empty = $row['lessons'] === 0 && $row['classes'] === 0)
            <li class="grid items-center gap-3 px-5 py-3 sm:grid-cols-[1.5rem_minmax(0,1fr)_9rem_12rem_auto]">
              <span>@unless ($a)<input type="checkbox" name="studentIds[]" value="{{ $s->id }}" class="accent-brand-700" aria-label="Select {{ $s->name }}">@endunless</span>
              <div class="flex min-w-0 items-center gap-3">
                <x-avatar :name="$s->name" class="h-9 w-9 text-xs" />
                <div class="min-w-0">
                  <a href="/students/{{ $s->id }}" class="font-medium text-ink-900 hover:text-brand-700">{{ $s->name }}</a>
                  <p class="truncate text-xs text-ink-500"><span class="me-1">{{ $G::flag($s->country) }}</span>{{ $G::place($s->region, $s->country) }}@if ($s->studentProfile?->parent) · Parent: {{ $s->studentProfile->parent->name }}@endif</p>
                </div>
              </div>
              <p class="text-sm tabular-nums {{ $empty ? 'text-amber-700' : 'text-ink-700' }}">
                {{ $row['classes'] }} {{ \Illuminate\Support\Str::plural('class', $row['classes']) }} · {{ $row['lessons'] }} {{ \Illuminate\Support\Str::plural('note', $row['lessons']) }}
                @if ($empty)<span class="block text-xs">Nothing recorded yet</span>@endif
              </p>
              <div class="text-sm">
                @if ($a)
                  <x-badge tone="green">Approved</x-badge>
                  <span class="block text-xs text-ink-500">{{ $F::date($a->approved_at, $u->timezone) }}{{ $a->approver ? ' · ' . $a->approver->name : '' }}</span>
                @else
                  <x-badge tone="amber">Waiting for approval</x-badge>
                @endif
              </div>
              <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                <a href="/pdf/progress?studentId={{ $s->id }}&period={{ $period }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="eye" /> Preview</a>
                @if ($a)
                  <button type="submit" form="withdraw-{{ $s->id }}" class="btn btn-ghost btn-sm text-ink-500">Withdraw</button>
                @else
                  <button type="submit" name="studentIds[]" value="{{ $s->id }}" formnovalidate class="btn btn-outline btn-sm" onclick="this.form.querySelectorAll('input[name=\'studentIds[]\']').forEach(c => c.checked = false)"><x-icon name="check" /> Approve</button>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      </div>
    </x-form>
    {{-- Withdraw forms live outside the bulk form (forms can't be nested); the buttons above point at them. --}}
    @foreach ($rows->whereNotNull('approval') as $row)
      <form method="POST" action="/reports/monthly/withdraw" id="withdraw-{{ $row['s']->id }}" data-confirm="Withdraw this approval? The family will no longer be able to open the report." class="hidden">
        @csrf<input type="hidden" name="_form" value="bulk-approve"><input type="hidden" name="period" value="{{ $period }}"><input type="hidden" name="studentId" value="{{ $row['s']->id }}">
      </form>
    @endforeach
  @endif
</div>
<p class="mt-4 text-xs text-ink-500">Approving lets the student and parent open the {{ $label }} report and sends them a notification. Sending a report on WhatsApp from a student's page also approves it.</p>
@endsection
