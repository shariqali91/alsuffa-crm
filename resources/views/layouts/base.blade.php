<!DOCTYPE html>
<html lang="{{ \App\Support\I18n::locale() }}" dir="{{ \App\Support\I18n::dir() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#252c41">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ isset($title) && $title ? "$title · Al-Suffa" : 'Al-Suffa Islamic Academy' }}</title>
  <meta name="description" content="Online Quran, Tajweed, Hifz, Arabic and Islamic Studies classes with qualified teachers.">
  <meta property="og:title" content="{{ $title ?? 'Al-Suffa Islamic Academy' }}">
  <meta property="og:image" content="{{ url('/og-image.png') }}">
  <link rel="icon" href="/icon.png" type="image/png">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png">
  <link rel="preload" href="/fonts/PlusJakartaSans-latin.woff2" as="font" type="font/woff2" crossorigin>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  @stack('head')
</head>
<body class="min-h-screen antialiased">
  {{-- Splash shown once per browser session while the site first loads. --}}
  <div id="app-splash" aria-hidden="true">
    <img src="/brand/logo-gold.png" alt="" width="160" height="137">
    <span class="app-splash-dots"><i></i><i></i><i></i></span>
  </div>
  <script>(function(){var el=document.getElementById("app-splash");if(!el)return;var hide=function(){el.setAttribute("data-state","done")};try{if(sessionStorage.getItem("alsuffa-splash")){hide();return}sessionStorage.setItem("alsuffa-splash","1")}catch(e){}var t0=Date.now();var done=function(){setTimeout(hide,Math.max(0,500-(Date.now()-t0)))};if(document.readyState==="complete")done();else window.addEventListener("load",done);setTimeout(hide,2500)})();</script>
  <div id="nav-progress" aria-hidden="true"></div>

  @yield('body')

  {{-- Toasts for action results that aren't shown next to their form --}}
  <div class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:end-6 sm:items-end" aria-live="polite">
    @if (session('ok'))
      <div data-toast class="pointer-events-auto rounded-xl bg-brand-800 px-4 py-3 text-sm text-white shadow-lg" role="status">{{ session('ok') }}</div>
    @endif
    @if (session('error') && !session('form'))
      <div data-toast class="pointer-events-auto rounded-xl bg-red-700 px-4 py-3 text-sm text-white shadow-lg" role="alert">{{ session('error') }}</div>
    @endif
  </div>
</body>
</html>
