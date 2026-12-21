@extends('layouts.app', ['title' => 'Progress'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Progress" :subtitle="$u->isStaff() ? 'Lesson reports written by teachers after each class.' : 'Your lesson reports and progress.'" />
@unless ($u->isStudent())
  <x-filters :values="array_merge($sp, ['student' => $studentId])" :defs="[
    ['type' => 'select', 'name' => 'student', 'label' => 'Student', 'options' => $students->map(fn ($s) => [$s->id, $s->name])->all()],
    ['type' => 'select', 'name' => 'course', 'label' => 'Course', 'options' => $courses->map(fn ($c) => [$c->id, $c->name])->all()],
  ]" />
@endunless
@if ($studentId)
  <div class="mb-6 grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 lg:col-span-2">@include('partials.progress-chart', ['studentId' => $studentId, 'courseId' => $sp['course'] ?? null, 'title' => ($students->firstWhere('id', $studentId)?->name ?? 'Student') . ' — progress'])</div>
    <div class="card rounded-2xl min-w-0">
      <x-card-header title="At a glance" />
      <div class="space-y-4 p-5 text-sm">
        @if ($latestHifz)
          <div><p class="text-ink-500">Current position</p><p class="font-display text-xl font-semibold text-brand-800">{{ $latestHifz->surah }} {{ $latestHifz->ayah_to }}</p><p class="text-ink-500">Juz {{ $latestHifz->juz }}</p></div>
          <div><p class="text-ink-500">Pages memorised</p><p class="font-display text-xl font-semibold">{{ $latestHifz->pages_memorized }} <span class="text-sm text-ink-500">/ 604</span></p>
            <div class="mt-2 h-2 rounded-full bg-sand-200"><div class="h-2 rounded-full bg-gold-500" style="width: {{ min(100, $latestHifz->pages_memorized / 604 * 100) }}%"></div></div></div>
          <div><p class="text-ink-500">Revision</p><p>Sabqi: {{ $latestHifz->sabqi ?? '—' }}<br>Manzil: {{ $latestHifz->manzil ?? '—' }}</p></div>
        @else<p class="text-ink-500">Course progress is shown in the reports below.</p>@endif
        <div class="space-y-2 border-t border-sand-100 pt-4">
          <p class="font-medium text-ink-900">Monthly report</p>
          @if (empty($months))
            <p class="text-ink-500">Monthly reports appear here once the academy has reviewed and approved them.</p>
          @else
            <form action="/pdf/progress" method="GET" target="_blank" class="flex flex-wrap gap-2">
              <input type="hidden" name="studentId" value="{{ $studentId }}">
              <select name="period" class="field w-auto min-w-0 flex-1" aria-label="Month">
                @foreach ($months as $m)<option value="{{ $m }}">{{ $F::monthLabel($m) }}{{ $u->isStaff() ? ($approvals->has($m) ? ' · approved' : ' · waiting for approval') : '' }}</option>@endforeach
              </select>
              <button class="btn btn-primary">{{ $u->isStaff() ? 'Preview PDF' : 'Open PDF' }}</button>
            </form>
            @if ($u->isAdmin())<a href="/reports/monthly" class="text-xs font-medium text-brand-700 hover:underline">Approve monthly reports</a>
            @elseif ($u->isTeacher())<p class="text-xs text-ink-500">Families see a month after the office approves it.</p>@endif
          @endif
        </div>
        @if ($u->isStaff())@include('partials.whatsapp', ['studentId' => $studentId, 'months' => $months, 'compact' => true])@endif
      </div>
    </div>
  </div>
@endif
<div class="card rounded-2xl">
  <x-card-header title="Lesson reports" />
  @if ($reports->isEmpty())<x-empty />@else
    <x-table>
      <thead><tr><th class="th">Date</th><th class="th">Student</th><th class="th">Course</th><th class="th">Covered</th><th class="th">Sabaq / Sabqi / Manzil</th><th class="th">Homework</th><th class="th">Rating</th></tr></thead>
      <tbody>
        @foreach ($reports as $r)
          <tr>
            <td class="td whitespace-nowrap">@if ($r->session_id)<a class="hover:text-brand-700" href="/classes/{{ $r->session_id }}">{{ $F::date($r->date, $u->timezone) }}</a>@else{{ $F::date($r->date, $u->timezone) }}@endif</td>
            <td class="td">{{ $r->student->name }}</td><td class="td">{{ $r->course->name }}</td>
            <td class="td">{{ $r->covered }}@if ($r->grade)<span class="block text-xs text-ink-500">Grade {{ $r->grade }}</span>@endif</td>
            <td class="td text-sm text-ink-500">{{ $r->sabaq ? "{$r->sabaq} · " . ($r->sabqi ?? '—') . ' · ' . ($r->manzil ?? '—') : '—' }}</td>
            <td class="td text-sm text-ink-500">{{ $r->homework }}</td>
            <td class="td whitespace-nowrap text-gold-600">{{ str_repeat('★', $r->rating) }}<span class="text-sand-300">{{ str_repeat('★', 5 - $r->rating) }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
  <x-pager :page="$page" :pages="$pages" :params="['student' => $sp['student'] ?? null, 'course' => $sp['course'] ?? null]" />
</div>
@endsection
