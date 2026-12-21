@extends('layouts.app', ['title' => $s->course->name])
@php($F = \App\Support\Fmt::class)
@php($JOIN = [
  'not-assigned' => 'Only the assigned teacher and students can join this class.',
  'not-scheduled' => 'This class is not scheduled any more.',
  'too-early' => 'You can join from 10 minutes before the start time.',
  'ended' => 'This class has already ended.',
  'guardian-consent' => 'A parent or guardian must accept the recording notice before a student under 18 can join. Ask them to sign in to their parent account or contact the academy.',
  'no-link' => 'The Google Meet link for this class is not ready yet. The academy office has been told and will add it shortly. Try Join again in a minute, or message your teacher.',
])
@php($isQuran = in_array($s->course->kind, ['HIFZ', 'QURAN'], true))
@php($localDate = $F::dt($s->start_at, $u->timezone, 'Y-m-d'))
@php($localTime = $F::dt($s->start_at, $u->timezone, 'H:i'))
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div>
    <h1 class="font-display text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">{{ $s->course->name }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ $F::dt($s->start_at, $u->timezone) }} · {{ $s->duration_min }} min · <x-status :s="$s->status" />
      @if ($s->is_makeup) <x-badge tone="violet">Make-up</x-badge> @endif @if ($s->is_trial) <x-badge tone="violet">Free trial</x-badge> @endif</p>
  </div>
  @if ($canJoin && $s->status === 'SCHEDULED')<x-join-button :session="$s" />@endif
