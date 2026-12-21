@extends('layouts.app', ['title' => 'Messages'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Messages" :subtitle="$u->isAdmin() ? null : 'Messages are kept by the academy and may be reviewed by administrators.'">
  <x-slot:actions>@if ($u->isAdmin())<a href="/messages?log=1" class="text-sm text-brand-700 hover:underline">View all messages (log)</a>@endif</x-slot:actions>
</x-page-header>
<div class="grid gap-4 lg:grid-cols-[300px_1fr]">
  <div class="card rounded-2xl max-h-[70vh] overflow-y-auto">
    @if ($people->isEmpty())<x-empty>No contacts yet.</x-empty>@else
      <ul class="divide-y divide-sand-100">
        @foreach ($people as $p)
          @php($l = $last[$p->id] ?? null)
          @php($unread = $l && $l->recipient_id === $u->id && !$l->read_at)
          <li><a href="/messages?to={{ $p->id }}" class="flex items-center gap-3 px-4 py-3 hover:bg-sand-50 {{ $other?->id === $p->id ? 'bg-brand-50' : '' }}">
            <x-avatar :name="$p->name" />
            <span class="min-w-0 flex-1"><span class="block truncate text-sm {{ $unread ? 'font-semibold' : 'font-medium' }}">{{ $p->name }}</span><span class="block truncate text-xs text-ink-500">{{ $l ? $l->body : $F::label($p->role) }}</span></span>
            @if ($unread)<span class="h-2 w-2 rounded-full bg-gold-500"></span>@endif
          </a></li>
        @endforeach
      </ul>
    @endif
  </div>
  <div class="card rounded-2xl flex min-h-[60vh] flex-col">
    @if ($other)
      <x-card-header :title="$other->name" :subtitle="$F::label($other->role)" />
      <div class="flex-1 space-y-3 overflow-y-auto p-5">
        @if ($thread->isEmpty())<p class="text-center text-sm text-ink-500">No messages yet. Say salaam.</p>@endif
        @foreach ($thread as $m)
          @php($mine = $m->sender_id === $u->id)
          <div class="max-w-[80%] rounded-2xl px-4 py-2 text-sm {{ $mine ? 'ms-auto bg-brand-700 text-white' : 'bg-sand-100 text-ink-900' }}">
            <p class="whitespace-pre-wrap">{{ $m->body }}</p>
            <p class="mt-1 text-[10px] {{ $mine ? 'text-brand-200' : 'text-ink-400' }}">{{ $F::dt($m->created_at, $u->timezone, 'j M, g:i A') }}</p>
          </div>
        @endforeach
      </div>
      <x-form action="/messages" id="send" class="flex flex-wrap gap-2 border-t border-sand-100 p-4">
        <input type="hidden" name="to" value="{{ $other->id }}">
        <textarea name="body" rows="2" class="field flex-1" placeholder="Write a message…" aria-label="Message" required></textarea>
        <x-submit>Send</x-submit>
      </x-form>
    @else<x-empty>Choose someone to message.</x-empty>@endif
  </div>
</div>
@endsection
