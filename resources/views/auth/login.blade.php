@extends('layouts.base', ['title' => 'Sign in'])
@php($a = \App\Support\Settings::get('academy'))
@php($wa = preg_replace('/\D+/', '', (string) ($a['phone'] ?? '')))
@php($trialUrl = rtrim($a['website'] ?? 'https://alsuffaislamic.com', '/') . '/free-trial')
@php($demo = env('SHOW_DEMO_LOGINS', false) === true || env('SHOW_DEMO_LOGINS') === 'true')
{{-- One sign-in for everyone. The role tabs only tailor the help text and links; the account itself decides where you land. --}}
@php($roles = [
  'student' => ['Student', 'book-open', 'Use the email and password the academy sent you.', $demo ? ['student@alsuffa.academy', 'Student@123'] : null],
  'parent' => ['Parent', 'users', 'Use the parent email you gave when enrolling your child.', $demo ? ['parent@alsuffa.academy', 'Parent@123'] : null],
  'teacher' => ['Teacher', 'graduation-cap', 'Use the teacher account the academy created for you.', $demo ? ['qari.abdullah@alsuffa.academy', 'Teacher@123'] : null],
  'staff' => ['Office staff', 'shield-check', 'Sign in with your academy office account.', $demo ? ['admin@alsuffa.academy', 'Admin@123'] : null],
])
@section('body')
<div class="min-h-screen bg-sand-50">
  <div class="pattern-bg bg-brand-900 px-4 pt-10 pb-32 text-center">
    <x-logo variant="gold" class="mx-auto h-20 w-auto sm:h-24" eager />
    <h1 class="mt-4 font-display text-2xl font-semibold text-white sm:text-3xl">{{ $a['name'] ?? 'Al-Suffa Islamic Academy' }}</h1>
  </div>

  <main class="relative mx-auto -mt-24 max-w-md px-4 pb-12"
    x-data="{ role: localStorage.getItem('loginRole') || 'student', roles: @js($roles) }"
    x-init="if (!roles[role]) role = 'student'; $watch('role', v => localStorage.setItem('loginRole', v))">
    <div class="card rounded-2xl p-6 shadow-lg sm:p-8">
      <h2 class="text-center font-display text-xl font-semibold text-ink-900">Sign in</h2>

      {{-- Who is signing in --}}
      <div class="mt-5 grid grid-cols-3 gap-1 rounded-xl bg-sand-100 p-1" role="tablist" aria-label="I am a">
        @foreach (['student', 'parent', 'teacher'] as $k)
          <button type="button" role="tab" @click="role = '{{ $k }}'" :aria-selected="role === '{{ $k }}'"
            class="flex flex-col items-center gap-1 rounded-lg px-2 py-2.5 text-sm font-medium transition"
            :class="role === '{{ $k }}' ? 'bg-white text-brand-900 shadow-sm ring-1 ring-sand-200' : 'text-ink-500 hover:text-ink-800'">
            <x-icon :name="$roles[$k][1]" class="h-5 w-5" /> {{ $roles[$k][0] }}
          </button>
        @endforeach
      </div>
      <p x-show="role === 'staff'" x-cloak class="mt-3 flex items-center justify-center gap-1.5 text-sm font-medium text-brand-900"><x-icon name="shield-check" class="h-4 w-4" /> Office staff</p>
      <p class="mt-3 text-center text-sm text-ink-500" x-text="roles[role][2]">{{ $roles['student'][2] }}</p>

      @if ($applied)
        <x-notice tone="success" class="mt-5">Application received, JazakAllah khair. You can sign in to check its status.</x-notice>
      @endif
      @if (session('error') && !session('form'))
        <x-notice tone="error" class="mt-5">{{ session('error') }}</x-notice>
      @endif

      <x-form action="/login" id="login" class="mt-5 space-y-4" data-login>
        <input type="hidden" name="callbackUrl" value="{{ old('callbackUrl', $callbackUrl) }}">
        <x-field label="Email"><input class="field py-2.5" name="email" type="email" autocomplete="username" inputmode="email" value="{{ old('email') }}" required autofocus></x-field>
        <x-field label="Password"><input class="field py-2.5" name="password" type="password" autocomplete="current-password" required></x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5" x-text="role === 'staff' ? 'Sign in' : 'Sign in as ' + roles[role][0].toLowerCase()">Sign in</button>
        @if ($demo)
          <button type="button" x-show="roles[role][3]" class="w-full text-center text-xs text-ink-400 hover:text-ink-700"
            @click="const f = $root.querySelector('[data-login]'); f.email.value = roles[role][3][0]; f.password.value = roles[role][3][1]; f.password.focus()">Demo: fill the <span x-text="roles[role][0].toLowerCase()"></span> account</button>
        @endif
      </x-form>

      @if (config('services.google.client_id'))
        <div class="my-5 flex items-center gap-3 text-xs text-ink-400"><span class="h-px flex-1 bg-sand-200"></span>or<span class="h-px flex-1 bg-sand-200"></span></div>
        <a href="/auth/google" class="flex w-full items-center justify-center gap-3 rounded-lg border border-sand-300 bg-white px-4 py-2.5 text-sm font-medium text-ink-800 hover:bg-sand-50">
          <svg viewBox="0 0 48 48" class="h-5 w-5" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2c-2 1.5-4.5 2.4-7.2 2.4-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
          Sign in with Google
        </a>
      @endif

      <p class="mt-5 text-center text-sm text-ink-500">
        Forgot your password?
        @if ($wa)<a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Assalamu alaikum, I need my sign-in details for ' . ($a['name'] ?? 'the academy') . '.') }}" target="_blank" rel="noopener" class="font-medium text-brand-700 hover:underline">WhatsApp the office</a>
        @elseif (!empty($a['email']))<a href="mailto:{{ $a['email'] }}" class="font-medium text-brand-700 hover:underline">Email the office</a>
        @else Ask the academy office.@endif
      </p>
    </div>

    {{-- The next step for someone without an account, matched to who they are --}}
    <div class="mt-5 rounded-xl border border-sand-200 bg-white px-5 py-4 text-center text-sm">
      <p x-show="role === 'student' || role === 'parent'">New to the academy? <a href="{{ $trialUrl }}" class="font-semibold text-brand-700 hover:underline">Book a free trial class</a></p>
      <p x-show="role === 'teacher'" x-cloak>Want to teach with us? <a href="/teach" class="font-semibold text-brand-700 hover:underline">Apply to teach</a></p>
      <p x-show="role === 'staff'" x-cloak><button type="button" @click="role = 'student'" class="font-medium text-brand-700 hover:underline">Back to student sign-in</button></p>
    </div>

    <p class="mt-6 text-center text-xs text-ink-400">
      © {{ \App\Support\Fmt::copyrightYear() }} {{ $a['name'] ?? 'Al-Suffa Islamic Academy' }} · <a href="/privacy" class="hover:text-ink-700">Privacy</a>
      <span x-show="role !== 'staff'"> · <button type="button" @click="role = 'staff'" class="hover:text-ink-700">Office staff</button></span>
    </p>
  </main>
</div>
@endsection
