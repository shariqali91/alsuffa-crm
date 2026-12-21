@extends('layouts.app', ['title' => 'Recording consent'])
@section('content')
<div class="mx-auto max-w-2xl">
  <x-page-header title="Before you join" subtitle="Please read and accept the recording notice." />
  <div class="card rounded-2xl p-6 sm:p-8">
    <div class="flex gap-4">
      <x-icon name="shield-check" class="h-8 w-8 shrink-0 text-brand-700" />
      <div class="space-y-3 text-sm leading-relaxed text-ink-700">
        <p class="font-semibold text-ink-900">This class will be recorded and transcribed</p>
        <p>{{ $consent['text'] }}</p>
        @if ($u->isParent())<p class="rounded-lg bg-gold-200/40 p-3">As a parent, your consent also covers your children who are linked to this account.</p>@endif
      </div>
    </div>
    <x-form action="/consent" id="consent" class="mt-6 space-y-4 border-t border-sand-200 pt-6">
      <input type="hidden" name="sessionId" value="{{ $session }}">
      <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="agree" value="1" class="mt-1 accent-brand-700" required> I understand and agree to classes being recorded, transcribed and summarised for quality review.</label>
      <x-submit>{{ $session ? 'Agree and join class' : 'Agree' }}</x-submit>
      <p class="text-xs text-ink-500">Version {{ $consent['version'] }}. Your answer is saved with the date and time.</p>
    </x-form>
  </div>
</div>
@endsection
