@extends('layouts.app', ['title' => 'My profile'])
@php($O = fn ($n, $d) => \App\Support\Ui::old('profile', $n, $d))
@section('content')
<div class="mx-auto max-w-3xl">
  <x-page-header title="My profile" :subtitle="\App\Support\Fmt::label($u->role) . ' · member since ' . \App\Support\Fmt::date($u->created_at, $u->timezone)" />
  @if ($u->must_change_password)
    <div id="set-password" class="card mb-6 overflow-hidden rounded-2xl border-gold-400">
      <div class="flex items-start gap-3 bg-gold-200/40 px-5 py-4">
        <x-icon name="key-round" class="mt-0.5 h-5 w-5 shrink-0 text-gold-600" />
        <div><h2 class="font-semibold text-ink-900">Choose your own password</h2><p class="mt-0.5 text-sm text-ink-700">You signed in with a temporary password from the academy. Set a new one to continue.</p></div>
      </div>
      <x-form action="/profile/password" id="password" class="grid gap-4 p-5 sm:grid-cols-2">
        <x-field label="Temporary password"><input class="field" name="current" type="password" autocomplete="current-password" required></x-field>
        <x-field label="New password" hint="At least 8 characters"><input class="field" name="next" type="password" autocomplete="new-password" minlength="8" required autofocus></x-field>
        <div class="sm:col-span-2"><x-submit>Save and continue</x-submit></div>
      </x-form>
    </div>
  @endif
  <div class="space-y-6">
    <div class="card rounded-2xl">
      <x-card-header title="Details" subtitle="Class times are shown in your time zone." />
      <x-form action="/profile" id="profile" class="grid gap-4 p-5 sm:grid-cols-2">
        <x-field label="Name"><input class="field" name="name" value="{{ $O('name', $u->name) }}" required></x-field>
        <x-field label="Email" :hint="$u->google_id ? 'Linked to Google sign-in' : null"><input class="field" value="{{ $u->email }}" disabled></x-field>
        <x-field label="Phone / WhatsApp"><input class="field" name="phone" value="{{ $O('phone', $u->phone) }}"></x-field>
        <x-field label="Country"><input class="field" name="country" value="{{ $O('country', $u->country) }}"></x-field>
        <x-field label="State / province"><input class="field" name="region" value="{{ $O('region', $u->region) }}" autocomplete="address-level1"></x-field>
        <x-field label="Time zone">@include('partials.timezone-select', ['value' => $O('timezone', $u->timezone)])</x-field>
        <div class="sm:col-span-2"><x-submit>Save</x-submit></div>
      </x-form>
    </div>
    @unless ($u->must_change_password)
    <div class="card rounded-2xl">
      <x-card-header title="Password" :subtitle="$u->password ? null : 'You sign in with Google. You can also set a password.'" />
      <x-form action="/profile/password" id="password" class="grid gap-4 p-5 sm:grid-cols-2">
        @if ($u->password)<x-field label="Current password"><input class="field" name="current" type="password" autocomplete="current-password" required></x-field>@endif
        <x-field label="New password" hint="At least 8 characters"><input class="field" name="next" type="password" autocomplete="new-password" minlength="8" required></x-field>
        <div class="sm:col-span-2"><x-submit variant="secondary">Change password</x-submit></div>
      </x-form>
    </div>
    @endunless
  </div>
</div>
@endsection
