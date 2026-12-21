@extends('layouts.base')
@section('body')
<header class="pattern-bg bg-brand-900">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
    <a href="/" class="flex items-center"><x-logo variant="gold" class="h-14 w-auto" eager /></a>
    <nav class="flex items-center gap-2 text-sm">
      @auth
        <a href="/dashboard" class="btn btn-gold">Dashboard</a>
      @else
        <a href="/login" class="rounded-lg px-3 py-2 text-brand-100 hover:text-white">Sign in</a>
        <a href="{{ rtrim($a['website'] ?? 'https://alsuffaislamic.com', '/') }}/free-trial" class="btn btn-gold">Book a free trial</a>
      @endauth
    </nav>
  </div>
</header>
@yield('content')
<footer class="mt-16 bg-brand-900 text-brand-100">
  @php($a = \App\Support\Settings::get('academy'))
  <div class="mx-auto grid max-w-6xl gap-6 px-4 py-10 text-sm sm:grid-cols-3 sm:px-6">
    <div>
      <x-logo variant="gold" class="h-16 w-auto" />
      <p class="mt-3 text-brand-200">{{ $a['tagline'] }}</p>
    </div>
    <div class="space-y-2">
      <p class="font-semibold text-white">Contact</p>
      <p><a class="hover:text-white" href="mailto:{{ $a['email'] }}">{{ $a['email'] }}</a></p>
      <p><a class="hover:text-white" href="https://wa.me/{{ preg_replace('/\D/', '', $a['phone']) }}" target="_blank" rel="noopener">WhatsApp {{ $a['phone'] }}</a></p>
      <p>{{ $a['address'] }}</p>
    </div>
    <div class="space-y-2">
      <p class="font-semibold text-white">Academy</p>
      <p><a class="hover:text-white" href="{{ rtrim($a['website'] ?? 'https://alsuffaislamic.com', '/') }}/free-trial">Book a free trial</a></p>
      <p><a class="hover:text-white" href="/enroll/teacher">Teach with us</a></p>
      <p><a class="hover:text-white" href="/privacy">Privacy</a></p>
      <p><a class="hover:text-white" href="{{ $a['website'] }}" rel="noopener">{{ preg_replace('#^https?://#', '', $a['website']) }}</a></p>
    </div>
  </div>
  <p class="border-t border-white/10 py-4 text-center text-xs text-brand-300">© {{ \App\Support\Fmt::copyrightYear() }} {{ $a['name'] }}</p>
</footer>
@endsection
