@extends('layouts.base')
@section('body')
<div class="min-h-screen bg-sand-50">
  <div class="pattern-bg relative bg-brand-900 pt-24 pb-28">
    <header class="absolute inset-x-0 top-0 z-10">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6">
        <a href="/" aria-label="Al-Suffa Islamic Academy home"><x-logo variant="gold" class="h-16 w-auto sm:h-20" eager /></a>
        <nav class="flex items-center gap-2">
          <a href="/enroll/teacher" class="hidden px-3 py-2 text-sm text-brand-100 hover:text-white sm:block">Teach with us</a>
          <a href="/login" class="btn border border-white/30 bg-white/10 text-white hover:bg-white/20">Sign in</a>
        </nav>
      </div>
    </header>
    <div class="mx-auto max-w-3xl px-4 text-center">
      <h1 class="font-display text-3xl font-semibold text-white sm:text-4xl">{{ $heading }}</h1>
      @if (!empty($subheading))<p class="mt-3 text-brand-100">{{ $subheading }}</p>@endif
    </div>
  </div>
  <div class="relative mx-auto -mt-20 px-4 pb-16 {{ !empty($wide) ? 'max-w-3xl' : 'max-w-md' }}">@yield('content')</div>
</div>
@endsection
