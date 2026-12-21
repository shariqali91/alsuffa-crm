@php($list = \App\Support\Widgets::upcoming($user, $take ?? 6))
<div class="card rounded-2xl">
  <x-card-header :title="\App\Support\I18n::t('upcomingClasses')"><a href="/classes" class="text-sm text-brand-700 hover:underline">All classes</a></x-card-header>
  @if ($list->isEmpty())
    <x-empty>No upcoming classes.</x-empty>
  @else
    <ul class="divide-y divide-sand-100">
      @foreach ($list as $s)
        @php($staff = $user->isStaff())
        @php($canJoin = !$user->isParent() && ($user->isTeacher() ? $s->teacher_id === $user->id : $user->isStudent()))
        <li class="flex items-center gap-4 px-5 py-3.5">
          <div class="w-16 shrink-0 text-center">
            <p class="text-[11px] text-ink-500 uppercase">{{ \App\Support\Fmt::dt($s->start_at, $user->timezone, 'D j') }}</p>
            <p class="font-display text-lg font-semibold text-brand-800">{{ \App\Support\Fmt::dt($s->start_at, $user->timezone, 'g:i') }}</p>
            <p class="text-[10px] text-ink-400 uppercase">{{ \App\Support\Fmt::dt($s->start_at, $user->timezone, 'A') }}</p>
          </div>
          <a href="/classes/{{ $s->id }}" class="min-w-0 flex-1">
            <p class="truncate font-medium text-ink-900 hover:text-brand-700">{{ $s->course->name }}</p>
            <p class="truncate text-sm text-ink-500">
              {{ $staff ? $s->students->pluck('name')->join(', ') : $s->teacher->name }} · {{ $s->duration_min }} min
              @if ($s->is_trial) <x-badge tone="violet" class="ms-1">Free trial</x-badge> @endif
              @if ($s->students->count() > 1) <x-badge tone="blue" class="ms-1">Group</x-badge> @endif
              @if ($s->is_makeup) <x-badge tone="violet" class="ms-1">Make-up</x-badge> @endif
            </p>
          </a>
          @if ($canJoin)<x-join-button :session="$s" />@endif
        </li>
      @endforeach
    </ul>
  @endif
</div>
