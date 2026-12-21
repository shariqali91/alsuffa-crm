@extends('layouts.app', ['title' => 'Free trials'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Free trials" :subtitle="'Trial classes booked with you. Times shown in ' . $F::tzLabel($u->timezone) . '.'" />
@if ($toAssess > 0)
  <x-notice tone="warn" class="mb-4">{{ $toAssess }} trial{{ $toAssess === 1 ? '' : 's' }} finished and need{{ $toAssess === 1 ? 's' : '' }} your assessment. Open the class and fill in the short form.</x-notice>
@endif
<div class="card rounded-2xl">
  @if ($rows->isEmpty())
    <x-empty>No free trials booked with you yet. When the academy books one, it appears here and in your classes.</x-empty>
  @else
    <x-table>
      <thead><tr><th class="th">Student</th><th class="th">Course</th><th class="th">Class time</th><th class="th">Status</th><th class="th"><span class="sr-only">Action</span></th></tr></thead>
      <tbody>
        @foreach ($rows as $t)
          @php($p = $t->student->studentProfile)
          @php($isDue = $due($t))
          <tr class="hover:bg-sand-50">
            <td class="td"><p class="font-medium text-ink-900">{{ $t->student->name }}</p><p class="text-xs text-ink-500">{{ collect([$p?->age ? $p->age . ' yrs' : null, $t->student->country, $p?->current_level])->filter()->join(' · ') ?: '—' }}</p></td>
            <td class="td">{{ $t->course->name }}</td>
            <td class="td whitespace-nowrap">{{ $t->session ? $F::dt($t->session->start_at, $u->timezone, 'D j M, g:i A') . ' · ' . $t->session->duration_min . ' min' : '—' }}</td>
            <td class="td">
              @if ($isDue)<x-badge tone="amber">Assessment needed</x-badge>
              @elseif ($t->status === 'SCHEDULED')<x-badge tone="violet">Upcoming</x-badge>
              @elseif ($t->status === 'COMPLETED')<x-badge tone="blue">Assessed</x-badge>
              @elseif ($t->status === 'CONVERTED')<x-badge tone="green">Joined</x-badge>
              @elseif ($t->status === 'NO_SHOW')<x-badge tone="red">No-show</x-badge>
              @else<x-badge>Did not join</x-badge>@endif
            </td>
            <td class="td text-end">@if ($t->session)<a href="/classes/{{ $t->session->id }}{{ $isDue ? '#trial' : '' }}" class="text-sm font-medium text-brand-700 hover:underline">{{ $isDue ? 'Write assessment' : 'Open class' }}</a>@endif</td>
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
</div>
@endsection
