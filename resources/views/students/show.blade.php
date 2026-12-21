@extends('layouts.app', ['title' => $s->name])
@php($F = \App\Support\Fmt::class)
@php($wa = \App\Support\Progress::waNumber($p?->parent?->phone ?? $p?->guardian_phone ?? (($p?->age ?? 0) >= 18 ? $s->phone : null)))
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div>
    <h1 class="font-display text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">{{ $s->name ?? $s->email }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ $s->email }} · {{ \App\Support\Geo::flag($s->country) }} {{ \App\Support\Geo::place($s->region, $s->country) }} · {{ $s->timezone }} · <x-status :s="$s->status" /></p>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    {{-- Families only see months an admin has approved. --}}
    @php($reportMonths = $u->isStaff() ? $months : $approvals->keys()->sortDesc()->values()->all())
    @if ($reportMonths)
      <form action="/pdf/progress" method="GET" target="_blank" class="flex items-center gap-2">
        <input type="hidden" name="studentId" value="{{ $s->id }}">
        <select name="period" class="field w-auto" aria-label="Month">@foreach ($reportMonths as $m)<option value="{{ $m }}">{{ $F::monthLabel($m) }}</option>@endforeach</select>
        <button class="btn btn-primary">Monthly report (PDF)</button>
      </form>
    @endif
    @if ($u->isSuperAdmin())
      @include('partials.reset-password', ['person' => $s, 'label' => 'Student password'])
      @if ($p?->parent)@include('partials.reset-password', ['person' => $p->parent, 'label' => 'Parent password'])@endif
    @endif
    @unless ($u->isStudent())<a class="btn btn-outline" href="/messages?to={{ $u->isTeacher() ? ($p?->parent_id ?? $s->id) : $s->id }}">Message</a>@endunless
  </div>
</div>

