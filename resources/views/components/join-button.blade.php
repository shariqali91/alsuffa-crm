@props(['session', 'label' => null, 'locked' => null])
<span data-join data-start="{{ $session->start_at->toIso8601ZuluString() }}" data-duration="{{ $session->duration_min }}" class="shrink-0">
  <a data-open href="/classes/{{ $session->id }}/join" class="btn btn-gold btn-sm hidden"><x-icon name="video" /> {{ $label ?? \App\Support\I18n::t('joinClass') }}</a>
  <span data-locked class="text-xs text-ink-400" title="{{ $locked ?? \App\Support\I18n::t('opensAt') }}">{{ $locked ?? \App\Support\I18n::t('opensAt') }}</span>
</span>
