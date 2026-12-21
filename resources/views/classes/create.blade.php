@extends('layouts.app', ['title' => 'Schedule class'])
@php($O = fn ($n, $d = null) => \App\Support\Ui::old('schedule', $n, $d))
@section('content')
<div class="mx-auto max-w-3xl">
  <x-page-header title="Schedule class" subtitle="Create a one-off or weekly recurring class." />
  @unless ($googleOn)
    <x-notice tone="warn" class="mb-4">Google isn't connected, so classes use the teacher's Meet room (set on the teacher's page). A teacher without one gets no link: connect the academy's Google account in Settings → Google, or add their Meet room.</x-notice>
  @endunless
  <div class="card rounded-2xl p-6">
    <x-form action="/classes" id="schedule" class="space-y-6" x-data="{ mode: '{{ $O('mode', 'enrollment') }}', repeat: '{{ $O('repeat', 'weekly') }}' }">
      <input type="hidden" name="mode" :value="mode">
      <div class="flex gap-1 rounded-xl bg-sand-100 p-1 text-sm sm:w-fit">
        <button type="button" @click="mode = 'enrollment'" :class="mode === 'enrollment' ? 'bg-white font-medium shadow-sm' : 'text-ink-500'" class="flex-1 rounded-lg px-4 py-1.5">One-to-one</button>
        <button type="button" @click="mode = 'group'" :class="mode === 'group' ? 'bg-white font-medium shadow-sm' : 'text-ink-500'" class="flex-1 rounded-lg px-4 py-1.5">Group class</button>
      </div>
      <div x-show="mode === 'enrollment'">
        <x-field label="Student enrolment" hint="Teacher and course come from the enrolment.">
          <select name="enrollmentId" class="field" :required="mode === 'enrollment'" :disabled="mode !== 'enrollment'">
            <option value="" disabled @selected(!$O('enrollmentId', $defaultEnrollment))>Choose…</option>
            @foreach ($enrollments as $e)<option value="{{ $e->id }}" @selected($O('enrollmentId', $defaultEnrollment) === $e->id)>{{ $e->student->name }} — {{ $e->course->name }} with {{ $e->teacher->name }}</option>@endforeach
          </select>
        </x-field>
      </div>
      <div class="grid gap-4 sm:grid-cols-2" x-show="mode === 'group'" x-cloak>
        <x-field label="Teacher"><select name="teacherId" class="field" :disabled="mode !== 'group'"><option value="">Choose…</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($O('teacherId') === $t->id)>{{ $t->name }}</option>@endforeach</select></x-field>
        <x-field label="Course"><select name="courseId" class="field" :disabled="mode !== 'group'"><option value="">Choose…</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected($O('courseId') === $c->id)>{{ $c->name }}</option>@endforeach</select></x-field>
        <x-field label="Students" hint="Hold Ctrl / Cmd to pick several" class="sm:col-span-2">
          <select name="studentIds[]" multiple class="field h-40" :disabled="mode !== 'group'">@foreach ($students as $s)<option value="{{ $s->id }}" @selected(in_array($s->id, (array) $O('studentIds', [])))>{{ $s->name }} ({{ $s->timezone }})</option>@endforeach</select>
        </x-field>
      </div>
      <x-field label="Title (optional)"><input name="title" class="field" value="{{ $O('title') }}" placeholder="Defaults to course and student name"></x-field>
      <div class="grid gap-4 sm:grid-cols-4">
        <x-field label="Start date"><input type="date" name="date" class="field" min="{{ now()->format('Y-m-d') }}" value="{{ $O('date', now()->format('Y-m-d')) }}" required></x-field>
        <x-field label="Time"><input type="time" name="time" class="field" value="{{ $O('time', '17:00') }}" required></x-field>
        <x-field label="Time zone of this time">@include('partials.timezone-select', ['value' => $O('timezone', $u->timezone)])</x-field>
        <x-field label="Duration"><select name="durationMin" class="field">@foreach ([20, 30, 45, 60, 90] as $m)<option value="{{ $m }}" @selected((int) $O('durationMin', 30) === $m)>{{ $m }} minutes</option>@endforeach</select></x-field>
      </div>
      <div class="space-y-3 rounded-xl border border-sand-200 p-4">
        <div class="flex gap-4 text-sm">
          <label class="flex items-center gap-2"><input type="radio" name="repeat" value="none" x-model="repeat" class="accent-brand-700"> One-off</label>
          <label class="flex items-center gap-2"><input type="radio" name="repeat" value="weekly" x-model="repeat" class="accent-brand-700"> Repeats weekly</label>
        </div>
        <div class="flex flex-wrap items-end gap-4" x-show="repeat === 'weekly'">
          <div class="flex flex-wrap gap-2">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)
              <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-sand-300 px-2.5 py-1 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                <input type="checkbox" name="days[]" value="{{ $d }}" @checked(in_array($d, (array) $O('days', ['Mon', 'Wed', 'Fri']))) class="accent-brand-700"> {{ $d }}
              </label>
            @endforeach
          </div>
          <x-field label="For how many weeks"><input type="number" name="weeks" min="1" max="26" value="{{ $O('weeks', 4) }}" class="field w-24"></x-field>
        </div>
      </div>
      <p class="text-sm text-ink-500">Each class gets its own Google Meet link and a calendar invite is sent to the teacher, student and guardian.</p>
      <x-submit>Create classes</x-submit>
    </x-form>
  </div>
</div>
@endsection
