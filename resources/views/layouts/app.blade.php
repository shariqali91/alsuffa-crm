@extends('layouts.base')
@section('body')
@php($nav = \App\Support\Nav::items(auth()->user()))
@php($unread = \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count())
<div class="min-h-screen lg:ps-64" x-data="{ open: false }" @keydown.escape.window="open = false">
  @php($sidebar = view('layouts.sidebar', ['nav' => $nav])->render())
  <aside class="fixed inset-y-0 start-0 z-30 hidden w-64 lg:block">{!! $sidebar !!}</aside>
  <div class="fixed inset-0 z-40 lg:hidden" x-show="open" x-cloak>
    <div class="absolute inset-0 bg-black/40" @click="open = false"></div>
    <aside class="absolute inset-y-0 start-0 w-72 shadow-xl" role="dialog" aria-modal="true" aria-label="Menu">{!! $sidebar !!}</aside>
  </div>
  <header class="no-print sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-sand-200 bg-white/85 px-4 backdrop-blur sm:px-6">
    <button type="button" class="rounded-lg p-1.5 text-ink-700 hover:bg-sand-100 lg:hidden" @click="open = !open" aria-label="Open menu"><x-icon name="menu" class="h-5 w-5" /></button>
    <div class="flex-1"></div>
    <form method="POST" action="/locale" class="flex overflow-hidden rounded-lg border border-sand-200 text-xs">
      @csrf
      @foreach (['en' => 'EN', 'ur' => 'اردو'] as $l => $lbl)
        <button name="locale" value="{{ $l }}" class="{{ \App\Support\I18n::locale() === $l ? 'bg-brand-700 px-2 py-1 text-white' : 'px-2 py-1 text-ink-700 hover:bg-sand-100' }}">{{ $lbl }}</button>
      @endforeach
    </form>
    <a href="/notifications" class="relative rounded-lg p-2 text-ink-700 hover:bg-sand-100" aria-label="{{ \App\Support\I18n::t('notifications') }}">
      <x-icon name="bell" class="h-5 w-5" />
      @if ($unread > 0 && !request()->is('notifications'))
        <span class="absolute -end-0.5 -top-0.5 min-w-4 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4 font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
      @endif
    </a>
  </header>
  <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-8">@yield('content')</main>
</div>
@endsection
