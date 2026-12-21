@extends('layouts.app', ['title' => 'Dashboard'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header :title="$greeting" :subtitle="\App\Support\I18n::t('myChildren')" />
<div class="grid gap-4 md:grid-cols-2">
  @forelse ($data as $d)
    @php($k = $d['k'])
    <div class="card rounded-2xl p-5">
      <div class="flex items-center gap-3">
        <x-avatar :name="$k->user->name" class="h-10 w-10" />
        <div class="flex-1">
          <a href="/students/{{ $k->user_id }}" class="font-semibold hover:text-brand-700">{{ $k->user->name }}</a>
          <p class="text-xs text-ink-500">{{ $k->user->studentEnrollments->map(fn ($e) => "{$e->course->name} with {$e->teacher->name}")->join(' · ') }}</p>
        </div>
      </div>
      <dl class="mt-4 grid grid-cols-3 gap-3 text-sm">
        <div><dt class="text-xs text-ink-500">Attendance</dt><dd class="font-semibold">{{ $d['rate'] ?? '—' }}%</dd></div>
        <div><dt class="text-xs text-ink-500">Fees due</dt><dd class="font-semibold">{{ $d['due']->count() ? $F::money($d['due']->sum(fn ($i) => $i->total_cents - $i->paid_cents), $d['due']->first()->currency) : 'None' }}</dd></div>
        <div><dt class="text-xs text-ink-500">Last rating</dt><dd class="font-semibold">{{ $d['last'] ? $d['last']->rating . '/5' : '—' }}</dd></div>
      </dl>
      @if ($d['last'])<p class="mt-3 rounded-lg bg-sand-50 p-3 text-sm text-ink-700"><span class="text-ink-500">Last lesson:</span> {{ $d['last']->covered }}</p>@endif
      <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
        <span class="text-ink-500">Monthly reports:</span>
        @forelse ($d['reports'] as $m)
          <a href="/pdf/progress?studentId={{ $k->user_id }}&period={{ $m }}" target="_blank" class="inline-flex items-center gap-1 rounded-full border border-sand-300 px-2.5 py-0.5 text-brand-700 hover:border-brand-600"><x-icon name="file-text" class="h-3.5 w-3.5" /> {{ $F::monthLabel($m) }}</a>
        @empty
          <span class="text-ink-500">ready once the academy approves them</span>
        @endforelse
      </div>
      @foreach ($d['due'] as $i)
        <div class="mt-3 flex items-center justify-between text-sm"><span>{{ $i->number }} <x-status :s="$i->status" /></span><x-link-button size="sm" href="/invoices/{{ $i->id }}" variant="gold">Pay</x-link-button></div>
      @endforeach
    </div>
  @empty
    <div class="card rounded-2xl"><x-empty>No children are linked to your account yet. Please contact the academy.</x-empty></div>
  @endforelse
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
  @include('partials.upcoming', ['user' => $u])
  @if ($kids->first()) @include('partials.progress-chart', ['studentId' => $kids->first()->user_id, 'title' => $kids->first()->user->name . ' — progress']) @endif
</div>
<p class="mt-6 text-xs text-ink-500"><x-badge>Read-only</x-badge> Parents can view their children's records and pay invoices.</p>
@endsection
