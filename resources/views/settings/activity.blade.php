@extends('layouts.app', ['title' => 'Activity log'])
@php($F = \App\Support\Fmt::class)
@section('content')
<x-page-header title="Activity log" subtitle="Every admin action, sign-in, approval, payment and change, with who did it and when." />
<x-filters :values="$sp" :defs="[['type' => 'text', 'name' => 'q', 'label' => 'Action, e.g. invoice, approve'], ['type' => 'select', 'name' => 'actor', 'label' => 'Person', 'options' => $staff->map(fn ($s) => [$s->id, $s->name ?? $s->email])->all()]]" />
<div class="card rounded-2xl">
  @if ($rows->isEmpty())<x-empty />@else
    <x-table>
      <thead><tr><th class="th">Time</th><th class="th">Who</th><th class="th">Action</th><th class="th">Record</th><th class="th">Details</th><th class="th">IP</th></tr></thead>
      <tbody>
        @foreach ($rows as $r)
          <tr>
            <td class="td text-xs whitespace-nowrap">{{ $F::dt($r->created_at, $u->timezone, 'j M Y, g:i:s A') }}</td>
            <td class="td">{{ $r->actor->name ?? 'System' }}@if ($r->actor)<span class="block text-xs text-ink-500">{{ $F::label($r->actor->role) }}</span>@endif</td>
            <td class="td"><x-badge :tone="str_contains($r->action, 'reject') || str_contains($r->action, 'cancel') || str_contains($r->action, 'suspend') ? 'red' : (str_contains($r->action, 'approve') || str_contains($r->action, 'payment') ? 'green' : 'gray')">{{ $r->action }}</x-badge></td>
            <td class="td text-xs text-ink-500">{{ $r->entity_type }} {{ \Illuminate\Support\Str::limit($r->entity_id, 10, '') }}</td>
            <td class="td max-w-xs truncate font-mono text-[11px] text-ink-500">{{ $r->details ? json_encode($r->details) : '' }}</td>
            <td class="td text-xs text-ink-400">{{ $r->ip }}</td>
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
  <x-pager :page="$page" :pages="$pages" :params="$sp" />
</div>
@endsection
