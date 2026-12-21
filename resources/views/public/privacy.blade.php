@extends('layouts.auth', ['title' => 'Privacy and recording notice', 'heading' => 'Privacy and recording notice', 'wide' => true])
@section('content')
<div class="card rounded-2xl space-y-4 p-8 text-sm leading-relaxed text-ink-700">
  <p>{{ $s['consent']['text'] }}</p>
  <h2 class="font-semibold text-ink-900">Children's data</h2>
  <p>For students under 18 we collect only what we need to teach: name, age, time zone, guardian contact and learning progress. Guardian consent is recorded before any class. Guardians can see their child's attendance, progress and fees, and can ask for data to be deleted by emailing {{ $s['academy']['email'] }}.</p>
  <h2 class="font-semibold text-ink-900">Who can see recordings</h2>
  <p>Only academy administrators review recordings and transcripts. Teachers may see the audit of their own classes. We never share recordings outside the academy.</p>
  <p class="text-xs text-ink-500">Consent version {{ $s['consent']['version'] }}</p>
</div>
@endsection
