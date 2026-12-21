@extends('layouts.app', ['title' => 'Class board'])
@php($F = \App\Support\Fmt::class)
@php($G = \App\Support\Geo::class)
@php($link = fn (array $set) => '/board?' . http_build_query(array_filter(array_merge($sp, $set), fn ($v) => $v !== null && $v !== '')))
@section('content')
<x-page-header title="Class board" :subtitle="\App\Http\Controllers\BoardController::RANGES[$range] . ' · ' . $from->format('D j M') . ($range === 'today' ? '' : ' – ' . $to->subDay()->format('D j M')) . ' · times in ' . $F::tzLabel($tz)">
  <x-slot:actions>
    <a class="btn btn-outline" href="/people/new"><x-icon name="key-round" /> Add account</a>
    <x-link-button href="/classes/new"><x-icon name="plus" /> Schedule class</x-link-button>
  </x-slot:actions>
</x-page-header>

{{-- Period and view switches --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
  <nav class="inline-flex rounded-xl bg-sand-100 p-1 text-sm" aria-label="Period">
    @foreach (\App\Http\Controllers\BoardController::RANGES as $k => $l)
      <a href="{{ $link(['range' => $k]) }}" class="rounded-lg px-3.5 py-1.5 {{ $range === $k ? 'bg-white font-medium text-ink-900 shadow-sm' : 'text-ink-500 hover:text-ink-800' }}" @if($range === $k) aria-current="page" @endif>{{ $l }}</a>
    @endforeach
  </nav>
  <nav class="inline-flex rounded-xl bg-sand-100 p-1 text-sm" aria-label="Group by">
    <a href="{{ $link(['view' => null]) }}" class="flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 {{ $view === 'teacher' ? 'bg-white font-medium text-ink-900 shadow-sm' : 'text-ink-500 hover:text-ink-800' }}"><x-icon name="graduation-cap" /> By teacher</a>
    <a href="{{ $link(['view' => 'location']) }}" class="flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 {{ $view === 'location' ? 'bg-white font-medium text-ink-900 shadow-sm' : 'text-ink-500 hover:text-ink-800' }}"><x-icon name="globe" /> By country &amp; state</a>
  </nav>
</div>
<x-filters :values="$sp" :keep="array_filter(['range' => $sp['range'] ?? null, 'view' => $sp['view'] ?? null, 'outcome' => $sp['outcome'] ?? null])" :defs="[
  ['type' => 'text', 'name' => 'q', 'label' => 'Find a student'],
  ['type' => 'select', 'name' => 'teacher', 'label' => 'Teacher', 'options' => $teachers->map(fn ($t) => [$t->id, $t->name])->all()],
  ['type' => 'select', 'name' => 'course', 'label' => 'Course', 'options' => $courses->map(fn ($c) => [$c->id, $c->name])->all()],
  ['type' => 'select', 'name' => 'country', 'label' => 'Country', 'options' => $countries->map(fn ($c) => [$c, $c])->all()],
]" />

{{-- Outcome filter: every class in the period lands in exactly one of these. --}}
@php($OF = \App\Http\Controllers\BoardController::OUTCOME_FILTERS)
@php($OFtone = ['held' => 'bg-emerald-500', 'missed' => 'bg-red-500', 'not_recorded' => 'bg-amber-500', 'cancelled' => 'bg-ink-400', 'upcoming' => 'bg-sky-500'])
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Filter by what happened">
  <a href="{{ $link(['outcome' => null]) }}" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm {{ $outcomeFilter === '' ? 'border-brand-700 bg-brand-700 text-white' : 'border-sand-300 bg-white text-ink-700 hover:bg-sand-50' }}">All classes <span class="tabular-nums opacity-70">{{ $outcomeCounts->sum() }}</span></a>
  @foreach ($OF as $k => $l)
    <a href="{{ $link(['outcome' => $k]) }}" class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm {{ $outcomeFilter === $k ? 'border-brand-700 bg-brand-700 text-white' : 'border-sand-300 bg-white text-ink-700 hover:bg-sand-50' }} {{ $outcomeCounts[$k] === 0 && $outcomeFilter !== $k ? 'opacity-50' : '' }}" @if($outcomeFilter === $k) aria-current="true" @endif>
      <span class="h-2 w-2 rounded-full {{ $OFtone[$k] }}" aria-hidden="true"></span>{{ $l }} <span class="tabular-nums opacity-70">{{ $outcomeCounts[$k] }}</span>
    </a>
  @endforeach
</nav>

{{-- Delivery KPIs: did classes happen, on time, with students there, for the full length? --}}
@php($h = fn ($m) => rtrim(rtrim(number_format($m / 60, 1), '0'), '.'))
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
  @include('board.kpi', ['label' => 'Classes held', 'icon' => 'circle-check', 'pct' => $d['heldRate'],
    'sub' => $d['due'] ? "<b class=\"text-ink-800\">{$d['held']}</b> of {$d['due']} due" . ($d['missed'] ? " · <span class=\"text-red-700\">{$d['missed']} missed</span>" : '') . ($d['not_recorded'] ? " · <span class=\"text-amber-700\">{$d['not_recorded']} not recorded</span>" : '') : 'No classes due yet in this period'])
  @include('board.kpi', ['label' => 'Teacher on time', 'icon' => 'clock', 'pct' => $d['onTime'],
    'sub' => $d['onTimeD'] ? "<b class=\"text-ink-800\">{$d['onTimeN']}</b> of {$d['onTimeD']} within " . \App\Support\ClassRecord::GRACE . ' min' . ($d['teacherNoShow'] ? " · <span class=\"text-red-700\">{$d['teacherNoShow']} no-show</span>" : '') : 'Shown once teachers join through Meet or the CRM'])
  @include('board.kpi', ['label' => 'Student attendance', 'icon' => 'users', 'pct' => $d['attendance'],
    'sub' => $d['seatsMarked'] ? "<b class=\"text-ink-800\">{$d['seatsCame']}</b> of {$d['seatsMarked']} seats joined" : 'No attendance marked yet'])
  @include('board.kpi', ['label' => 'Time delivered', 'icon' => 'calendar-check', 'pct' => $d['deliveryRate'],
    'sub' => $d['scheduled'] ? "<b class=\"text-ink-800\">{$h($d['delivered'])} h</b> of {$h($d['scheduled'])} h in held classes" . ($d['noLength'] ? " · {$d['noLength']} without a length" : '') : 'No held classes yet'])
</div>
<p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-500">
  <span><x-icon name="graduation-cap" class="me-1 inline h-4 w-4 text-ink-400" /><b class="text-ink-800">{{ $kpi['teachers'] }}</b> of {{ $kpi['teachersAll'] }} teachers teaching</span>
  <span><x-icon name="calendar-days" class="me-1 inline h-4 w-4 text-ink-400" /><b class="text-ink-800">{{ $kpi['classes'] }}</b> classes · {{ $kpi['hours'] }} h planned</span>
  <span><x-icon name="users" class="me-1 inline h-4 w-4 text-ink-400" /><b class="text-ink-800">{{ $kpi['students'] }}</b> students @if ($unscheduled->count())· <span class="text-amber-700">{{ $unscheduled->count() }} active not scheduled</span>@endif</span>
  <span><x-icon name="globe" class="me-1 inline h-4 w-4 text-ink-400" /><b class="text-ink-800">{{ $kpi['countries'] }}</b> countries</span>
</p>

{{-- Things that need someone to act --}}
<div class="mt-4 space-y-2">
  @if ($d['teacherNoShow'])
    <x-notice tone="error" class="flex flex-wrap items-center gap-2"><x-icon name="circle-alert" class="h-4 w-4 shrink-0" /> {{ $d['teacherNoShow'] }} {{ $d['teacherNoShow'] === 1 ? 'class' : 'classes' }} where the teacher didn't join. <a class="font-medium underline" href="{{ $link(['outcome' => 'missed']) }}">See missed classes</a> to arrange make-ups.</x-notice>
  @endif
  @if ($d['not_recorded'])
    <x-notice tone="warn" class="flex flex-wrap items-center gap-2"><x-icon name="clipboard-check" class="h-4 w-4 shrink-0" /> {{ $d['not_recorded'] }} past {{ $d['not_recorded'] === 1 ? 'class has' : 'classes have' }} no attendance or length. <a class="font-medium underline" href="{{ $link(['outcome' => 'not_recorded']) }}">Record them</a> so the KPIs are complete.</x-notice>
  @endif
  @if ($noLink)
    <x-notice tone="warn" class="flex items-center gap-2"><x-icon name="video" class="h-4 w-4 shrink-0" /> {{ $noLink }} upcoming {{ $noLink === 1 ? 'class has' : 'classes have' }} no Meet link yet. Look for <span class="font-medium">“No link”</span> below.</x-notice>
  @endif
</div>

{{-- Charts --}}
@if ($sessions->isNotEmpty())
<div class="mt-6 grid items-start gap-6 lg:grid-cols-5">
  <div class="card rounded-2xl lg:col-span-3"><x-card-header title="Teaching load" subtitle="Hours per teacher: delivered, lost and still to come" />
    <div class="p-5">
      @php($labelsT = $chartTeachers->map(fn ($l) => $l['t']->name)->all())
      @php($R = \App\Support\ClassRecord::class)
      @php($sumH = fn ($l, $fn) => round($l['classes']->sum(fn ($c) => $fn($c, $outcomes[$c->id])) / 60, 1))
      @php($delivered = fn ($c, $o) => $R::group($o['key']) === 'held' ? min($R::deliveredMinutes($c) ?? $c->duration_min, $c->duration_min) : 0)
      @php($lost = fn ($c, $o) => match ($R::group($o['key'])) { 'missed', 'cancelled' => $c->duration_min, 'held' => $c->duration_min - min($R::deliveredMinutes($c) ?? $c->duration_min, $c->duration_min), default => 0 })
      @php($unrec = fn ($c, $o) => $R::group($o['key']) === 'not_recorded' ? $c->duration_min : 0)
      @php($ahead = fn ($c, $o) => $R::group($o['key']) === 'upcoming' ? $c->duration_min : 0)
      <x-chart type="bar" axis="y" :stacked="true" unit=" h" :height="max(160, count($labelsT) * 40 + 60)" :labels="$labelsT" label="Teaching hours per teacher by outcome"
        :series="[
          ['label' => 'Delivered', 'data' => $chartTeachers->map(fn ($l) => $sumH($l, $delivered))->all(), 'color' => '#1f8f4e'],
          ['label' => 'Lost (missed, cancelled, cut short)', 'data' => $chartTeachers->map(fn ($l) => $sumH($l, $lost))->all(), 'color' => '#b91c1c'],
          ['label' => 'Not recorded', 'data' => $chartTeachers->map(fn ($l) => $sumH($l, $unrec))->all(), 'color' => '#cfa83f'],
          ['label' => 'Upcoming', 'data' => $chartTeachers->map(fn ($l) => $sumH($l, $ahead))->all(), 'color' => '#2c3450'],
        ]" />
    </div>
  </div>
  <div class="card rounded-2xl lg:col-span-2"><x-card-header title="Where students join from" subtitle="Students in class this period" />
    <div class="p-5">
      <x-chart type="bar" axis="y" :height="max(160, $countryCounts->count() * 40 + 30)" label="Students by country"
        :labels="$countryCounts->keys()->map(fn ($c) => trim($G::flag($c) . ' ' . $c))->all()" :series="[['label' => 'Students', 'data' => $countryCounts->values()->all(), 'color' => '#2c3450']]" />
    </div>
  </div>
