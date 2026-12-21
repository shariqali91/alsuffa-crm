@extends('layouts.app', ['title' => 'Applications'])
@php($F = \App\Support\Fmt::class)
@php($cname = fn ($id) => $courses->firstWhere('id', $id)?->name ?? '—')
@php($bulkable = $apps->reject(fn ($a) => $a->role === 'TEACHER'))
@section('content')
<x-page-header title="Applications">
  <x-slot:actions><a href="{{ $status === 'PENDING' ? '/applications?show=rejected' : '/applications' }}" class="text-sm text-brand-700 hover:underline">{{ $status === 'PENDING' ? 'Show rejected' : 'Show pending' }}</a></x-slot:actions>
</x-page-header>
<p class="-mt-4 mb-4 text-sm text-ink-500">New students and teachers wait here until you approve them. Free trial bookings are in <a href="/trials" class="text-brand-700 hover:underline">Free trials</a>.</p>
@php($applyUrl = url('/teach'))
<div class="card mb-6 flex flex-wrap items-center gap-3 rounded-2xl p-4 text-sm">
  <x-icon name="graduation-cap" class="h-5 w-5 text-brand-700" />
  <span class="text-ink-700">Teacher application link to share:</span>
  <code class="rounded bg-sand-100 px-2 py-1 font-mono text-ink-900">{{ $applyUrl }}</code>
  <button type="button" data-copy="{{ $applyUrl }}" class="btn btn-outline btn-sm">Copy</button>
  <a href="https://wa.me/?text={{ rawurlencode('Assalamu alaikum! Apply to teach Quran online with ' . (\App\Support\Settings::get('academy.name') ?: 'Al-Suffa Islamic Academy') . ': ' . $applyUrl) }}" target="_blank" rel="noopener" class="btn btn-wa btn-sm"><x-icon name="message-circle" /> Share on WhatsApp</a>
</div>
@if ($apps->isEmpty())
  <div class="card rounded-2xl"><x-empty>No {{ strtolower($status) }} applications.</x-empty></div>
@else
  @if ($status === 'PENDING' && $bulkable->count() > 1)
    <div class="card rounded-2xl mb-4 p-4">
      <x-form action="/applications/bulk" id="bulk" class="flex flex-wrap items-center gap-3" confirm="Approve all selected applications?">
        <span class="text-sm text-ink-700">Bulk approve students:</span>
        @foreach ($bulkable as $a)<label class="flex items-center gap-1.5 rounded-lg border border-sand-200 px-2 py-1 text-sm"><input type="checkbox" name="ids[]" value="{{ $a->id }}" class="accent-brand-700"> {{ $a->name }}</label>@endforeach
        <x-submit size="sm" variant="secondary">Approve selected</x-submit>
      </x-form>
    </div>
  @endif
  <div class="space-y-4">
    @foreach ($apps as $a)
      @php($sp = $a->studentProfile)
      @php($tp = $a->teacherProfile)
      @php($suggested = $teachers->filter(fn ($t) => !$sp?->requested_course_id || $t->teacherProfile?->teaches($sp->requested_course_id)))
      <div class="card rounded-2xl p-5">
        <div class="flex flex-wrap items-start gap-4">
          <x-avatar :name="$a->name" class="h-11 w-11" />
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="font-semibold">{{ $a->name }}</h2>
              <x-badge :tone="$a->role === 'TEACHER' ? 'violet' : 'blue'">{{ $F::label($a->role) }}</x-badge>
              <x-status :s="$a->status" />
              <span class="text-xs text-ink-500">Applied {{ $F::date($a->created_at, $u->timezone) }}</span>
            </div>
            <p class="mt-0.5 text-sm text-ink-500">{{ $a->email }} · {{ $a->phone ?? 'no phone' }} · {{ $a->country }} · {{ $a->timezone }}</p>
            @if ($sp)
              <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                @foreach ([['Age / gender', ($sp->age ?? '—') . ' · ' . ($sp->gender ? $F::label($sp->gender) : '—')], ['Course', $cname($sp->requested_course_id)], ['Level', $sp->current_level],
                  ['Preferred', implode(', ', $sp->preferred_days ?? []) . ' ' . $sp->preferred_times],
                  ['Guardian', $sp->guardian_name ? "{$sp->guardian_name} ({$sp->guardian_relation}) {$sp->guardian_email} {$sp->guardian_phone}" : '—'],
                  ['Guardian consent', $sp->guardian_consent_at ? $F::date($sp->guardian_consent_at, $u->timezone) : (($sp->age ?? 18) < 18 ? 'Missing' : 'Adult')]] as [$k, $v])
                  <div><dt class="text-ink-500">{{ $k }}</dt><dd class="text-ink-800">{{ $v ?: '—' }}</dd></div>
                @endforeach
              </dl>
            @endif
            @if ($tp)
              @include('partials.teacher-application', ['tp' => $tp, 'courseNames' => collect($tp->course_ids ?? [])->map($cname)->join(', ')])
            @endif
          </div>
        </div>
        @if ($status === 'PENDING')
          <div class="mt-5 grid gap-4 border-t border-sand-100 pt-4 lg:grid-cols-[1fr_auto]">
            <x-form action="/applications/approve" :id="'approve-' . $a->id" class="flex flex-wrap items-end gap-2">
              <input type="hidden" name="userId" value="{{ $a->id }}">
              @if ($sp)
                <select name="courseId" class="field w-auto" aria-label="Course"><option value="">Assign course later</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected($sp->requested_course_id === $c->id)>{{ $c->name }}</option>@endforeach</select>
                <select name="teacherId" class="field w-auto" aria-label="Teacher"><option value="">Teacher…</option>@foreach ($suggested as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
                <input name="schedule" class="field w-56" placeholder="Schedule note, e.g. Mon/Wed 5pm" aria-label="Schedule note">
              @endif
              @if ($tp)
                <div class="space-y-1"><p class="text-xs font-medium text-ink-700">Pay</p>
                  @include('partials.pay-fields', ['form' => 'approve-' . $a->id, 'compact' => true, 'currency' => $payrollCurrency, 'payType' => $tp->pay_type, 'rate' => $tp->rate_cents_per_hour / 100, 'salary' => $tp->monthly_salary_cents / 100])
                </div>
              @endif
              <x-submit>Approve{{ $sp ? ' and assign' : ($tp ? ' teacher' : '') }}</x-submit>
            </x-form>
            <x-form action="/applications/reject" :id="'reject-' . $a->id" class="flex items-end gap-2" confirm="Reject this application?">
              <input type="hidden" name="userId" value="{{ $a->id }}">
              <input name="note" class="field w-56" placeholder="Reason (sent to applicant)" aria-label="Reason for rejecting">
              <x-submit variant="outline">Reject</x-submit>
            </x-form>
          </div>
        @endif
      </div>
    @endforeach
  </div>
@endif
@endsection
