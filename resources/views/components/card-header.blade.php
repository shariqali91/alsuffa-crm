@props(['title', 'subtitle' => null])
<div class="flex items-start justify-between gap-3 border-b border-sand-100 px-5 py-4">
  <div>
    <h2 class="font-semibold text-ink-900">{{ $title }}</h2>
    @if ($subtitle)<p class="mt-0.5 text-sm text-ink-500">{{ $subtitle }}</p>@endif
  </div>
  {{ $slot }}
</div>
