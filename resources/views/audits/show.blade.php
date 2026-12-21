@extends('layouts.app', ['title' => 'Audit: ' . $s->course->name])
@php($F = \App\Support\Fmt::class)
@php($hl = fn ($text) => $q ? preg_replace('/(' . preg_quote(e($q), '/') . ')/i', '<mark class="bg-gold-200">$1</mark>', e($text)) : e($text))
@section('content')
<div class="mb-6"><h1 class="font-display text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">Audit: {{ $s->course->name }}</h1>
  <p class="mt-1 text-sm text-ink-500">{{ $F::dt($s->start_at, $u->timezone) }} · {{ $s->teacher->name }} with {{ $s->students->pluck('name')->join(', ') }} · <a href="/classes/{{ $s->id }}" class="text-brand-700 hover:underline">Class page</a></p></div>
<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <div class="card rounded-2xl"><x-card-header title="Recording">@if ($s->recording_url)<a href="{{ $s->recording_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm text-brand-700 hover:underline">Open in Drive <x-icon name="external-link" class="h-3 w-3" /></a>@endif</x-card-header>
      @if ($s->recording_file_id && $s->recording_file_id !== 'DEMO')
        <div class="aspect-video bg-ink-900"><iframe src="https://drive.google.com/file/d/{{ $s->recording_file_id }}/preview" class="h-full w-full" allow="autoplay" title="Class recording"></iframe></div>
      @elseif ($s->recording_url)<div class="p-5 text-sm text-ink-500">The recording is stored in Google Drive. Use “Open in Drive” (you must be signed in to the academy Google account).</div>
      @else<x-empty>No recording found for this class.</x-empty>@endif
    </div>
    <div class="card rounded-2xl"><x-card-header title="Gemini notes" subtitle="AI summary from “Take notes for me”">@if ($s->notes_url)<a href="{{ $s->notes_url }}" target="_blank" rel="noopener" class="text-sm text-brand-700 hover:underline">Open doc</a>@endif</x-card-header>
      @if ($s->ai_summary)<div class="p-5 text-sm leading-relaxed whitespace-pre-wrap text-ink-800">{!! $hl($s->ai_summary) !!}</div>@else<x-empty>No AI notes.</x-empty>@endif
    </div>
    <div class="card rounded-2xl"><x-card-header title="Transcript">@if ($s->transcript_url)<a href="{{ $s->transcript_url }}" target="_blank" rel="noopener" class="text-sm text-brand-700 hover:underline">Open doc</a>@endif</x-card-header>
      @if ($s->transcript_text)
        <form class="no-print flex gap-2 border-b border-sand-100 px-5 py-3"><input name="q" value="{{ $q }}" placeholder="Find in transcript" aria-label="Find in transcript" class="field max-w-xs"><button class="rounded-lg bg-brand-50 px-3 text-sm text-brand-800">Find</button></form>
        <div class="max-h-[480px] overflow-y-auto p-5 font-mono text-[13px] leading-relaxed whitespace-pre-wrap text-ink-800">{!! $hl($s->transcript_text) !!}</div>
      @else<x-empty>No transcript.</x-empty>@endif
    </div>
  </div>
  <div class="space-y-6">
    <div class="card rounded-2xl"><x-card-header title="Review" :subtitle="$a?->reviewed_at ? 'Last reviewed by ' . ($a->reviewer->name ?? '') . ' on ' . $F::dt($a->reviewed_at, $u->timezone, 'j M') : 'Not reviewed yet'" />
      @if ($admin)
        <x-form :action="'/audits/' . $s->id" id="review" class="space-y-3 p-5">
          @foreach (\App\Http\Controllers\AuditController::SCORES as $k => $label)
            <x-field :label="$label"><select name="{{ $k }}" class="field"><option value="">Not scored</option>@foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Acceptable', 2 => 'Below expectations', 1 => 'Poor'] as $n => $l)<option value="{{ $n }}" @selected((int) ($a?->$k) === $n)>{{ $n }} — {{ $l }}</option>@endforeach</select></x-field>
          @endforeach
          <label class="flex items-center gap-2 pt-1 text-sm font-medium text-red-700"><input type="checkbox" name="flagged" value="1" @checked($a?->flagged) class="accent-red-600"> Flag this class</label>
          <x-field label="Flag reason"><input name="flagReason" class="field" value="{{ \App\Support\Ui::old('review', 'flagReason', $a?->flag_reason) }}"></x-field>
          <x-field label="Reviewer notes"><textarea name="notes" rows="4" class="field">{{ \App\Support\Ui::old('review', 'notes', $a?->notes) }}</textarea></x-field>
          <x-submit class="w-full">Save review</x-submit>
        </x-form>
      @elseif ($a)
        <div class="space-y-2 p-5 text-sm">
          @foreach (\App\Http\Controllers\AuditController::SCORES as $k => $label)<p class="flex justify-between"><span class="text-ink-500">{{ $label }}</span><span>{{ $a->$k ?? '—' }} / 5</span></p>@endforeach
          @if ($a->flagged)<p class="rounded-lg bg-red-50 p-2 text-red-700">Flagged: {{ $a->flag_reason }}</p>@endif
          @if ($a->notes)<p class="text-ink-700">{{ $a->notes }}</p>@endif
        </div>
      @else<x-empty>No review yet.</x-empty>@endif
    </div>
    @if ($admin && $a?->flagged)
      <div class="card rounded-2xl border-red-200" id="tell-teacher">
        <x-card-header title="Tell the teacher" :subtitle="$a->teacher_notified_at ? 'Last sent ' . $F::dt($a->teacher_notified_at, $u->timezone, 'j M, g:i A') . '. You can send again.' : 'Explain why this class was flagged. Edit the message before sending.'" />
        <x-form :action="'/audits/' . $s->id . '/notify'" id="tell" class="space-y-3 p-5" x-data>
          <textarea x-ref="body" name="body" rows="9" class="field" aria-label="Message to the teacher">{{ $flagText }}</textarea>
          <div class="flex flex-wrap gap-2">
            <x-submit class="flex-1">Send in app and email</x-submit>
            <button type="button" class="btn btn-wa flex-1" @click="window.open('https://wa.me/{{ $teacherPhone }}?text=' + encodeURIComponent($refs.body.value), '_blank', 'noopener')"><x-icon name="message-circle" /> WhatsApp</button>
          </div>
          @unless ($teacherPhone)<p class="text-xs text-amber-800">No WhatsApp number on the teacher's profile; WhatsApp will ask you to pick the contact.</p>@endunless
        </x-form>
      </div>
    @endif
    <div class="card rounded-2xl"><x-card-header title="Attendance and consent" />
      <ul class="divide-y divide-sand-100 text-sm">
        @foreach ($s->students as $x)
          @php($att = $s->attendance->firstWhere('user_id', $x->id))
          <li class="flex items-center justify-between px-5 py-2.5"><span>{{ $x->name }}</span><span class="flex items-center gap-2">@if ($att)<x-status :s="$att->status" />@else—@endif @if (in_array($x->id, $consents))<x-badge tone="green">Consent</x-badge>@endif</span></li>
        @endforeach
      </ul>
    </div>
  </div>
</div>
@endsection
