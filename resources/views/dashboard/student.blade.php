@extends('layouts.app', ['title' => 'Dashboard'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header :title="$greeting" subtitle="Your classes, progress and fees." />
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
  <x-stat label="Courses" :value="$enrollments->count()" :hint="e($enrollments->pluck('course.name')->join(', '))" />
  <x-stat label="Attendance (30 days)" :value="($attRate ?? '—') . '%'" />
  <x-stat label="Fees due" :value="$invoices->count() ? e($F::money($invoices->sum(fn ($i) => $i->total_cents - $i->paid_cents), $invoices->first()->currency)) : 'None'"
    :hint="$invoices->first() ? '<a class=&quot;text-brand-700 hover:underline&quot; href=&quot;/invoices/' . $invoices->first()->id . '&quot;>Pay now</a>' : null" />
  <x-stat label="Teacher" :value="'<span class=&quot;text-base&quot;>' . e($enrollments->first()?->teacher->name ?? '—') . '</span>'" />
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
  @include('partials.upcoming', ['user' => $u])
  @include('partials.progress-chart', ['studentId' => $u->id])
</div>
@endsection
