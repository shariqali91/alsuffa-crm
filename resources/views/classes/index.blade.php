@extends('layouts.app', ['title' => 'Classes'])
@php($F = \App\Support\Fmt::class)
@php($admin = $u->isAdmin())
@php($qs = fn ($extra) => '?' . http_build_query(array_filter(array_merge($sp, $extra), fn ($v) => $v !== null && $v !== '')))
@section('content')
<x-page-header title="Classes" :subtitle="'Times shown in ' . $F::tzLabel($u->timezone)">
  <x-slot:actions>@if ($admin)<x-link-button href="/classes/new">Schedule class</x-link-button>@endif</x-slot:actions>
</x-page-header>
<div class="mb-4 flex gap-1 rounded-xl bg-sand-100 p-1 text-sm sm:w-fit">
  @foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $k => $l)
    <a href="{{ $qs(['view' => $k, 'page' => null]) }}" class="flex-1 rounded-lg px-4 py-1.5 text-center {{ $view === $k ? 'bg-white font-medium shadow-sm' : 'text-ink-500' }}">{{ $l }}</a>
  @endforeach
</div>
<x-filters :values="$sp" :keep="['view' => $view]" :defs="array_values(array_filter([
  ['type' => 'text', 'name' => 'q', 'label' => 'Student or title'],
  $admin ? ['type' => 'select', 'name' => 'teacher', 'label' => 'Teacher', 'options' => $teachers->map(fn ($t) => [$t->id, $t->name])->all()] : null,
  ['type' => 'select', 'name' => 'course', 'label' => 'Course', 'options' => $courses->map(fn ($c) => [$c->id, $c->name])->all()],
  ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => [['SCHEDULED', 'Scheduled'], ['COMPLETED', 'Completed'], ['CANCELLED', 'Cancelled']]],
  ['type' => 'date', 'name' => 'from', 'label' => 'From'], ['type' => 'date', 'name' => 'to', 'label' => 'To'],
]))" />
<div class="card rounded-2xl">
  <x-form action="/classes/bulk-cancel" id="bulk-cancel" confirm="Cancel the selected classes? Students will be notified." :message="false">
    @if ($sessions->isEmpty())
      <x-empty>No classes match these filters.</x-empty>
    @else
      <x-table>
        <thead><tr>
          @if ($admin)<th class="th w-8"><span class="sr-only">Select</span></th>@endif
          <th class="th">When</th><th class="th">Class</th><th class="th">Teacher</th><th class="th">Students</th><th class="th">Status</th><th class="th">Attendance</th>
        </tr></thead>
        <tbody>
          @foreach ($sessions as $s)
            @php($shownStudents = $mine === null ? $s->students : $s->students->whereIn('id', $mine))
            @php($shownAtt = $mine === null ? $s->attendance : $s->attendance->whereIn('user_id', $mine))
            <tr class="hover:bg-sand-50">
              @if ($admin)<td class="td">@if ($s->status === 'SCHEDULED')<input type="checkbox" name="ids[]" value="{{ $s->id }}" class="accent-brand-700" aria-label="Select class">@endif</td>@endif
              <td class="td whitespace-nowrap">{{ $F::dt($s->start_at, $u->timezone, 'D j M, g:i A') }}<span class="block text-xs text-ink-500">{{ $s->duration_min }} min</span></td>
              <td class="td"><a href="/classes/{{ $s->id }}" class="font-medium text-ink-900 hover:text-brand-700">{{ $s->course->name }}</a>
                @if ($s->is_makeup)<x-badge tone="violet" class="ms-2">Make-up</x-badge>@endif
                @if ($s->is_trial)<x-badge tone="violet" class="ms-2">Free trial</x-badge>@endif
                @if ($s->students->count() > 1)<x-badge tone="blue" class="ms-2">Group</x-badge>@endif</td>
              <td class="td">{{ $s->teacher->name }}</td>
              <td class="td max-w-56 truncate">{{ $shownStudents->pluck('name')->join(', ') }}@if ($mine !== null && $s->students->count() > $shownStudents->count())<span class="text-ink-500"> + {{ $s->students->count() - $shownStudents->count() }} more</span>@endif</td>
              <td class="td"><x-status :s="$s->status" /></td>
              <td class="td">@if ($shownAtt->count())<div class="flex flex-wrap gap-1">@foreach ($shownAtt as $a)<x-status :s="$a->status" />@endforeach</div>@else<span class="text-ink-400">—</span>@endif</td>
            </tr>
          @endforeach
        </tbody>
      </x-table>
    @endif
    <x-pager :page="$page" :pages="$pages" :params="$sp" />
    @if ($admin && $sessions->contains('status', 'SCHEDULED'))
      <div class="flex flex-wrap items-center gap-2 border-t border-sand-100 px-5 py-3">
        <span class="text-sm text-ink-500">Selected:</span>
        <input name="reason" class="field w-64" placeholder="Reason for cancelling" aria-label="Reason for cancelling">
        <x-submit variant="danger" size="sm">Cancel selected</x-submit>
        @if (session('form') === 'bulk-cancel' && session('error'))<span class="text-sm text-red-700" role="alert">{{ session('error') }}</span>@endif
      </div>
    @endif
  </x-form>
</div>
@endsection
