@extends('layouts.app', ['title' => 'Message log'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Message log" subtitle="Every message between teachers, students and parents is kept here for safeguarding.">
  <x-slot:actions><a href="/messages" class="text-sm text-brand-700 hover:underline">My inbox</a></x-slot:actions>
</x-page-header>
<div class="card rounded-2xl">
  <x-table>
    <thead><tr><th class="th">Time</th><th class="th">From</th><th class="th">To</th><th class="th">Message</th></tr></thead>
    <tbody>@foreach ($all as $m)<tr><td class="td text-xs whitespace-nowrap">{{ $F::dt($m->created_at, $u->timezone, 'j M, g:i A') }}</td><td class="td">{{ $m->sender->name }} <span class="text-xs text-ink-500">({{ $F::label($m->sender->role) }})</span></td><td class="td">{{ $m->recipient->name }} <span class="text-xs text-ink-500">({{ $F::label($m->recipient->role) }})</span></td><td class="td max-w-md text-sm">{{ $m->body }}</td></tr>@endforeach</tbody>
  </x-table>
</div>
@endsection
