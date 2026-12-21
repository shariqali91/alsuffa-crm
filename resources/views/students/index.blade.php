@extends('layouts.app', ['title' => 'Students'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header :title="$u->isAdmin() ? 'Students' : 'My students'" :subtitle="$total . ' students'">
  <x-slot:actions>@if ($u->isAdmin())<a class="btn btn-outline" href="/export/students?{{ http_build_query($sp) }}"><x-icon name="download" /> CSV</a><a class="btn btn-primary" href="/people/new?role=STUDENT"><x-icon name="user-plus" /> Add student</a>@endif</x-slot:actions>
</x-page-header>
<x-filters :values="$sp" :defs="array_values(array_filter([
  ['type' => 'text', 'name' => 'q', 'label' => 'Name, email, country or state'],
  ['type' => 'select', 'name' => 'course', 'label' => 'Course', 'options' => $courses->map(fn ($c) => [$c->id, $c->name])->all()],
  $u->isAdmin() ? ['type' => 'select', 'name' => 'teacher', 'label' => 'Teacher', 'options' => $teachers->map(fn ($t) => [$t->id, $t->name])->all()] : null,
  $u->isAdmin() ? ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => [['ACTIVE', 'Active'], ['SUSPENDED', 'Suspended']]] : null,
]))" />
<div class="card rounded-2xl">
  @if ($students->isEmpty())<x-empty>No students found.</x-empty>@else
  <x-table>
    <thead><tr><th class="th">Student</th><th class="th">Courses</th><th class="th">Age</th><th class="th">Location / time zone</th><th class="th">Guardian</th><th class="th">Joined</th><th class="th">Status</th></tr></thead>
    <tbody>
      @foreach ($students as $s)
        <tr class="hover:bg-sand-50">
          <td class="td"><a href="/students/{{ $s->id }}" class="flex items-center gap-3"><x-avatar :name="$s->name" /><span><span class="block font-medium text-ink-900 hover:text-brand-700">{{ $s->name }}</span><span class="text-xs text-ink-500">{{ $s->email }}</span></span></a></td>
          <td class="td text-sm">@foreach ($s->studentEnrollments as $e)<span class="block">{{ $e->course->name }} <span class="text-ink-500">· {{ $e->teacher->name }}</span></span>@endforeach</td>
          <td class="td">{{ $s->studentProfile?->age ?? '—' }}</td>
          <td class="td"><span aria-hidden="true">{{ \App\Support\Geo::flag($s->country) }}</span> {{ \App\Support\Geo::place($s->region, $s->country) ?: '—' }}<span class="block text-xs text-ink-500">{{ $s->timezone }}</span></td>
          <td class="td text-sm">{{ $s->studentProfile?->parent?->name ?? $s->studentProfile?->guardian_name ?? '—' }}</td>
          <td class="td">{{ $F::date($s->approved_at ?? $s->created_at, $u->timezone) }}</td>
          <td class="td"><x-status :s="$s->status" /></td>
        </tr>
      @endforeach
    </tbody>
  </x-table>
  @endif
  <x-pager :page="$page" :pages="$pages" :params="$sp" />
</div>
@endsection
