@props(['label', 'hint' => null, 'optional' => false])
<label {{ $attributes->merge(['class' => 'block space-y-1.5']) }}>
  <span class="label">{{ $label }}@if ($optional) <span class="font-normal text-ink-400">(optional)</span>@endif</span>
  {{ $slot }}
  @if ($hint)<span class="block text-xs text-ink-500">{{ $hint }}</span>@endif
</label>
