{{--
  One class on the board. Reads left to right: when → what happened → who was there → how much was delivered.
  $c: the class · $o: its outcome from ClassRecord::outcome · $tz: the admin's time zone
--}}
@php($F = \App\Support\Fmt::class)
@php($G = \App\Support\Geo::class)
@php($R = \App\Support\ClassRecord::class)
@php($DOT = ['green' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'red' => 'bg-red-500', 'violet' => 'bg-violet-500', 'blue' => 'bg-sky-500', 'gray' => 'bg-ink-400/50'])
@php($RING = ['green' => 'ring-emerald-500', 'amber' => 'ring-amber-500', 'red' => 'ring-red-500', 'violet' => 'ring-violet-500', 'blue' => 'ring-sky-400', 'gray' => 'ring-sand-300'])
{{-- Titles are often "Course — Student"; only show what the course name and student chips don't already say. --}}
@php($extra = trim(preg_replace('/^' . preg_quote($c->course->name, '/') . '\s*[—–-]?\s*/u', '', preg_replace('/^Make-up:\s*/u', '', (string) $c->title))))
@php($extra = $c->students->contains(fn ($s) => $s->name === $extra) ? '' : $extra)
@php($adminDay = $c->start_at->copy()->setTimezone($tz)->format('Y-m-d'))
@php($cancelled = $o['key'] === 'cancelled')
@php($past = in_array(\App\Support\ClassRecord::group($o['key']), ['held', 'missed', 'not_recorded'], true))
@php($teacher = $R::teacher($c, $tz))
@php($mins = $R::deliveredMinutes($c))
<li class="grid gap-x-5 gap-y-3 px-5 py-4 sm:grid-cols-[6rem_minmax(0,1fr)_11rem] {{ $cancelled ? 'bg-sand-50/70' : '' }}">
  {{-- When --}}
  <div class="flex items-baseline gap-2 sm:block">
    <p class="font-semibold tabular-nums {{ $cancelled ? 'text-ink-400 line-through decoration-ink-300' : 'text-ink-900' }}">{{ $F::dt($c->start_at, $tz, 'g:i A') }}</p>
    <p class="text-xs text-ink-500">{{ $c->duration_min }} min planned</p>
  </div>

  <div class="min-w-0">
    {{-- What happened --}}
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
      <a href="/classes/{{ $c->id }}" class="font-medium {{ $cancelled ? 'text-ink-500' : 'text-ink-900' }} hover:text-brand-700">{{ $c->course->name }}</a>
      @if ($extra !== '')<span class="truncate text-sm text-ink-500">· {{ $extra }}</span>@endif
      @if ($c->is_trial)<x-badge tone="violet">Free trial</x-badge>@endif
      @if ($c->is_makeup)<x-badge tone="violet">Make-up</x-badge>@endif
      <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ \App\Support\Ui::tone($o['tone']) }}">
        <span class="h-1.5 w-1.5 rounded-full {{ $DOT[$o['tone']] }} {{ $o['key'] === 'live' ? 'animate-pulse' : '' }}"></span>{{ $o['label'] }}
      </span>
    </div>
    @if ($o['reason'])
      <p class="mt-1 flex items-start gap-1.5 text-sm {{ in_array($o['tone'], ['red', 'amber'], true) ? 'text-ink-700' : 'text-ink-500' }}">
        <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-ink-400" /><span>{{ $cancelled ? 'Reason: ' : '' }}{{ $o['reason'] }}</span>
      </p>
    @endif

    {{-- Who was there --}}
    @unless ($cancelled)
    <ul class="mt-2.5 flex flex-wrap gap-2" aria-label="Who joined">
      <li class="inline-flex items-center gap-2 rounded-xl border border-sand-200 bg-sand-50 py-1 ps-1.5 pe-3">
        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white ring-2 {{ $RING[$teacher['tone']] }}"><x-icon name="graduation-cap" class="h-3.5 w-3.5 text-brand-700" /></span>
        <span class="leading-tight">
          <span class="block text-xs font-medium text-ink-500">Teacher</span>
          <span class="flex items-center gap-1.5 text-sm text-ink-900"><span class="h-1.5 w-1.5 rounded-full {{ $DOT[$teacher['tone']] }}"></span>{{ $teacher['label'] }}@if ($teacher['detail'])<span class="text-xs text-ink-500">· {{ $teacher['detail'] }}</span>@endif</span>
        </span>
      </li>
      @forelse ($c->students as $s)
        @php($st = $R::student($c, $s->id, $tz))
        <li class="inline-flex items-center gap-2 rounded-xl border border-sand-200 bg-white py-1 ps-1 pe-3">
          <span class="relative">
            <x-avatar :name="$s->name" class="h-7 w-7 text-[11px] ring-2 {{ $RING[$st['tone']] }}" />
            <span class="absolute -end-0.5 -bottom-0.5 h-2.5 w-2.5 rounded-full border-2 border-white {{ $DOT[$st['tone']] }}" aria-hidden="true"></span>
          </span>
          <span class="leading-tight">
            <span class="flex flex-wrap items-baseline gap-x-1.5">
              <a href="/students/{{ $s->id }}" class="text-sm font-medium text-ink-900 hover:text-brand-700">{{ $s->name }}</a>
              <span class="text-xs font-medium {{ ['green' => 'text-emerald-700', 'amber' => 'text-amber-700', 'red' => 'text-red-700', 'violet' => 'text-violet-700'][$st['tone']] ?? 'text-ink-400' }}">{{ $st['label'] }}@if ($st['detail']) <span class="font-normal text-ink-500">· {{ $st['detail'] }}</span>@endif</span>
            </span>
            <span class="block text-xs text-ink-500"><span aria-hidden="true" class="me-1">{{ $G::flag($s->country) }}</span>{{ $G::place($s->region, $s->country) ?: 'Location not set' }}@if ($s->timezone && $s->timezone !== $tz)@php($local = $c->start_at->copy()->setTimezone($s->timezone)) · {{ $local->format($local->format('Y-m-d') === $adminDay ? 'g:i A' : 'D g:i A') }} their time @endif</span>
          </span>
        </li>
      @empty
        <li class="self-center text-sm text-ink-400">No students added</li>
      @endforelse
    </ul>
    @endunless
  </div>

  {{-- How much was delivered, and the next action --}}
  <div class="space-y-2 sm:text-end">
    @if ($past && !$cancelled)
      @php($pct = $mins !== null && $c->duration_min ? min(100, (int) round($mins / $c->duration_min * 100)) : null)
      <div>
        <p class="text-sm tabular-nums">
          @if ($mins !== null)<span class="font-semibold text-ink-900">{{ $mins }}</span><span class="text-ink-500"> / {{ $c->duration_min }} min</span>
          @else<span class="text-ink-400">Length not recorded</span>@endif
        </p>
        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-sand-200 sm:ms-auto sm:w-36" role="meter" aria-label="Minutes delivered" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct ?? 0 }}">
          <div class="h-full rounded-full {{ $pct === null ? '' : ($pct >= 80 ? 'bg-emerald-500' : ($pct > 0 ? 'bg-amber-500' : 'bg-red-500')) }}" style="width: {{ $pct ?? 0 }}%"></div>
        </div>
      </div>
      @if ($o['key'] === 'not_recorded')
        <a href="/classes/{{ $c->id }}#record" class="btn btn-outline btn-sm"><x-icon name="clipboard-check" /> Record class</a>
      @else
        <a href="/classes/{{ $c->id }}#record" class="text-xs font-medium text-brand-700 hover:underline">View record</a>
      @endif
    @elseif ($cancelled)
      <a href="/classes/{{ $c->id }}" class="text-xs font-medium text-brand-700 hover:underline">Details & make-up</a>
    @else
      @include('board.meet', ['c' => $c])
    @endif
  </div>
</li>
