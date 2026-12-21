@extends('layouts.auth', ['title' => 'Install', 'heading' => $installed ? 'Update the academy app' : 'Set up the academy app'])
@section('content')
<div class="card rounded-2xl space-y-4 p-6">
  <ul class="space-y-1.5 text-sm">
    @foreach ($checks as [$label, $ok, $detail])
      <li class="flex items-start gap-2">@if ($ok)<x-icon name="circle-check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />@else<x-icon name="circle-x" class="mt-0.5 h-4 w-4 shrink-0 text-red-600" />@endif<span class="{{ $ok ? 'text-ink-700' : 'font-medium text-red-700' }}">{{ $label }} {{ $detail ? "($detail)" : '' }}</span></li>
    @endforeach
  </ul>
  @foreach ($log as $l)<x-notice :tone="str_starts_with($l, 'Error') ? 'error' : 'success'"><pre class="text-xs whitespace-pre-wrap">{{ $l }}</pre></x-notice>@endforeach
  @if ($installed)
    <p class="text-sm text-ink-700">The app is installed. Press the button after uploading a new version, to apply database updates and refresh caches.</p>
    <form method="POST" action="/install?key={{ urlencode($key) }}">@csrf<button class="btn btn-primary w-full">Run updates</button></form>
    <a href="/login" class="block text-center text-sm text-brand-700 hover:underline">Go to sign in</a>
  @else
    <p class="text-sm text-ink-700">Creates the database tables, the courses with fee plans in every currency, and the super admin account. Use a strong password.</p>
    <form method="POST" action="/install?key={{ urlencode($key) }}" class="space-y-3">@csrf
      <x-field label="Name shown to teachers and families"><input name="name" class="field" value="Admin" required></x-field>
      <x-field label="Admin email"><input name="email" type="email" class="field" value="s.warisalirehmani@gmail.com" required></x-field>
      <x-field label="Password" hint="At least 10 characters"><input name="password" type="password" class="field" minlength="10" required></x-field>
      <button class="btn btn-primary w-full">Install</button>
    </form>
  @endif
  <p class="text-xs text-ink-500">After installing, remove INSTALL_KEY from the .env file (or change it) so nobody else can open this page.</p>
</div>
@endsection
