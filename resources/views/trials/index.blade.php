@extends('layouts.app', ['title' => 'Free trials'])
@php($F = \App\Support\Fmt::class)
@php($count = fn ($st) => collect($st)->sum(fn ($x) => $counts[$x] ?? 0))
@section('content')
<x-page-header title="Free trials" subtitle="Book trial classes, share them fairly between teachers, and turn good trials into enrolments." />
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
  <x-stat label="New requests" :value="$count(['REQUESTED'])" icon="sparkles" />
  <x-stat label="Scheduled" :value="$count(['SCHEDULED'])" icon="calendar-check" />
  <x-stat label="To decide" :value="$count(['COMPLETED'])" icon="clipboard-check" />
  <x-stat label="Booked (30 days)" :value="$recent" icon="user-check" />
  <x-stat label="Conversion (30 days)" :value="$decided30 ? round($converted30 / $decided30 * 100) . '%' : '—'" icon="percent" :hint="$converted30 . ' of ' . $decided30 . ' decided'" />
</div>
<div class="my-6 flex flex-wrap gap-1 rounded-xl bg-sand-100 p-1 text-sm sm:w-fit">
  @foreach (\App\Http\Controllers\TrialController::TABS as $k => [$label, $st])
    <a href="/trials?tab={{ $k }}" class="rounded-lg px-3 py-1.5 {{ $k === $tab ? 'bg-white font-medium shadow-sm' : 'text-ink-500' }}">{{ $label }} <span class="text-ink-400">({{ $count($st) }})</span></a>
  @endforeach
</div>

@if ($trials->isEmpty())
  <div class="card rounded-2xl"><x-empty>Nothing here.</x-empty></div>
