@props(['label', 'value', 'hint' => null, 'icon' => null])
<div class="card rounded-2xl p-4 sm:p-5">
  <div class="flex items-center justify-between">
    <p class="text-xs font-medium tracking-wide text-ink-500 uppercase">{{ $label }}</p>
    @if ($icon)<span class="text-brand-600"><x-icon :name="$icon" /></span>@endif
  </div>
  <p class="mt-2 font-display text-2xl font-semibold text-ink-900 tabular-nums">{!! $value !!}</p>
  @if ($hint)<p class="mt-1 text-xs text-ink-500">{!! $hint !!}</p>@endif
</div>
