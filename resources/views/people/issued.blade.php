@extends('layouts.app', ['title' => 'Sign-in details'])
@php($roleLabel = \App\Support\Fmt::label($person->role))
@php($first = $person->firstName() ?: $person->name)
@php($host = preg_replace('#^https?://#', '', rtrim($loginUrl, '/')))
@php($must = $c['mustChange'] ?? true)
@php($pwLabel = $must ? 'Temporary password' : 'Password')
@php($message = "Assalamu alaikum $first,\n\n" . ($c['kind'] === 'reset' ? "Your $academy password has been changed." : "Your $academy account is ready.") . "\n\nSign in at: $loginUrl\nEmail: {$c['email']}\n$pwLabel: {$c['password']}\n\n" . ($must ? "You'll be asked to choose your own password when you sign in. " : '') . 'JazakAllah khair.')
@php($child = $person->role === 'PARENT' ? \App\Models\StudentProfile::where('parent_id', $person->id)->value('user_id') : null)
@php($phone = preg_replace('/\D+/', '', (string) ($person->phone ?: $person->studentProfile?->guardian_phone)))
@php($wa = 'https://wa.me/' . $phone . '?text=' . rawurlencode($message))
@php($profileUrl = $person->role === 'TEACHER' ? "/teachers/{$person->id}" : ($person->role === 'STUDENT' ? "/students/{$person->id}" : ($child ? "/students/$child" : '/students')))
@section('content')
<div class="mx-auto max-w-2xl">
  <div class="card overflow-hidden rounded-2xl">
    <div class="pattern-bg bg-brand-900 px-6 py-7 text-white sm:px-8">
      <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gold-400 text-brand-900"><x-icon name="check" class="h-6 w-6" /></span>
      <h1 class="mt-4 font-display text-2xl font-semibold">{{ $c['kind'] === 'reset' ? "New password for $person->name" : "$person->name's account is ready" }}</h1>
      <p class="mt-1 text-brand-100">{{ $roleLabel }} · {{ \App\Support\Geo::flag($person->country) }} {{ \App\Support\Geo::place($person->region, $person->country) }}</p>
    </div>

    <div class="space-y-5 p-6 sm:p-8">
      <p class="text-sm text-ink-700">Share these details with {{ $first }}{{ $person->role === 'STUDENT' && $person->studentProfile?->guardian_name ? ' or ' . $person->studentProfile->guardian_name : '' }}. {{ $must ? "They'll set their own password the first time they sign in." : 'They can keep using this password.' }}</p>

      <dl class="divide-y divide-sand-200 overflow-hidden rounded-xl border border-sand-200 bg-sand-50">
        @foreach ([['Sign-in page', $host, $loginUrl], ['Email', $c['email'], $c['email']], [$pwLabel, $c['password'], $c['password']]] as [$k, $shown, $copy])
          <div class="flex items-center gap-3 px-4 py-3">
            <dt class="w-36 shrink-0 text-xs font-medium tracking-wide text-ink-500 uppercase">{{ $k }}</dt>
            <dd class="min-w-0 flex-1 truncate font-mono text-sm text-ink-900 {{ $k === $pwLabel ? 'text-base font-semibold tracking-wide' : '' }}">{{ $shown }}</dd>
            <button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $copy }}" aria-label="Copy {{ strtolower($k) }}">Copy</button>
          </div>
        @endforeach
      </dl>

      <div class="flex flex-wrap gap-2">
        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-wa"><x-icon name="message-circle" /> Send on WhatsApp</a>
        <button type="button" class="btn btn-outline" data-copy="{{ $message }}"><x-icon name="copy" /> Copy message</button>
      </div>
      @unless ($phone)<p class="text-xs text-ink-500">No phone number on file. WhatsApp will ask you to pick the contact.</p>@endunless

      <x-notice tone="warn" class="flex gap-2"><x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0" /> <span>This password is shown only on this screen. It isn't stored anywhere you can read it again. If it gets lost, use <span class="font-medium">Change password</span> on {{ $person->role === 'PARENT' ? "their child's" : $first . "'s" }} page.</span></x-notice>
    </div>
  </div>

  <div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ $profileUrl }}" class="btn btn-outline"><x-icon name="user" /> {{ $person->role === 'PARENT' ? "Back to the child's page" : "Open $first's page" }}</a>
    @if (in_array($person->role, ['STUDENT', 'TEACHER'], true))<a href="/people/new?role={{ $person->role }}" class="btn btn-outline"><x-icon name="user-plus" /> Add another {{ strtolower($roleLabel) }}</a>@endif
    <a href="/board" class="btn btn-ghost"><x-icon name="kanban" /> Class board</a>
  </div>
</div>
@endsection