@else
<div class="space-y-4">
  @foreach ($trials as $t)
    @php($s = $t->student)
    @php($p = $s->studentProfile)
    @php($ex = $extra[$t->id])
    @php($best = $ex['suggestions'][0] ?? null)
    <div class="card rounded-2xl p-5">
      <div class="flex flex-wrap items-start gap-4">
        <x-avatar :name="$s->name" class="h-11 w-11" />
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-2">
            <a href="/students/{{ $s->id }}" class="font-semibold hover:text-brand-700">{{ $s->name }}</a>
            <x-badge tone="violet">Free trial</x-badge><x-badge tone="blue">{{ $t->course->name }}</x-badge>
            @if ($t->prefer_female_teacher)<x-badge tone="amber">Prefers female teacher</x-badge>@endif
            <span class="text-xs text-ink-500">requested {{ $F::dt($t->created_at, $u->timezone, 'j M') }}</span>
          </div>
          <p class="mt-0.5 text-sm text-ink-500">{{ $p?->age ? $p->age . ' yrs · ' : '' }}{{ $p?->gender ? $F::label($p->gender) . ' · ' : '' }}{{ $s->country }} · {{ $F::tzLabel($s->timezone) }} · level: {{ $p?->current_level ?: '—' }} · prefers {{ implode('/', $p?->preferred_days ?? []) ?: 'any day' }} {{ $p?->preferred_times }}</p>
          @if ($p?->guardian_name || $p?->parent)<p class="text-sm text-ink-500">Guardian: {{ $p?->parent?->name ?? $p?->guardian_name }} {{ $p?->parent?->email ?? $p?->guardian_email }} {{ $p?->guardian_phone }}</p>@endif
          @if ($t->session)<p class="mt-1 text-sm">Trial: <a href="/classes/{{ $t->session->id }}" class="text-brand-700 hover:underline">{{ $F::dt($t->session->start_at, $u->timezone) }}</a> with {{ $t->teacher?->name }} <span class="text-ink-500">(family's time: {{ $F::dt($t->session->start_at, $s->timezone, 'D j M, g:i A') }})</span></p>@endif
        </div>
      </div>

      @if ($tab === 'new')
        <x-form action="/trials/schedule" :id="'book-' . $t->id" class="mt-4 space-y-3 border-t border-sand-100 pt-4">
          <input type="hidden" name="trialId" value="{{ $t->id }}">
          @if ($best)
            <p class="rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-900">Suggested: <strong>{{ $best['name'] }}</strong> — {{ $best['reason'] }}. <span class="text-ink-500">Teachers with fewer recent trials go first, so trials are shared fairly; ties go to the best trial conversion.</span></p>
          @else
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">No active {{ $t->prefer_female_teacher ? 'female ' : '' }}teacher teaches {{ $t->course->name }}. Add the course to a teacher's profile, or pick anyone below.</p>
          @endif
          <div class="grid gap-3 sm:grid-cols-[2fr_1fr_1fr_1.4fr_1fr_auto]">
            <x-field label="Teacher"><select name="teacherId" class="field" required>
              <option value="" disabled @selected(!$best)>Choose…</option>
              @foreach ($ex['suggestions'] ?: $teachers->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'last30' => 0, 'rate' => null])->all() as $x)
                <option value="{{ $x['id'] }}" @selected($best && $best['id'] === $x['id'])>{{ $x['name'] }} ({{ $x['last30'] }} trials/30d{{ $x['rate'] !== null ? ' · ' . $x['rate'] . '% convert' : '' }})</option>
              @endforeach
            </select></x-field>
            <x-field label="Date"><input type="date" name="date" class="field" value="{{ now()->addDay()->setTimezone($s->timezone)->format('Y-m-d') }}" required></x-field>
            <x-field label="Time"><input type="time" name="time" class="field" value="17:00" required></x-field>
            <x-field label="In time zone">@include('partials.timezone-select', ['value' => $s->timezone])</x-field>
            <x-field label="Length"><select name="durationMin" class="field">@foreach ([20, 30, 45] as $m)<option value="{{ $m }}" @selected($m === 30)>{{ $m }} min</option>@endforeach</select></x-field>
            <div class="flex items-end"><x-submit>Book trial</x-submit></div>
          </div>
        </x-form>
      @endif

      @if (in_array($tab, ['decide', 'converted', 'lost'], true) && ($t->level_found || $t->recommendation))
        <dl class="mt-4 grid gap-3 rounded-xl bg-sand-50 p-4 text-sm sm:grid-cols-3">
          <div><dt class="text-ink-500">Level found</dt><dd>{{ $t->level_found ?? '—' }}</dd></div>
          <div><dt class="text-ink-500">Teacher recommends</dt><dd>{{ $t->recommendation ?? '—' }}</dd></div>
          <div><dt class="text-ink-500">Family interest</dt><dd>@if ($t->interest)<x-badge :tone="$t->interest === 'HIGH' ? 'green' : ($t->interest === 'MEDIUM' ? 'amber' : 'gray')">{{ $F::label($t->interest) }}</x-badge>@else—@endif</dd></div>
          @if ($t->teacher_notes)<div class="sm:col-span-3"><dt class="text-ink-500">Teacher's notes</dt><dd class="whitespace-pre-wrap">{{ $t->teacher_notes }}</dd></div>@endif
        </dl>
      @endif
      @if ($tab === 'scheduled')<p class="mt-3 text-sm text-ink-500">Waiting for {{ $t->teacher?->name }}'s assessment after the class. You can also mark a no-show below.</p>@endif
      @if (in_array($tab, ['converted', 'lost'], true))<p class="mt-3 text-sm"><x-status :s="$t->status" /> @if ($t->outcome_note)<span class="text-ink-700">{{ $t->outcome_note }}</span>@endif @if ($t->decided_at)<span class="text-xs text-ink-500">· {{ $F::dt($t->decided_at, $u->timezone, 'j M') }}</span>@endif</p>@endif

      @if (in_array($tab, ['decide', 'scheduled'], true))
        <div class="mt-4 grid gap-4 border-t border-sand-100 pt-4 lg:grid-cols-[2fr_1fr]">
          @if ($tab === 'decide')
            <x-form action="/trials/decide" :id="'convert-' . $t->id" class="flex flex-wrap items-end gap-2">
              <input type="hidden" name="trialId" value="{{ $t->id }}"><input type="hidden" name="decision" value="CONVERTED">
              <x-field label="Teacher"><select name="teacherId" class="field">@foreach ($teachers as $x)<option value="{{ $x->id }}" @selected($t->teacher_id === $x->id)>{{ $x->name }}</option>@endforeach</select></x-field>
              <x-field :label="'Fee plan (' . ($ex['billing']['currency'] ?? '') . ', from ' . ($ex['billing']['source'] ?? '') . ')'">
                <select name="feePlanId" class="field">
                  @forelse ($ex['plans'] as $pl)<option value="{{ $pl->id }}">{{ $pl->name }} — {{ $F::money($pl->amount_cents, $pl->currency) }}{{ $pl->billing_type === 'MONTHLY' ? '/month' : '/class' }}</option>
                  @empty<option value="">No {{ $ex['billing']['currency'] ?? '' }} plan: add one in Courses</option>@endforelse
                </select>
              </x-field>
              <input name="schedule" class="field w-56" placeholder="Schedule, e.g. Mon/Wed/Fri 5pm" aria-label="Schedule note">
              <x-submit>Convert to student</x-submit>
            </x-form>
          @else <div></div> @endif
          <x-form action="/trials/decide" :id="'outcome-' . $t->id" class="flex flex-wrap items-end gap-2">
            <input type="hidden" name="trialId" value="{{ $t->id }}">
            <select name="decision" class="field w-auto" aria-label="Outcome"><option value="NOT_CONVERTED" @selected($tab !== 'scheduled')>Not converted</option><option value="NO_SHOW" @selected($tab === 'scheduled')>No-show</option></select>
            <input name="outcomeNote" class="field w-48" placeholder="Reason" aria-label="Reason" required>
            <x-submit variant="outline">Save</x-submit>
          </x-form>
        </div>
      @endif
    </div>
  @endforeach
</div>
@endif

<div class="card rounded-2xl mt-8">
  <x-card-header title="Teachers and trials" subtitle="Fair share (trials in the last 30 days) and first-impression quality (how many trials became students)." />
  <x-table>
    <thead><tr><th class="th">Teacher</th><th class="th">Gender</th><th class="th">Trials (30 days)</th><th class="th">Trials (all time)</th><th class="th">Became students</th><th class="th">Conversion</th></tr></thead>
    <tbody>
      @foreach ($teachers as $x)
        @php($st = $stats[$x->id] ?? null)
        <tr><td class="td"><a href="/teachers/{{ $x->id }}" class="font-medium hover:text-brand-700">{{ $x->name }}</a></td><td class="td">{{ $x->teacherProfile?->gender ? $F::label($x->teacherProfile->gender) : '—' }}</td>
          <td class="td tabular-nums">{{ $st['last30'] ?? 0 }}</td><td class="td tabular-nums">{{ $st['total'] ?? 0 }}</td><td class="td tabular-nums">{{ $st['converted'] ?? 0 }}</td>
          <td class="td font-semibold tabular-nums">{{ isset($st['rate']) && $st['rate'] !== null ? $st['rate'] . '%' : '—' }}</td></tr>
      @endforeach
    </tbody>
  </x-table>
</div>
@endsection
