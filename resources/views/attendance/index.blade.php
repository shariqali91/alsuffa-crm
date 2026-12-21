@extends('layouts.app', ['title' => 'Attendance'])
@php($F = \App\Support\Fmt::class)
@php($STATUSES = \App\Http\Controllers\ClassController::STATUSES)
@php($q = http_build_query(array_filter($values)))
@section('content')
<x-page-header title="Attendance" :subtitle="$from . ' to ' . $to . ' · ' . $total . ' records'">
  <x-slot:actions>
    <a href="/export/attendance?{{ $q }}" class="btn btn-outline">Export CSV</a>
    <a href="/pdf/attendance?{{ $q }}" target="_blank" class="btn btn-primary">Export PDF</a>
  </x-slot:actions>
</x-page-header>
<x-filters :values="$values" :defs="array_values(array_filter([
  $students->count() ? ['type' => 'select', 'name' => 'student', 'label' => 'Student', 'options' => $students->map(fn ($s) => [$s->id, $s->name])->all()] : null,
  $teachers->count() ? ['type' => 'select', 'name' => 'teacher', 'label' => 'Teacher', 'options' => $teachers->map(fn ($s) => [$s->id, $s->name])->all()] : null,
  ['type' => 'select', 'name' => 'course', 'label' => 'Course', 'options' => $courses->map(fn ($c) => [$c->id, $c->name])->all()],
  ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => array_map(fn ($s) => [$s, $F::label($s)], $STATUSES)],
  ['type' => 'date', 'name' => 'from', 'label' => 'From'], ['type' => 'date', 'name' => 'to', 'label' => 'To'],
]))" />
<div class="card rounded-2xl mb-6">
  <x-card-header title="Summary by student" subtitle="Rate = (present + late) ÷ (present + late + absent)" />
  @if (!$summary)<x-empty />@else
    <x-table>
      <thead><tr><th class="th">Student</th>@foreach ($STATUSES as $s)<th class="th">{{ $F::label($s) }}</th>@endforeach<th class="th">Rate</th></tr></thead>
      <tbody>
        @foreach ($summary as $s)
          <tr><td class="td"><a href="/attendance?{{ http_build_query(array_merge($values, ['student' => $s['id']])) }}" class="font-medium hover:text-brand-700">{{ $s['name'] }}</a></td>
            @foreach ($STATUSES as $st)<td class="td tabular-nums">{{ $s['counts'][$st] ?? 0 }}</td>@endforeach
            <td class="td font-semibold tabular-nums">{{ $s['rate'] !== null ? $s['rate'] . '%' : '—' }}</td></tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
</div>
<div class="card rounded-2xl">
  <x-card-header title="Records" />
  @if ($rows->isEmpty())<x-empty />@else
    <x-table>
      <thead><tr><th class="th">Class time</th><th class="th">Student</th><th class="th">Course</th><th class="th">Teacher</th><th class="th">Status</th><th class="th">Source</th><th class="th">Note</th></tr></thead>
      <tbody>
        @foreach ($rows as $r)
          <tr><td class="td whitespace-nowrap"><a class="hover:text-brand-700" href="/classes/{{ $r->session_id }}">{{ $F::dt($r->session->start_at, $u->timezone, 'D j M, g:i A') }}</a></td>
            <td class="td">{{ $r->user->name }}</td><td class="td">{{ $r->session->course->name }}</td><td class="td">{{ $r->session->teacher->name }}</td>
            <td class="td"><x-status :s="$r->status" /></td><td class="td text-xs text-ink-500">{{ $r->source === 'AUTO' ? 'Google Meet' : 'Manual' }}</td><td class="td text-sm text-ink-500">{{ $r->note }}</td></tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
  <x-pager :page="$page" :pages="$pages" :params="$values" />
</div>
@endsection
