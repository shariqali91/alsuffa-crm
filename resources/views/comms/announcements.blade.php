@extends('layouts.app', ['title' => 'Announcements'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Announcements" />
<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-4 {{ $u->isAdmin() ? 'lg:col-span-2' : 'lg:col-span-3' }}">
    @if ($items->isEmpty())<div class="card rounded-2xl"><x-empty /></div>@endif
    @foreach ($items as $a)
      <div class="card rounded-2xl p-5">
        <div class="flex flex-wrap items-center gap-2"><h2 class="font-semibold">{{ $a->title }}</h2>@if ($u->isAdmin())<x-badge tone="blue">{{ strtolower($a->audience) }}</x-badge>@endif</div>
        <p class="mt-0.5 text-xs text-ink-500">{{ $a->author->name }} · {{ $F::date($a->created_at, $u->timezone) }}</p>
        <p class="mt-3 text-sm leading-relaxed whitespace-pre-wrap text-ink-700">{{ $a->body }}</p>
      </div>
    @endforeach
  </div>
  @if ($u->isAdmin())
    <div class="card rounded-2xl h-fit">
      <x-card-header title="New announcement" />
      <x-form action="/announcements" id="announce" class="space-y-3 p-5">
        <x-field label="Title"><input name="title" class="field" required></x-field>
        <x-field label="Message"><textarea name="body" rows="6" class="field" required></textarea></x-field>
        <x-field label="Send to"><select name="audience" class="field"><option value="ALL">Everyone</option><option value="STUDENTS">Students</option><option value="TEACHERS">Teachers</option><option value="PARENTS">Parents</option></select></x-field>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="email" value="1" class="accent-brand-700"> Also send by email</label>
        <x-submit class="w-full">Publish</x-submit>
      </x-form>
    </div>
  @endif
</div>
@endsection