</div>
<div class="space-y-4">
  @if ($join && isset($JOIN[$join]))<x-notice tone="warn">{{ $JOIN[$join] }}</x-notice>@endif
  @if ($created)<x-notice tone="success">Class created.{{ $s->meet_link ? ' Meet link and calendar invites sent.' : ($googleOn ? ' The Meet link could not be created; try again below.' : " Connect the academy's Google account in Settings to add Meet links automatically.") }}</x-notice>@endif
  @if ($s->status === 'CANCELLED')<x-notice tone="error">Cancelled: {{ $s->cancel_reason }}</x-notice>@endif
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <div class="card rounded-2xl">
      <x-card-header title="Details" />
      <div class="p-5">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
          <div><dt class="text-ink-500">Title</dt><dd class="font-medium">{{ $s->title }}</dd></div>
          <div><dt class="text-ink-500">Teacher</dt><dd class="font-medium">@if ($admin)<a class="hover:text-brand-700" href="/teachers/{{ $s->teacher_id }}">{{ $s->teacher->name }}</a>@else{{ $s->teacher->name }}@endif</dd></div>
          <div class="sm:col-span-2">
            <dt class="text-ink-500">Student{{ $s->students->count() > 1 ? 's' : '' }}</dt>
            <dd class="mt-1 space-y-1">
              @foreach ($visible as $x)
                <div class="flex flex-wrap items-center gap-2"><a href="/students/{{ $x->id }}" class="font-medium hover:text-brand-700">{{ $x->name }}</a>
                  @if ($manage)<span class="text-xs text-ink-500">their time: {{ $F::dt($s->start_at, $x->timezone, 'D g:i A') }} ({{ $x->timezone }})</span>@endif</div>
              @endforeach
            </dd>
          </div>
          @if ($seeArtifacts)
            <div class="sm:col-span-2"><dt class="text-ink-500">Google Meet</dt>
              <dd class="mt-1 flex flex-wrap items-center gap-2">
                @if ($s->meet_link)<a href="{{ $s->meet_link }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-mono text-brand-700 hover:underline">{{ str_replace('https://', '', $s->meet_link) }} <x-icon name="external-link" class="h-3 w-3" /></a>@else<span class="text-ink-400">No link yet</span>@endif
                @if ($admin && !$s->meet_link && $s->status === 'SCHEDULED' && $googleOn)
                  <x-form :action="'/classes/' . $s->id . '/meet-link'" id="meet"><x-submit size="sm" variant="secondary">Create Meet link</x-submit></x-form>
                @endif
              </dd>
              @if ($admin && $s->status === 'SCHEDULED')
                <x-form :action="'/classes/' . $s->id . '/meet-link'" id="meet-paste" class="mt-2 flex max-w-lg flex-wrap items-center gap-2">
                  <input name="link" class="field min-w-0 flex-1 py-1.5 text-sm" placeholder="Paste a Meet link: meet.google.com/abc-defg-hij" aria-label="Google Meet link" required>
                  <x-submit size="sm" variant="outline">{{ $s->meet_link ? 'Replace link' : 'Save link' }}</x-submit>
                </x-form>
                @if (!$s->meet_link)<p class="mt-1 text-xs text-ink-500">Make it in Google Meet while signed in to the academy account. To stop this happening again, set the teacher's Meet room on <a href="/teachers/{{ $s->teacher_id }}" class="text-brand-700 hover:underline">their page</a>.</p>@endif
              @endif
            </div>
          @endif
          @if ($s->series_id)<div><dt class="text-ink-500">Series</dt><dd>Weekly · {{ $series }} more scheduled</dd></div>@endif
          @if ($s->makeup_for_id)<div><dt class="text-ink-500">Make-up for</dt><dd><a class="text-brand-700 hover:underline" href="/classes/{{ $s->makeup_for_id }}">Original class</a></dd></div>@endif
        </dl>
      </div>
    </div>

    {{-- What happened in this class: one summary strip, then the record you can correct. --}}
    @php($R = \App\Support\ClassRecord::class)
    @php($o = $R::outcome($s))
    @php($tr = $R::teacher($s, $u->timezone))
    @php($mins = $R::deliveredMinutes($s))
    @php($came = $s->attendance->whereIn('status', ['PRESENT', 'LATE'])->count())
    @php($SRC = ['AUTO' => 'From Google Meet', 'CRM' => 'From the CRM join button', 'MANUAL' => 'Entered by hand'])
    @php($TONE = ['green' => 'text-emerald-700', 'amber' => 'text-amber-700', 'red' => 'text-red-700', 'violet' => 'text-violet-700', 'blue' => 'text-sky-700', 'gray' => 'text-ink-500'])
    <div class="card rounded-2xl scroll-mt-20" id="record">
      <x-card-header title="Attendance & class record" :subtitle="$manage ? 'Filled in from Google Meet and the Join button when available. Anything you enter here takes priority.' : null">
        <x-badge :tone="$o['tone']">{{ $o['label'] }}</x-badge>
      </x-card-header>
      <dl class="grid grid-cols-2 divide-sand-100 border-b border-sand-100 sm:grid-cols-4 sm:divide-x">
        <div class="px-5 py-4"><dt class="text-xs font-medium tracking-wide text-ink-500 uppercase">Outcome</dt>
          <dd class="mt-1 font-semibold {{ $TONE[$o['tone']] }}">{{ $o['label'] }}</dd>@if ($o['reason'])<dd class="text-xs text-ink-500">{{ $o['reason'] }}</dd>@endif</div>
        <div class="px-5 py-4"><dt class="text-xs font-medium tracking-wide text-ink-500 uppercase">Teacher</dt>
          <dd class="mt-1 font-semibold {{ $TONE[$tr['tone']] }}">{{ $tr['label'] }}</dd>@if ($tr['detail'])<dd class="text-xs text-ink-500">{{ $tr['detail'] }}</dd>@endif</div>
        <div class="px-5 py-4"><dt class="text-xs font-medium tracking-wide text-ink-500 uppercase">Length</dt>
          <dd class="mt-1 font-semibold tabular-nums text-ink-900">@if ($mins !== null){{ $mins }} <span class="font-normal text-ink-500">/ {{ $s->duration_min }} min</span>@else<span class="font-normal text-ink-400">Not recorded</span>@endif</dd>
          @if ($mins !== null && $s->duration_min)<dd class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-sand-200"><div class="h-full rounded-full {{ $mins >= $s->duration_min * $R::SHORT ? 'bg-emerald-500' : ($mins > 0 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ min(100, round($mins / $s->duration_min * 100)) }}%"></div></dd>@endif</div>
        <div class="px-5 py-4"><dt class="text-xs font-medium tracking-wide text-ink-500 uppercase">Students present</dt>
          <dd class="mt-1 font-semibold tabular-nums text-ink-900">{{ $came }} <span class="font-normal text-ink-500">/ {{ $s->students->count() }}</span></dd>
          @if ($s->record_source)<dd class="text-xs text-ink-500">{{ $SRC[$s->record_source] ?? '' }}</dd>@endif</div>
      </dl>
      @if ($manage && $s->status !== 'CANCELLED')
        <x-form :action="'/classes/' . $s->id . '/attendance'" id="attendance" class="p-5">
          <fieldset class="rounded-xl border border-sand-200 bg-sand-50/60 p-4">
            <legend class="px-1 text-sm font-semibold text-ink-900">Teacher</legend>
            <div class="grid gap-3 sm:grid-cols-[1fr_9rem_9rem]">
              @if ($admin)
                <x-field :label="$s->teacher->name">
                  <select name="teacherStatus" class="field">
                    <option value="">{{ $s->teacher_status ? 'Keep as is' : 'Not recorded' }}</option>
                    @foreach (['PRESENT' => 'Joined on time', 'LATE' => 'Joined late', 'ABSENT' => "Didn't join"] as $v => $lbl)<option value="{{ $v }}" @selected($s->teacher_status === $v)>{{ $lbl }}</option>@endforeach
                  </select>
                </x-field>
              @else
                <div class="space-y-1.5"><span class="label">You</span><p class="py-2 text-sm text-ink-700">Saving this record marks you as present.</p></div>
              @endif
              <x-field label="Class started" hint="Your time zone"><input type="time" name="startedAt" class="field" value="{{ $s->teacher_joined_at ? $F::dt($s->teacher_joined_at, $u->timezone, 'H:i') : '' }}" placeholder="{{ $F::dt($s->start_at, $u->timezone, 'H:i') }}"></x-field>
              <x-field label="Length (min)" :hint="'Planned ' . $s->duration_min"><input type="number" name="actualMinutes" min="0" max="300" class="field" value="{{ $s->actual_minutes ?? $s->teacher_minutes }}" placeholder="{{ $s->duration_min }}"></x-field>
            </div>
            <x-field label="What happened (optional)" class="mt-3" hint="Shown on the class board, e.g. “Internet dropped after 20 min” or “Student asked to stop early”."><input name="outcomeNote" class="field" maxlength="500" value="{{ $s->outcome_note }}"></x-field>
          </fieldset>
          <p class="mt-5 mb-2 text-sm font-semibold text-ink-900">Students</p>
          <div class="space-y-3">
            @foreach ($s->students as $x)
              @php($a = $s->attendance->firstWhere('user_id', $x->id))
              <div class="grid items-center gap-2 sm:grid-cols-[1fr_180px_1fr]">
                <div><p class="font-medium">{{ $x->name }}</p>
                  @if ($a)<p class="text-xs text-ink-500">{{ $a->source === 'AUTO' ? 'Auto' : 'Manual · ' . ($a->markedBy->name ?? '') }}@if ($a->joined_at) · joined {{ $F::dt($a->joined_at, $u->timezone, 'g:i A') }}@endif @if ($a->minutes !== null) · {{ $a->minutes }} min @endif</p>@endif
                </div>
                <select name="status_{{ $x->id }}" class="field" aria-label="Attendance for {{ $x->name }}">
                  <option value="">Not marked</option>
                  @foreach (\App\Http\Controllers\ClassController::STATUSES as $st)<option value="{{ $st }}" @selected($a?->status === $st)>{{ $F::label($st) }}</option>@endforeach
                </select>
                <input name="note_{{ $x->id }}" class="field" value="{{ $a?->note }}" placeholder="Reason / note (optional)" aria-label="Attendance note for {{ $x->name }}">
              </div>
            @endforeach
          </div>
          <x-submit class="mt-5">Save class record</x-submit>
        </x-form>
      @else
        <ul class="divide-y divide-sand-100">
          @foreach ($visible as $x)
            @php($a = $s->attendance->firstWhere('user_id', $x->id))
            <li class="flex items-center justify-between px-5 py-3 text-sm"><span>{{ $x->name }}</span>@if ($a)<x-status :s="$a->status" />@else<span class="text-ink-400">Not marked</span>@endif</li>
          @endforeach
        </ul>
      @endif
    </div>

    @if ($s->is_trial && $s->trial)
      @php($t = $s->trial)
      <div class="card rounded-2xl border-gold-300" id="trial">
        <x-card-header title="Free trial — assessment" :subtitle="$manage ? 'First impressions matter. After the class, record the level you found and what you recommend; the academy follows up with the family.' : 'This is a free trial class.'" />
        @if ($manage && in_array($t->status, ['SCHEDULED', 'COMPLETED'], true))
          @php($O = fn ($n, $d) => \App\Support\Ui::old('trial', $n, $d))
          <x-form action="/trials/assess" id="trial" class="grid gap-3 p-5 sm:grid-cols-2">
            <input type="hidden" name="trialId" value="{{ $t->id }}">
            <x-field label="Level found"><input name="levelFound" class="field" value="{{ $O('levelFound', $t->level_found) }}" placeholder="e.g. reads Qaida page 15, weak on makharij" required></x-field>
            <x-field label="Recommendation"><input name="recommendation" class="field" value="{{ $O('recommendation', $t->recommendation) }}" placeholder="e.g. Noorani Qaida, 3 classes/week" required></x-field>
            <x-field label="Family interest">
              <select name="interest" class="field" required>
                <option value="" disabled @selected(!$O('interest', $t->interest))>Choose…</option>
                @foreach (['HIGH' => 'High — keen to start', 'MEDIUM' => 'Medium — thinking about it', 'LOW' => 'Low — unlikely to continue'] as $v => $l)<option value="{{ $v }}" @selected($O('interest', $t->interest) === $v)>{{ $l }}</option>@endforeach
              </select>
            </x-field>
            <x-field label="Notes for the academy" class="sm:col-span-2"><textarea name="teacherNotes" rows="3" class="field" placeholder="How it went, questions the family asked, best times…">{{ $O('teacherNotes', $t->teacher_notes) }}</textarea></x-field>
            <div class="sm:col-span-2"><x-submit>{{ $t->status === 'COMPLETED' ? 'Update assessment' : 'Save assessment' }}</x-submit></div>
          </x-form>
        @else
          <div class="p-5 text-sm text-ink-700">{{ $t->status === 'CONVERTED' ? 'This student enrolled after the trial.' : 'Status: ' . $F::label($t->status) }}</div>
        @endif
      </div>
    @endif

    <div class="card rounded-2xl" id="report">
      <x-card-header title="Lesson report" subtitle="What was covered, homework and a rating." />
      <div class="divide-y divide-sand-100">
        @foreach ($visible as $x)
          @php($r = $s->reports->firstWhere('student_id', $x->id))
          @if (!$manage)
            <div class="p-5 text-sm"><p class="font-medium">{{ $x->name }}</p>
              @if ($r)
                <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                  <div><dt class="text-ink-500">Covered</dt><dd>{{ $r->covered }}</dd></div>
                  <div><dt class="text-ink-500">Homework</dt><dd>{{ $r->homework ?? '—' }}</dd></div>
                  <div><dt class="text-ink-500">Rating</dt><dd>{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</dd></div>
                  @if ($r->sabaq)<div><dt class="text-ink-500">Sabaq / Sabqi / Manzil</dt><dd>{{ $r->sabaq }} · {{ $r->sabqi ?? '—' }} · {{ $r->manzil ?? '—' }}</dd></div>@endif
                </dl>
              @else<p class="mt-1 text-ink-500">No report yet.</p>@endif
            </div>
          @else
            @php($fid = 'report-' . $x->id)
            @php($O = fn ($n, $d) => \App\Support\Ui::old($fid, $n, $d))
            <x-form :action="'/classes/' . $s->id . '/report'" :id="$fid" class="space-y-4 p-5">
              <input type="hidden" name="studentId" value="{{ $x->id }}">
              <p class="font-medium">{{ $x->name }}</p>
              @if ($isQuran)
                <div class="grid gap-3 sm:grid-cols-5">
                  <x-field label="Surah" class="sm:col-span-2"><input name="surah" class="field" value="{{ $O('surah', $r?->surah) }}"></x-field>
                  <x-field label="Ayah from"><input name="ayahFrom" type="number" min="1" class="field" value="{{ $O('ayahFrom', $r?->ayah_from) }}"></x-field>
                  <x-field label="Ayah to"><input name="ayahTo" type="number" min="1" class="field" value="{{ $O('ayahTo', $r?->ayah_to) }}"></x-field>
                  <x-field label="Juz"><input name="juz" type="number" min="1" max="30" class="field" value="{{ $O('juz', $r?->juz) }}"></x-field>
                </div>
              @endif
              @if ($s->course->kind === 'HIFZ')
                <div class="grid gap-3 sm:grid-cols-4">
                  <x-field label="Sabaq (new)"><input name="sabaq" class="field" value="{{ $O('sabaq', $r?->sabaq) }}"></x-field>
                  <x-field label="Sabqi (recent)"><input name="sabqi" class="field" value="{{ $O('sabqi', $r?->sabqi) }}"></x-field>
                  <x-field label="Manzil (old)"><input name="manzil" class="field" value="{{ $O('manzil', $r?->manzil) }}"></x-field>
                  <x-field label="Total pages memorised"><input name="pagesMemorized" type="number" step="0.1" min="0" class="field" value="{{ $O('pagesMemorized', $r?->pages_memorized) }}"></x-field>
                </div>
              @endif
              @unless ($isQuran)
                <div class="grid gap-3 sm:grid-cols-3">
                  <x-field label="Lesson" class="sm:col-span-2"><input name="lessonTitle" class="field" value="{{ $O('lessonTitle', $r?->lesson_title) }}"></x-field>
                  <x-field label="Grade"><input name="grade" class="field" value="{{ $O('grade', $r?->grade) }}" placeholder="A, B+…"></x-field>
                </div>
              @endunless
              <div class="grid gap-3 sm:grid-cols-[1fr_1fr_140px]">
                <x-field label="Covered"><textarea name="covered" rows="2" class="field" required>{{ $O('covered', $r?->covered) }}</textarea></x-field>
                <x-field label="Homework"><textarea name="homework" rows="2" class="field">{{ $O('homework', $r?->homework) }}</textarea></x-field>
                <x-field label="Rating"><select name="rating" class="field">@foreach ([5 => 'Excellent', 4 => 'Very good', 3 => 'Good', 2 => 'Fair', 1 => 'Needs work'] as $n => $l)<option value="{{ $n }}" @selected((int) $O('rating', $r?->rating ?? 4) === $n)>{{ $n }} — {{ $l }}</option>@endforeach</select></x-field>
              </div>
              <x-submit variant="secondary">{{ $r ? 'Update report' : 'Save report' }}</x-submit>
            </x-form>
          @endif
        @endforeach
      </div>
    </div>
  </div>

  <div class="space-y-6">
    @if ($seeArtifacts)
      <div class="card rounded-2xl">
        <x-card-header title="Recording and notes" :subtitle="$s->artifacts_synced_at ? 'Synced ' . $F::dt($s->artifacts_synced_at, $u->timezone, 'j M, g:i A') : 'Pulled from Google Drive after class'" />
        <div class="space-y-3 p-5 text-sm">
          @foreach ([['video', 'Recording', $s->recording_url], ['file-text', 'Transcript', $s->transcript_url], ['sparkles', 'Gemini notes', $s->notes_url]] as [$ic, $lbl, $href])
            <div class="flex items-center gap-2"><span class="text-brand-600"><x-icon :name="$ic" /></span><span class="flex-1">{{ $lbl }}</span>
              @if ($href)<a href="{{ $href }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">Open</a>@else<span class="text-ink-400">Not available</span>@endif</div>
          @endforeach
          <div class="flex flex-wrap gap-2 pt-2">
            <a href="/audits/{{ $s->id }}" class="rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-800 hover:bg-brand-100">Open audit</a>
            @if ($admin && $s->meet_code)<x-form :action="'/classes/' . $s->id . '/sync'" id="sync"><x-submit size="sm" variant="outline"><x-icon name="refresh-cw" class="h-3 w-3" /> Sync now</x-submit></x-form>@endif
          </div>
        </div>
      </div>
    @endif

    @if ($manage && $s->status === 'SCHEDULED')
      <div class="card rounded-2xl">
        <x-card-header title="Reschedule" />
        <x-form :action="'/classes/' . $s->id . '/reschedule'" id="reschedule" class="space-y-3 p-5">
          <div class="grid grid-cols-2 gap-2">
            <input type="date" name="date" class="field" value="{{ \App\Support\Ui::old('reschedule', 'date', $localDate) }}" aria-label="New date" required>
            <input type="time" name="time" class="field" value="{{ \App\Support\Ui::old('reschedule', 'time', $localTime) }}" aria-label="New time" required>
          </div>
          @include('partials.timezone-select', ['value' => $u->timezone])
          <input name="reason" class="field" placeholder="Reason (required)" aria-label="Reason" required>
          <x-submit variant="secondary" class="w-full">Reschedule</x-submit>
        </x-form>
      </div>
      <div class="card rounded-2xl">
        <x-card-header title="Cancel class" />
        <x-form :action="'/classes/' . $s->id . '/cancel'" id="cancel" class="space-y-3 p-5" confirm="Cancel this class? Students and guardians will be notified.">
          <input name="reason" class="field" placeholder="Reason (required)" aria-label="Reason" required>
          @if ($s->series_id)
            <select name="scope" class="field" aria-label="Which classes"><option value="one">Only this class</option><option value="series">This and all later classes in the series</option></select>
          @endif
          <x-submit variant="danger" class="w-full">Cancel class</x-submit>
        </x-form>
      </div>
    @endif
    @if ($manage && ($s->status === 'CANCELLED' || $s->attendance->contains(fn ($a) => in_array($a->status, ['ABSENT', 'EXCUSED', 'TEACHER_ABSENT'], true))))
      <div class="card rounded-2xl">
        <x-card-header title="Schedule make-up class" />
        <x-form :action="'/classes/' . $s->id . '/makeup'" id="makeup" class="space-y-3 p-5">
          <div class="grid grid-cols-2 gap-2">
            <input type="date" name="date" class="field" aria-label="Make-up date" required>
            <input type="time" name="time" class="field" value="{{ $localTime }}" aria-label="New time" required>
          </div>
          @include('partials.timezone-select', ['value' => $u->timezone])
          <input name="reason" class="field" placeholder="Reason (required)" aria-label="Reason" required>
          <x-submit variant="secondary" class="w-full">Create make-up</x-submit>
        </x-form>
      </div>
    @endif

    <div class="card rounded-2xl">
      <x-card-header title="Change log" />
      @if ($s->changes->isEmpty())<x-empty>No changes.</x-empty>@else
        <ul class="divide-y divide-sand-100 text-sm">
          @foreach ($s->changes->sortByDesc('created_at') as $c)
            <li class="px-5 py-3">
              <p><x-badge :tone="$c->type === 'CANCEL' ? 'red' : ($c->type === 'MAKEUP' ? 'violet' : 'amber')">{{ $F::label($c->type) }}</x-badge> <span class="text-ink-500">by {{ $c->by->name }}</span></p>
              <p class="mt-1">{{ $c->reason }}</p>
              @if ($c->to_start)<p class="text-xs text-ink-500">{{ $F::dt($c->from_start, $u->timezone, 'j M g:i A') }} → {{ $F::dt($c->to_start, $u->timezone, 'j M g:i A') }}</p>@endif
              <p class="text-xs text-ink-400">{{ $F::dt($c->created_at, $u->timezone) }}</p>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
  </div>
</div>
@endsection
