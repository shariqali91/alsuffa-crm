@extends('layouts.app', ['title' => 'Class audits'])
@php($F = \App\Support\Fmt::class)
@php($snip = function ($text, $q) { if (!$text || !$q) return null; $i = mb_stripos($text, $q); if ($i === false) return null; $st = max(0, $i - 60);
  return [($st > 0 ? '…' : '') . mb_substr($text, $st, $i - $st), mb_substr($text, $i, mb_strlen($q)), mb_substr($text, $i + mb_strlen($q), 80) . '…']; })
@section('content')
<x-page-header title="Class audits" subtitle="Recordings, transcripts and Gemini notes from Google Meet, with reviewer scores.">
  <x-slot:actions>@if ($u->isAdmin())<a class="btn btn-outline" href="/export/audits?{{ http_build_query($sp) }}"><x-icon name="download" /> CSV</a>@endif</x-slot:actions>
</x-page-header>
<x-filters :values="$sp" :defs="array_values(array_filter([
  ['type' => 'text', 'name' => 'q', 'label' => 'Search transcripts and notes'],
  $u->isAdmin() ? ['type' => 'select', 'name' => 'teacher', 'label' => 'Teacher', 'options' => $teachers->map(fn ($t) => [$t->id, $t->name])->all()] : null,
  ['type' => 'select', 'name' => 'reviewed', 'label' => 'Reviewed', 'options' => [['yes', 'Reviewed'], ['no', 'Not reviewed']]],
  ['type' => 'select', 'name' => 'flagged', 'label' => 'Flagged', 'options' => [['1', 'Flagged only']]],
]))" />
<div class="card rounded-2xl">
  @if ($sessions->isEmpty())<x-empty>No recorded classes match.</x-empty>@else
    <x-table>
      <thead><tr><th class="th">Class</th><th class="th">Teacher</th><th class="th">Student</th><th class="th">Material</th><th class="th">Score</th><th class="th">Status</th></tr></thead>
      <tbody>
        @foreach ($sessions as $s)
          @php($a = $s->audit)
          @php($vals = $a ? array_filter([$a->punctuality, $a->teaching_quality, $a->conduct, $a->engagement], fn ($v) => $v !== null) : [])
          @php($sn = $snip($s->transcript_text, $sp['q'] ?? null) ?? $snip($s->ai_summary, $sp['q'] ?? null))
          <tr class="hover:bg-sand-50">
            <td class="td"><a href="/audits/{{ $s->id }}{{ !empty($sp['q']) ? '?q=' . urlencode($sp['q']) : '' }}" class="font-medium hover:text-brand-700">{{ $F::dt($s->start_at, $u->timezone, 'D j M, g:i A') }}</a>
              <span class="block text-xs text-ink-500">{{ $s->course->name }}</span>
              @if ($sn)<span class="mt-1 block max-w-md text-xs text-ink-500">{{ $sn[0] }}<mark class="bg-gold-200">{{ $sn[1] }}</mark>{{ $sn[2] }}</span>@endif</td>
            <td class="td">{{ $s->teacher->name }}</td>
            <td class="td">{{ $s->students->pluck('name')->join(', ') }}</td>
            <td class="td"><span class="flex gap-2 text-ink-400">@if ($s->recording_url)<x-icon name="video" class="h-4 w-4 text-brand-600" />@endif @if ($s->transcript_text)<x-icon name="file-text" class="h-4 w-4 text-brand-600" />@endif @if ($s->ai_summary)<x-icon name="sparkles" class="h-4 w-4 text-gold-600" />@endif</span></td>
            <td class="td tabular-nums">{{ $vals ? number_format(array_sum($vals) / count($vals), 1) : '—' }}</td>
            <td class="td"><a href="/audits/{{ $s->id }}" class="inline-block max-w-56 hover:opacity-80" title="{{ $a?->flagged ? 'Flagged: ' . $a->flag_reason : 'Open review' }}">
              @if ($a?->flagged)<x-badge tone="red"><x-icon name="flag" class="me-1 h-3 w-3" />Flagged</x-badge>@elseif ($a?->reviewed_at)<x-badge tone="green">Reviewed</x-badge>@else<x-badge tone="amber">To review</x-badge>@endif
              @if ($a?->flagged && $a->flag_reason)<span class="mt-1 block truncate text-xs text-red-700">{{ $a->flag_reason }}</span>@endif
            </a></td>
          </tr>
        @endforeach
      </tbody>
    </x-table>
  @endif
  <x-pager :page="$page" :pages="$pages" :params="$sp" />
</div>
@endsection
