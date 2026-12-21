@extends('layouts.app', ['title' => 'Notifications'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Notifications" subtitle="Opening this page marks your notifications as read.">
  <x-slot:actions><form method="POST" action="/notifications/read">@csrf<button class="btn btn-outline">Mark all as read</button></form></x-slot:actions>
</x-page-header>
<div class="card rounded-2xl">
  @if ($items->isEmpty())<x-empty>You're all caught up.</x-empty>@else
    <ul class="divide-y divide-sand-100">
      @foreach ($items as $n)
        <li><a href="/notifications/{{ $n->id }}" class="block hover:bg-sand-50">
          <div class="flex gap-3 px-5 py-4 {{ $n->read_at ? '' : 'bg-gold-200/20' }}">
            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-transparent' : 'bg-gold-500' }}"></span>
            <div class="flex-1"><p class="text-sm font-medium">{{ $n->title }}</p><p class="text-sm text-ink-500">{{ $n->body }}</p><p class="mt-1 text-xs text-ink-400">{{ $F::dt($n->created_at, $u->timezone, 'j M, g:i A') }}</p></div>
          </div>
        </a></li>
      @endforeach
    </ul>
  @endif
</div>
@endsection
