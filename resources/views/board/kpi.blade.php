{{-- A delivery KPI: big percentage, what it's made of, and a bar coloured by how healthy it is. --}}
@php($tone = $pct === null ? 'gray' : ($pct >= ($good ?? 90) ? 'green' : ($pct >= ($ok ?? 75) ? 'amber' : 'red')))
@php($bar = ['green' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'red' => 'bg-red-500', 'gray' => 'bg-sand-300'][$tone])
@php($text = ['green' => 'text-emerald-700', 'amber' => 'text-amber-700', 'red' => 'text-red-700', 'gray' => 'text-ink-400'][$tone])
<div class="card rounded-2xl p-4 sm:p-5">
  <div class="flex items-center justify-between">
    <p class="text-xs font-medium tracking-wide text-ink-500 uppercase">{{ $label }}</p>
    <x-icon :name="$icon" class="h-4 w-4 text-brand-600" />
  </div>
  <p class="mt-2 font-display text-2xl font-semibold tabular-nums {{ $pct === null ? 'text-ink-300' : 'text-ink-900' }}">{{ $pct === null ? '—' : $pct . '%' }}</p>
  <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-sand-200"><div class="h-full rounded-full {{ $bar }}" style="width: {{ $pct ?? 0 }}%"></div></div>
  <p class="mt-2 text-xs {{ $pct === null ? 'text-ink-400' : 'text-ink-500' }}">{!! $sub !!}</p>
</div>