</div>
@endif

<div class="mt-6 space-y-4">
@if ($view === 'teacher')
  {{-- ── One lane per teacher ── --}}
  @forelse ($lanes as $l)
    @php($t = $l['t'])
    <section class="card overflow-hidden rounded-2xl" aria-labelledby="lane-{{ $t->id }}">
      <header class="flex flex-wrap items-center gap-4 border-b border-sand-100 bg-sand-50/60 px-5 py-4">
        <x-avatar :name="$t->name" class="h-10 w-10 text-sm" />
        <div class="min-w-0 flex-1">
          <h2 id="lane-{{ $t->id }}" class="font-semibold text-ink-900"><a href="/teachers/{{ $t->id }}" class="hover:text-brand-700">{{ $t->name }}</a></h2>
          <p class="mt-0.5 flex flex-wrap gap-1">
            @forelse ($l['courses'] as $cn)<x-badge tone="gray">{{ $cn }}</x-badge>@empty<span class="text-xs text-ink-400">No courses set</span>@endforelse
          </p>
        </div>
        @php($lk = $l['kpi'])
        @php($chip = fn ($pct) => $pct === null ? 'bg-sand-100 text-ink-400' : ($pct >= 90 ? 'bg-emerald-50 text-emerald-800' : ($pct >= 75 ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-700')))
        <dl class="grid w-full grid-cols-4 gap-1.5 text-center sm:w-auto" aria-label="{{ $t->name }}'s delivery this period">
          @foreach ([['Held', $lk['heldRate'], $lk['due'] ? "{$lk['held']}/{$lk['due']}" : '—'], ['On time', $lk['onTime'], $lk['onTimeD'] ? "{$lk['onTimeN']}/{$lk['onTimeD']}" : '—'], ['Attendance', $lk['attendance'], $lk['seatsMarked'] ? "{$lk['seatsCame']}/{$lk['seatsMarked']}" : '—'], ['Delivered', $lk['deliveryRate'], $lk['scheduled'] ? round($lk['delivered'] / 60, 1) . ' h' : '—']] as [$lbl, $pct, $of])
            <div class="min-w-20 rounded-lg px-2.5 py-1.5 {{ $chip($pct) }}">
              <dt class="text-[10px] font-semibold tracking-wide uppercase opacity-80">{{ $lbl }}</dt>
              <dd class="text-sm font-semibold tabular-nums">{{ $pct === null ? '—' : $pct . '%' }}</dd>
              <dd class="text-[10px] tabular-nums opacity-70">{{ $of }}</dd>
            </div>
          @endforeach
        </dl>
        <p class="w-full text-xs text-ink-500 sm:w-auto sm:text-end"><span class="font-semibold text-ink-900 tabular-nums">{{ $l['classes']->count() }}</span> classes · {{ round($l['minutes'] / 60, 1) }} h planned<br>{{ $l['students'] }} {{ $l['students'] === 1 ? 'student' : 'students' }}@if ($lk['teacherNoShow']) · <span class="font-medium text-red-700">{{ $lk['teacherNoShow'] }} no-show</span>@endif</p>
      </header>
      @if ($l['classes']->isEmpty())
        <p class="flex items-center gap-2 px-5 py-4 text-sm text-ink-500"><x-icon name="circle-check" class="h-4 w-4 text-emerald-600" /> No classes in this period. Free to take new students.</p>
      @else
        @foreach ($l['classes']->groupBy(fn ($c) => $c->start_at->copy()->setTimezone($tz)->format('Y-m-d')) as $day => $classes)
          <h3 class="border-b border-sand-100 bg-white px-5 pt-3 pb-1.5 text-xs font-semibold tracking-wide text-ink-500 uppercase">{{ \Carbon\Carbon::parse($day)->format('l j M') }}</h3>
          <ul class="divide-y divide-sand-100">
            @foreach ($classes as $c)
              @include('board.class-row', ['c' => $c, 'o' => $outcomes[$c->id]])
            @endforeach
          </ul>
        @endforeach
      @endif
    </section>
  @empty
    <div class="card rounded-2xl"><x-empty>No teachers match these filters.</x-empty></div>
  @endforelse
@else
  {{-- ── Students grouped by country, then state ── --}}
  @forelse ($byCountry as $country => $regions)
    @php($count = $regions->flatten(1)->count())
    <section class="card overflow-hidden rounded-2xl" aria-labelledby="c-{{ md5($country) }}">
      <header class="flex items-center gap-3 border-b border-sand-100 bg-sand-50/60 px-5 py-4">
        <span class="text-2xl leading-none" aria-hidden="true">{{ $G::flag($country) ?: '🌐' }}</span>
        <h2 id="c-{{ md5($country) }}" class="flex-1 font-semibold text-ink-900">{{ $country }}</h2>
        <span class="text-sm text-ink-500">{{ $count }} {{ $count === 1 ? 'student' : 'students' }} · {{ $regions->count() }} {{ $regions->count() === 1 ? 'state' : 'states' }}</span>
      </header>
      @foreach ($regions as $region => $people)
        <h3 class="flex items-center gap-1.5 border-b border-sand-100 px-5 pt-3 pb-1.5 text-xs font-semibold tracking-wide uppercase {{ $region === 'State not set' ? 'text-ink-400' : 'text-ink-500' }}"><x-icon name="map-pin" class="h-3.5 w-3.5" /> {{ $region }} <span class="font-normal normal-case">· {{ $people->count() }}</span></h3>
        <x-table table-class="table-fixed min-w-[52rem]">
          <colgroup><col class="w-[27%]"><col class="w-[35%]"><col class="w-[22%]"><col class="w-[16%]"></colgroup>
          <thead class="sr-only"><tr><th>Student</th><th>Teacher and course</th><th>Next class</th><th>Meet link</th></tr></thead>
          <tbody>
            @foreach ($people->sortBy(fn ($p) => $p['s']->name) as $p)
              @php($s = $p['s'])
              @php($next = $p['classes']->first(fn ($c) => $c->status === 'SCHEDULED' && $c->endAt()->isFuture()) ?? $p['classes']->first())
              <tr class="hover:bg-sand-50">
                <td class="td"><a href="/students/{{ $s->id }}" class="flex items-center gap-3"><x-avatar :name="$s->name" /><span><span class="block font-medium text-ink-900 hover:text-brand-700">{{ $s->name }}</span><span class="text-xs text-ink-500">{{ $F::tzLabel($s->timezone) }}</span></span></a></td>
                <td class="td text-sm">
                  @foreach ($p['classes']->unique(fn ($c) => $c->teacher_id . $c->course_id) as $c)<span class="block">{{ $c->course->name }} <span class="text-ink-500">· {{ $c->teacher->name }}</span></span>@endforeach
                  @php($marks = $p['classes']->map(fn ($c) => \App\Support\ClassRecord::student($c, $s->id, $tz)))
                  @php($came = $marks->whereIn('key', ['present', 'late'])->count())
                  @php($due = $marks->whereNotIn('key', ['pending', 'cancelled', 'unknown'])->count())
                  <span class="mt-1 flex items-center gap-2 text-xs text-ink-500">
                    <span class="flex gap-0.5" aria-hidden="true">@foreach ($p['classes'] as $i => $c)<span title="{{ $F::dt($c->start_at, $tz, 'D j M') }}: {{ $marks[$i]['label'] }}" class="h-2.5 w-2.5 rounded-sm {{ ['green' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'red' => 'bg-red-500', 'violet' => 'bg-violet-500', 'blue' => 'bg-sky-400'][$marks[$i]['tone']] ?? 'bg-sand-300' }}"></span>@endforeach</span>
                    {{ $due ? "Attended $came of $due" : $p['classes']->count() . ' ' . ($p['classes']->count() === 1 ? 'class' : 'classes') . ' this period' }}
                  </span>
                </td>
                <td class="td text-sm">
                  <span class="font-medium text-ink-900">{{ $F::dt($next->start_at, $tz, 'D g:i A') }}</span>
                  <span class="block text-xs text-ink-500">Their time: {{ $F::dt($next->start_at, $s->timezone, 'D g:i A') }}</span>
                </td>
                <td class="td text-end">@include('board.meet', ['c' => $next])</td>
              </tr>
            @endforeach
          </tbody>
        </x-table>
      @endforeach
    </section>
  @empty
    <div class="card rounded-2xl"><x-empty>No students have classes in this period{{ ($sp['q'] ?? '') || ($sp['country'] ?? '') ? ' for these filters' : '' }}.</x-empty></div>
  @endforelse
@endif

  {{-- ── Active students with nothing booked ── --}}
  @if ($unscheduled->isNotEmpty())
    <section class="card overflow-hidden rounded-2xl border-amber-200" aria-labelledby="unscheduled">
      <header class="flex items-center gap-3 border-b border-amber-100 bg-amber-50/70 px-5 py-4">
        <x-icon name="circle-alert" class="h-5 w-5 text-amber-600" />
        <div class="flex-1"><h2 id="unscheduled" class="font-semibold text-ink-900">Not scheduled in this period</h2><p class="text-sm text-ink-500">Active students with a teacher but no class booked.</p></div>
      </header>
      <ul class="divide-y divide-sand-100">
        @foreach ($unscheduled as $e)
          <li class="flex flex-wrap items-center gap-3 px-5 py-3">
            <x-avatar :name="$e->student->name" />
            <div class="min-w-0 flex-1">
              <a href="/students/{{ $e->student_id }}" class="font-medium text-ink-900 hover:text-brand-700">{{ $e->student->name }}</a>
              <p class="text-xs text-ink-500"><span aria-hidden="true" class="me-1">{{ $G::flag($e->student->country) }}</span>{{ $G::place($e->student->region, $e->student->country) ?: 'Location not set' }} · {{ $e->course->name }} with {{ $e->teacher->name }}</p>
            </div>
            <a href="/classes/new?enrollment={{ $e->id }}" class="btn btn-outline btn-sm"><x-icon name="calendar-days" /> Schedule</a>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
</div>
@endsection
