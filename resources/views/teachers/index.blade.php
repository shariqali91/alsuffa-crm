@extends('layouts.app', ['title' => 'Teachers'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Teachers" :subtitle="$teachers->count() . ' teachers'">
  <x-slot:actions><a class="btn btn-outline" href="/board"><x-icon name="kanban" /> Class board</a><a class="btn btn-primary" href="/people/new?role=TEACHER"><x-icon name="user-plus" /> Add teacher</a></x-slot:actions>
</x-page-header>
<x-filters :values="$sp" :defs="[['type' => 'text', 'name' => 'q', 'label' => 'Search'], ['type' => 'select', 'name' => 'course', 'label' => 'Course', 'options' => $courses->map(fn ($n, $id) => [$id, $n])->values()->all()]]" />
<div class="card rounded-2xl">
  @if ($teachers->isEmpty())<x-empty />@else
  <x-table>
    <thead><tr><th class="th">Teacher</th><th class="th">Courses</th><th class="th">Students</th><th class="th">Classes this month</th><th class="th">Audit score</th><th class="th">Trial conversion</th><th class="th">Pay</th><th class="th">Status</th></tr></thead>
    <tbody>
      @foreach ($teachers as $t)
        @php($sc = $scores[$t->id] ?? [])
        @php($ts = $trialStats[$t->id] ?? null)
        @php($tp = $t->teacherProfile)
        <tr class="hover:bg-sand-50">
          <td class="td"><a href="/teachers/{{ $t->id }}" class="flex items-center gap-3"><x-avatar :name="$t->name" /><span><span class="block font-medium hover:text-brand-700">{{ $t->name }}</span><span class="text-xs text-ink-500">{{ $t->email }}</span></span></a></td>
          <td class="td text-sm">{{ collect($tp?->course_ids ?? [])->map(fn ($c) => $courses[$c] ?? null)->filter()->join(', ') }}</td>
          <td class="td">{{ $t->students }}</td>
          <td class="td">{{ $t->classes }}</td>
          <td class="td">{{ $sc ? number_format(array_sum($sc) / count($sc), 1) : '—' }} <span class="text-xs text-ink-400">/ 5</span></td>
          <td class="td tabular-nums">{{ $ts && $ts['rate'] !== null ? $ts['rate'] . '%' : '—' }} <span class="text-xs text-ink-400">({{ $ts['total'] ?? 0 }} trials)</span></td>
          <td class="td whitespace-nowrap">{{ $tp?->pay_type === 'MONTHLY' ? $F::money($tp->monthly_salary_cents, $cur) . ' / month' : $F::money($tp?->rate_cents_per_hour ?? 0, $cur) . ' / hour' }}</td>
          <td class="td"><x-status :s="$t->status" /></td>
        </tr>
      @endforeach
    </tbody>
  </x-table>
  @endif
</div>
@endsection
