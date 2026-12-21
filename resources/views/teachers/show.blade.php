@extends('layouts.app', ['title' => $t->name])
@php($F = \App\Support\Fmt::class)
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div><h1 class="font-display text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">{{ $t->name ?? $t->email }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ $t->email }} · {{ $t->phone }} · {{ $t->timezone }} · <x-status :s="$t->status" /></p></div>
  <div class="flex flex-wrap gap-2"><a href="/board?teacher={{ $t->id }}" class="btn btn-outline"><x-icon name="kanban" /> On class board</a>@if (auth()->user()->isSuperAdmin())@include('partials.reset-password', ['person' => $t])@endif</div>
</div>
<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <div class="card rounded-2xl"><x-card-header :title="'Students (' . $t->teacherEnrollments->count() . ')'" />
      @if ($t->teacherEnrollments->isEmpty())<x-empty />@else
        <x-table><tbody>@foreach ($t->teacherEnrollments as $e)<tr><td class="td"><a class="font-medium hover:text-brand-700" href="/students/{{ $e->student_id }}">{{ $e->student->name }}</a></td><td class="td">{{ $e->course->name }}</td><td class="td text-sm text-ink-500">{{ $e->schedule }}</td></tr>@endforeach</tbody></x-table>
      @endif
    </div>
    <div class="card rounded-2xl"><x-card-header title="Upcoming classes" />
      @if ($upcoming->isEmpty())<x-empty />@else
        <x-table><tbody>@foreach ($upcoming as $s)<tr><td class="td whitespace-nowrap"><a class="hover:text-brand-700" href="/classes/{{ $s->id }}">{{ $F::dt($s->start_at, $u->timezone, 'D j M, g:i A') }}</a></td><td class="td">{{ $s->course->name }}</td><td class="td">{{ $s->students->pluck('name')->join(', ') }}</td></tr>@endforeach</tbody></x-table>
      @endif
    </div>
    @if ($flagged->isNotEmpty())
      <div class="card rounded-2xl border-red-200"><x-card-header :title="'Flagged classes (' . $flagged->count() . ')'" subtitle="Open one to see the recording and tell the teacher what was flagged." />
        <ul class="divide-y divide-sand-100">
          @foreach ($flagged as $f)
            <li class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm">
              <div class="min-w-0 flex-1"><p class="font-medium">{{ $F::dt($f->session->start_at, $u->timezone, 'D j M, g:i A') }} · {{ $f->session->course->name }} · {{ $f->session->students->pluck('name')->join(', ') }}</p><p class="text-red-700">{{ $f->flag_reason }}</p></div>
              @if ($f->teacher_notified_at)<span class="text-xs text-ink-500">Teacher told {{ $F::dt($f->teacher_notified_at, $u->timezone, 'j M') }}</span>@else<span class="text-xs font-medium text-amber-800">Teacher not told yet</span>@endif
              <a href="/audits/{{ $f->session_id }}#tell-teacher" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-800 hover:bg-red-100">{{ $f->teacher_notified_at ? 'Open' : 'Tell teacher' }}</a>
            </li>
          @endforeach
        </ul>
      </div>
    @endif
    <div class="card rounded-2xl"><x-card-header title="Recent audits" :subtitle="'Attendance in their classes (30 days): ' . ($attRate ?? '—') . '% · teacher absent ' . $teacherAbsent . '×'" />
      @if ($audits->isEmpty())<x-empty>No audits yet.</x-empty>@else
        <x-table>
          <thead><tr><th class="th">Class</th><th class="th">Punctuality</th><th class="th">Teaching</th><th class="th">Conduct</th><th class="th">Engagement</th><th class="th">Flag</th></tr></thead>
          <tbody>@foreach ($audits as $a)<tr><td class="td"><a class="hover:text-brand-700" href="/audits/{{ $a->session_id }}">{{ $F::dt($a->session->start_at, $u->timezone, 'j M') }} · {{ $a->session->course->name }}</a></td><td class="td">{{ $a->punctuality ?? '—' }}</td><td class="td">{{ $a->teaching_quality ?? '—' }}</td><td class="td">{{ $a->conduct ?? '—' }}</td><td class="td">{{ $a->engagement ?? '—' }}</td><td class="td">@if ($a->flagged)<x-badge tone="red">Flagged</x-badge>@endif</td></tr>@endforeach</tbody>
        </x-table>
      @endif
    </div>
  </div>
  <div class="space-y-6">
    <div class="card rounded-2xl"><x-card-header title="Application" />
      <div class="p-5 pt-2">
        <p class="mt-3 text-sm"><span class="text-ink-500">Gender:</span> {{ $p?->gender ? $F::label($p->gender) : '—' }}</p>
        @if ($p)@include('partials.teacher-application', ['tp' => $p, 'courseNames' => $courses->whereIn('id', $p->course_ids ?? [])->pluck('name')->join(', ')])@endif
      </div>
    </div>
    <div class="card rounded-2xl"><x-card-header title="Courses, availability and pay" />
      <x-form :action="'/teachers/' . $t->id" id="teacher" class="space-y-3 p-5">
        <div class="flex flex-wrap gap-2">
          @foreach ($courses as $c)
            <label class="flex items-center gap-1.5 rounded-lg border border-sand-300 px-2 py-1 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50"><input type="checkbox" name="courseIds[]" value="{{ $c->id }}" @checked($p?->teaches($c->id)) class="accent-brand-700"> {{ $c->name }}</label>
          @endforeach
        </div>
        <x-field label="Availability"><input name="availability" class="field" value="{{ $p?->availability }}"></x-field>
        <x-field label="Meet room" optional hint="A standing Google Meet link made on the academy account. Any class of theirs without its own link uses it.">
          <input name="meetRoom" class="field" value="{{ $p?->meet_room }}" placeholder="https://meet.google.com/abc-defg-hij">
        </x-field>
        @include('partials.pay-fields', ['form' => 'teacher', 'currency' => $cur, 'payType' => $p?->pay_type ?? 'HOURLY', 'rate' => ($p?->rate_cents_per_hour ?? 0) / 100, 'salary' => ($p?->monthly_salary_cents ?? 0) / 100])
        <x-submit variant="secondary" class="w-full">Save</x-submit>
      </x-form>
    </div>
    <div class="card rounded-2xl"><x-card-header title="Payouts"><a class="text-sm text-brand-700 hover:underline" href="/payroll">Payroll</a></x-card-header>
      <ul class="divide-y divide-sand-100 text-sm">@foreach ($t->payouts as $po)<li class="flex justify-between px-5 py-2.5"><span>{{ $po->period }} · {{ $po->classes_count }} classes</span><span>{{ $F::money($po->amount_cents, $po->currency) }} <x-status :s="$po->status" /></span></li>@endforeach</ul>
    </div>
    <div class="card rounded-2xl p-5">
      <x-form :action="'/students/' . $t->id . '/status'" id="status" :confirm="$t->status === 'ACTIVE' ? 'Suspend this teacher?' : null">
        <input type="hidden" name="status" value="{{ $t->status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE' }}">
        <x-submit variant="outline" class="w-full">{{ $t->status === 'ACTIVE' ? 'Suspend teacher' : 'Reactivate teacher' }}</x-submit>
      </x-form>
    </div>
  </div>
</div>
@endsection
