{{-- Meet link for a class: open it, copy it, or a clear "No link" that leads to the class page to add one. --}}
@if ($c->meet_link)
  <span class="inline-flex items-center gap-1">
    <a href="{{ $c->meet_link }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" title="{{ $c->meet_link }}"><x-icon name="video" /> Open Meet</a>
    <button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $c->meet_link }}" aria-label="Copy Meet link for {{ $c->title }}">Copy</button>
  </span>
@elseif ($c->status === 'SCHEDULED')
  <a href="/classes/{{ $c->id }}" class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 ring-1 ring-amber-600/20 ring-inset hover:bg-amber-100"><x-icon name="circle-alert" class="h-3.5 w-3.5" /> No link · add</a>
@else
  <span class="text-xs text-ink-400">—</span>
@endif
