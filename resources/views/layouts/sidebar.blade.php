@php($path = '/' . ltrim(request()->path(), '/'))
<div class="flex h-full flex-col bg-brand-900 text-brand-50">
  <a href="/dashboard" class="pattern-bg flex items-center justify-center border-b border-white/10 px-5 py-5"><x-logo variant="gold" class="h-20 w-auto" eager /></a>
  <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4">
    @foreach ($nav as $n)
      @php($active = $path === $n['href'] || ($n['href'] !== '/dashboard' && str_starts_with($path, $n['href'] . '/')))
      <a href="{{ $n['href'] }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors {{ $active ? 'bg-white/10 font-medium text-white' : 'text-brand-100/80 hover:bg-white/5 hover:text-white' }}" @if($active) aria-current="page" @endif>
        <x-icon :name="$n['icon']" class="h-4 w-4 {{ $active ? 'text-gold-300' : 'text-brand-300' }}" />
        <span class="flex-1">{{ $n['label'] }}</span>
        @if (!empty($n['badge']))<span class="rounded-full bg-gold-400 px-1.5 text-[11px] font-semibold text-brand-900">{{ $n['badge'] }}</span>@endif
      </a>
    @endforeach
  </nav>
  <div class="border-t border-white/10 p-4">
    <p class="truncate text-sm font-medium text-white">{{ auth()->user()->name ?? auth()->user()->email }}</p>
    <p class="text-xs text-brand-200">{{ \App\Support\Fmt::label(auth()->user()->role) }}</p>
    <form action="/logout" method="POST">@csrf
      <button class="mt-3 flex items-center gap-2 text-xs text-brand-200 hover:text-white"><x-icon name="log-out" class="h-3.5 w-3.5" /> {{ \App\Support\I18n::t('signOut') }}</button>
    </form>
  </div>
</div>
