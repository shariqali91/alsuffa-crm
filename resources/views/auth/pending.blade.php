@php($heading = $user->status === 'SUSPENDED' ? 'Account suspended' : ($user->status === 'REJECTED' ? 'Application update' : ($applied ? 'Application received' : 'Complete your application')))
@extends('layouts.auth', ['title' => $heading, 'heading' => $heading])
@section('content')
<div class="card rounded-2xl p-8 text-center">
  @if ($user->status === 'SUSPENDED')
    <x-icon name="ban" class="mx-auto h-10 w-10 text-red-500" />
    <p class="mt-4 text-ink-700">Your account has been suspended, so classes, records and payments are not available.</p>
    <p class="mt-2 text-sm text-ink-500">If you think this is a mistake, please contact the academy.</p>
  @elseif ($user->status === 'REJECTED')
    <x-icon name="circle-x" class="mx-auto h-10 w-10 text-red-500" />
    <p class="mt-4 text-ink-700">We could not approve your application at this time.</p>
    @if ($user->rejection_note)<p class="mt-2 text-sm text-ink-500">{{ $user->rejection_note }}</p>@endif
  @elseif ($applied)
    <x-icon name="clock" class="mx-auto h-10 w-10 text-gold-500" />
    <p class="mt-4 text-ink-700">
      @if ($trial)
        Assalamu alaikum {{ $user->name }}. Your free trial class for <strong>{{ $trial->course->name }}</strong> is being arranged. We'll match you with a teacher and email you the time, usually within 1 working day.
      @else
        Assalamu alaikum {{ $user->name }}. Your application is being reviewed. We'll email you once it's approved, usually within 2 working days.
      @endif
    </p>
  @else
    <p class="text-ink-700">You signed in with Google. Tell us whether you want to study or teach.</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
      <a href="/enroll/student" class="btn btn-primary">I want to study</a>
      <a href="/enroll/teacher" class="btn btn-outline">I want to teach</a>
    </div>
  @endif
  <form action="/logout" method="POST" class="mt-8">@csrf<button class="text-sm text-ink-500 hover:text-ink-900">Sign out</button></form>
</div>
@endsection