@if ($u->isStaff())
  <div class="card rounded-2xl mb-6 flex flex-wrap items-center justify-between gap-4 border-[#1f8f4e]/20 bg-[#f0faf4] p-4">
    <div class="text-sm">
      <p class="font-medium text-ink-900">Share progress with the parent on WhatsApp</p>
      <p class="text-ink-500">Opens WhatsApp with a ready-made summary and a link to the full report; you press Send.
        @if ($wa) Number: <span class="font-mono">{{ $p?->parent?->phone ?? $p?->guardian_phone ?? $s->phone }}</span>
        @else <span class="text-amber-800">No parent WhatsApp number saved{{ $admin ? ' — add one under Billing and family or on the parent\'s profile' : '' }}.</span>@endif</p>
    </div>
    @include('partials.whatsapp', ['studentId' => $s->id, 'months' => $months])
  </div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <div class="card rounded-2xl">
      <x-card-header title="Courses">@if ($admin)<a class="btn btn-secondary btn-sm" href="#assign">Assign course</a>@endif</x-card-header>
      @if ($s->studentEnrollments->isEmpty())<x-empty>Not assigned to a course yet.</x-empty>@else
        <div class="divide-y divide-sand-100">
          @foreach ($s->studentEnrollments as $e)
            <div class="p-5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p class="font-medium">{{ $e->course->name }} <x-status :s="$e->status" /></p>
                  <p class="text-sm text-ink-500">with {{ $e->teacher->name }} · {{ $e->schedule ?? 'no schedule note' }} · {{ $e->feePlan ? $e->feePlan->name . ', ' . $F::money($e->feePlan->amount_cents, $e->feePlan->currency) . ($e->feePlan->billing_type === 'PER_CLASS' ? '/class' : '/month') : 'no fee plan' }}</p>
                </div>
                @if ($admin)<a class="btn btn-primary btn-sm" href="/classes/new?enrollment={{ $e->id }}">Schedule classes</a>@endif
              </div>
              @if ($admin)
                <x-form :action="'/enrollments/' . $e->id" :id="'enr-' . $e->id" class="mt-3 flex flex-wrap items-center gap-2">
                  <select name="status" class="field w-auto" aria-label="Status">@foreach (['ACTIVE', 'PAUSED', 'COMPLETED', 'CANCELLED'] as $x)<option value="{{ $x }}" @selected($e->status === $x)>{{ $F::label($x) }}</option>@endforeach</select>
                  <select name="teacherId" class="field w-auto" aria-label="Teacher">@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($e->teacher_id === $t->id)>{{ $t->name }}</option>@endforeach</select>
                  <select name="feePlanId" class="field w-auto" aria-label="Fee plan"><option value="">No fee plan</option>@foreach ($plans->where('course_id', $e->course_id) as $pl)<option value="{{ $pl->id }}" @selected($e->fee_plan_id === $pl->id)>{{ $pl->name }} — {{ $F::money($pl->amount_cents, $pl->currency) }}</option>@endforeach</select>
                  <x-submit size="sm" variant="outline">Update</x-submit>
                </x-form>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </div>

    @include('partials.progress-chart', ['studentId' => $s->id])

    <div class="card rounded-2xl">
      <x-card-header title="Recent lesson reports"><a href="/progress?student={{ $s->id }}" class="text-sm text-brand-700 hover:underline">All</a></x-card-header>
      @if ($reports->isEmpty())<x-empty>No lesson reports yet.</x-empty>@else
        <x-table>
          <thead><tr><th class="th">Date</th><th class="th">Course</th><th class="th">Covered</th><th class="th">Homework</th><th class="th">Rating</th></tr></thead>
          <tbody>
            @foreach ($reports as $r)
              <tr><td class="td whitespace-nowrap">{{ $F::date($r->date, $u->timezone) }}</td><td class="td">{{ $r->course->name }}</td>
                <td class="td">{{ $r->covered }}@if ($r->sabqi)<span class="block text-xs text-ink-500">Sabqi: {{ $r->sabqi }} · Manzil: {{ $r->manzil }}</span>@endif</td>
                <td class="td text-sm text-ink-500">{{ $r->homework }}</td>
                <td class="td whitespace-nowrap text-gold-600">{{ str_repeat('★', $r->rating) }}<span class="text-sand-300">{{ str_repeat('★', 5 - $r->rating) }}</span></td></tr>
            @endforeach
          </tbody>
        </x-table>
      @endif
    </div>

    <div class="card rounded-2xl">
      <x-card-header title="Attendance" :subtitle="'Last ' . $att->count() . ' classes · ' . (\App\Support\Stats::rate($counts) ?? '—') . '% attended'"><a href="/attendance?student={{ $s->id }}" class="text-sm text-brand-700 hover:underline">Report</a></x-card-header>
      <div class="flex flex-wrap gap-2 p-5">@foreach ($counts as $k => $v)<span class="flex items-center gap-1.5 text-sm"><x-status :s="$k" /> {{ $v }}</span>@endforeach</div>
      <x-table><tbody>
        @foreach ($att->take(8) as $a)
          <tr><td class="td">{{ $F::dt($a->session->start_at, $u->timezone, 'D j M, g:i A') }}</td><td class="td">{{ $a->session->course->name }}</td><td class="td"><x-status :s="$a->status" /></td><td class="td text-xs text-ink-500">{{ $a->source === 'AUTO' ? 'Auto (Meet)' : 'Manual' }}</td></tr>
        @endforeach
      </tbody></x-table>
    </div>
  </div>

  <div class="space-y-6">
    @if ($u->isStaff())
      <div class="card rounded-2xl" id="monthly-reports">
        <x-card-header title="Monthly reports">@if ($admin)<a href="/reports/monthly" class="text-sm text-brand-700 hover:underline">All students</a>@endif</x-card-header>
        <ul class="divide-y divide-sand-100">
          @foreach ($months as $m)
            @php($ap = $approvals[$m] ?? null)
            <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-2.5 text-sm">
              <span class="w-32 font-medium text-ink-900">{{ $F::monthLabel($m) }}</span>
              @if ($ap)<x-badge tone="green">Approved</x-badge>@else<x-badge tone="amber">Waiting</x-badge>@endif
              <span class="ms-auto flex items-center gap-1">
                <a href="/pdf/progress?studentId={{ $s->id }}&period={{ $m }}" target="_blank" class="btn btn-ghost btn-sm" aria-label="Preview {{ $F::monthLabel($m) }} report"><x-icon name="eye" /></a>
                @if ($admin)
                  @if ($ap)
                    <x-form action="/reports/monthly/withdraw" :id="'wd-' . $m" :message="false" confirm="Withdraw this approval? The family will no longer be able to open the report." class="inline">
                      <input type="hidden" name="period" value="{{ $m }}"><input type="hidden" name="studentId" value="{{ $s->id }}">
                      <button class="btn btn-ghost btn-sm text-ink-500">Withdraw</button>
                    </x-form>
                  @else
                    <x-form action="/reports/monthly/approve" :id="'ap-' . $m" :message="false" class="inline">
                      <input type="hidden" name="period" value="{{ $m }}"><input type="hidden" name="studentIds[]" value="{{ $s->id }}">
                      <button class="btn btn-outline btn-sm"><x-icon name="check" /> Approve</button>
                    </x-form>
                  @endif
                @endif
              </span>
            </li>
          @endforeach
        </ul>
        <p class="border-t border-sand-100 px-5 py-3 text-xs text-ink-500">The student and parent can open a month only after it's approved{{ $admin ? '' : ' by the office' }}.</p>
      </div>
    @endif
    <div class="card rounded-2xl">
      <x-card-header title="Profile" />
      <div class="p-5">
        <div class="mb-4 flex items-center gap-3"><x-avatar :name="$s->name" class="h-12 w-12" /><div><p class="font-medium">{{ $s->name }}</p><p class="text-xs text-ink-500">{{ $p?->age ? $p->age . ' years' : '' }} {{ $p?->gender ? '· ' . $F::label($p->gender) : '' }}</p></div></div>
        <dl class="space-y-2 text-sm">
          @foreach (array_filter([
            ['Level', $p?->current_level], ['Preferred', trim(implode(', ', $p?->preferred_days ?? []) . ' ' . ($p?->preferred_times ?? ''))], ['Phone', $s->phone],
            ['Billing currency', $billing['currency'] . ' · from ' . $billing['source']],
            ['Guardian', $p?->parent ? "{$p->parent->name} ({$p->parent->email})" : ($p?->guardian_name ? "{$p->guardian_name}, " . ($p->guardian_email ?? '') : null)],
            ['Guardian consent', $p?->guardian_consent_at ? $F::date($p->guardian_consent_at, $u->timezone) : (($p?->age ?? 18) < 18 ? 'Missing' : 'Not needed (adult)')],
            $admin ? ['Family code', $p?->family_code] : null, $admin ? ['Scholarship', $p?->scholarship_percent ? $p->scholarship_percent . '%' : 'None'] : null,
          ]) as [$k, $v])
            <div class="flex justify-between gap-4"><dt class="text-ink-500">{{ $k }}</dt><dd class="text-end text-ink-800">{{ $v ?: '—' }}</dd></div>
          @endforeach
        </dl>
      </div>
    </div>

    @if ($showFinance)
      <div class="card rounded-2xl">
        <x-card-header title="Invoices" />
        @if ($invoices->isEmpty())<x-empty>No invoices.</x-empty>@else
          <ul class="divide-y divide-sand-100 text-sm">
            @foreach ($invoices as $i)<li><a href="/invoices/{{ $i->id }}" class="flex items-center justify-between px-5 py-2.5 hover:bg-sand-50"><span>{{ $i->period ?? $i->number }}</span><span class="flex items-center gap-2">{{ $F::money($i->total_cents, $i->currency) }} <x-status :s="$i->status" /></span></a></li>@endforeach
          </ul>
        @endif
      </div>
    @endif

    @if ($showFinance)
      <div class="card rounded-2xl">
        <x-card-header title="Advance fees" :subtitle="$credit ? 'Credit: ' . collect($credit)->map(fn ($c, $cur) => $F::money($c, $cur))->join(' · ') . ' — used automatically on the next invoices' : 'No credit at the moment'">
          @if ($admin)<a class="btn btn-secondary btn-sm" href="/payments?type=advance&student={{ $s->id }}#record">Record advance</a>@endif
        </x-card-header>
        @if ($advances->isEmpty())<x-empty>No advance payments.</x-empty>@else
          <ul class="divide-y divide-sand-100 text-sm">
            @foreach ($advances as $a)
              <li class="flex items-center justify-between gap-3 px-5 py-2.5">
                <span><a href="/pdf/advance/{{ $a->id }}" target="_blank" class="font-mono text-xs text-brand-700 hover:underline">{{ $a->receipt_number }}</a>
                  <span class="block text-xs text-ink-500">{{ $F::date($a->paid_at, $u->timezone) }}{{ $a->months ? ' · ' . $a->months . ' month' . ($a->months > 1 ? 's' : '') : '' }}</span></span>
                <span class="text-end tabular-nums">{{ $F::money($a->amount_cents, $a->currency) }}<span class="block text-xs text-ink-500">{{ $a->status === 'REFUNDED' ? 'refunded' : $F::money($a->remaining_cents, $a->currency) . ' left' }}</span></span>
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    @endif

    @if ($admin)
      <div class="card rounded-2xl" id="assign">
        <x-card-header title="Assign to teacher and course" />
        <x-form action="/enrollments" id="assign" class="space-y-3 p-5">
          <input type="hidden" name="studentId" value="{{ $s->id }}">
          <select name="courseId" class="field" required aria-label="Course"><option value="" disabled selected>Course…</option>@foreach ($courses as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
          <select name="teacherId" class="field" required aria-label="Teacher"><option value="" disabled selected>Teacher…</option>@foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
          <select name="feePlanId" class="field" aria-label="Fee plan"><option value="">Plan in {{ $billing['currency'] }} (student's currency)</option>@foreach ($plans->where('currency', $billing['currency']) as $pl)<option value="{{ $pl->id }}">{{ $pl->course->name }}: {{ $pl->name }} — {{ $F::money($pl->amount_cents, $pl->currency) }}</option>@endforeach</select>
          <input name="schedule" class="field" placeholder="Schedule note, e.g. Mon/Wed/Fri 5pm" aria-label="Schedule note">
          <x-submit class="w-full">Assign</x-submit>
        </x-form>
      </div>
      <div class="card rounded-2xl">
        <x-card-header title="Billing and family" />
        <x-form :action="'/students/' . $s->id" id="family" class="space-y-3 p-5">
          <x-field label="Family code" hint="Students with the same code get the sibling discount"><input name="familyCode" class="field" value="{{ $p?->family_code }}"></x-field>
          <x-field label="Scholarship %"><input name="scholarshipPercent" type="number" min="0" max="100" class="field" value="{{ $p?->scholarship_percent ?? 0 }}"></x-field>
          <x-field label="Current level"><input name="currentLevel" class="field" value="{{ $p?->current_level }}"></x-field>
          <x-field label="Parent WhatsApp number"><input name="guardianPhone" class="field" value="{{ $p?->guardian_phone }}" placeholder="+44 7700 900123"></x-field>
          <x-field label="Parent account email" hint="Links (or creates) a parent login"><input name="parentEmail" type="email" class="field" value="{{ $p?->parent?->email ?? $p?->guardian_email }}"></x-field>
          <x-field label="Parent name (if new)"><input name="parentName" class="field" value="{{ $p?->guardian_name }}"></x-field>
          <x-submit variant="secondary" class="w-full">Save</x-submit>
        </x-form>
      </div>
      <div class="card rounded-2xl p-5">
        <x-form :action="'/students/' . $s->id . '/status'" id="status" :confirm="$s->status === 'ACTIVE' ? 'Suspend this account? They will not be able to sign in.' : null">
          <input type="hidden" name="status" value="{{ $s->status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE' }}">
          <x-submit :variant="$s->status === 'ACTIVE' ? 'outline' : 'primary'" class="w-full">{{ $s->status === 'ACTIVE' ? 'Suspend account' : 'Reactivate account' }}</x-submit>
        </x-form>
      </div>
    @endif
    @if ($u->isTeacher())<p class="text-xs text-ink-500"><x-badge>Teacher view</x-badge> You see this student because they are assigned to you.</p>@endif
  </div>
</div>
@endsection
