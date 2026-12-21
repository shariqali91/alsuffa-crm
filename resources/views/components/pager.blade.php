@props(['page', 'pages', 'params' => []])
@if ($pages > 1)
@php($q = fn ($p) => '?' . http_build_query(array_filter($params + ['page' => $p], fn ($v) => $v !== null && $v !== '')))
<div class="flex items-center justify-between px-5 py-3 text-sm text-ink-500">
  <span>Page {{ $page }} of {{ $pages }}</span>
  <div class="flex gap-2">
    @if ($page > 1)<a class="rounded-lg border border-sand-300 px-3 py-1 hover:bg-sand-50" href="{{ $q($page - 1) }}">Previous</a>@endif
    @if ($page < $pages)<a class="rounded-lg border border-sand-300 px-3 py-1 hover:bg-sand-50" href="{{ $q($page + 1) }}">Next</a>@endif
  </div>
</div>
@endif
