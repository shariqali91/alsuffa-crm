@extends('layouts.auth', ['title' => 'Student enrollment', 'heading' => 'Student enrollment', 'subheading' => "Tell us about the student. We'll review and reply within 2 working days.", 'wide' => true])
@section('content')
<div class="card rounded-2xl p-6 sm:p-8">
  <x-form action="/enroll/student" id="enroll" class="space-y-8">
    <fieldset class="space-y-4"><legend class="mb-1 font-display text-lg font-semibold text-ink-900">Account</legend>@include('partials.account-fields')</fieldset>
    <fieldset class="space-y-4 border-t border-sand-200 pt-6"><legend class="mb-1 font-display text-lg font-semibold text-ink-900">Student</legend>
      <div class="grid gap-4 sm:grid-cols-3">
        <x-field label="Age"><input name="age" type="number" min="3" max="100" class="field" value="{{ old('age') }}" required></x-field>
        <x-field label="Gender"><select name="gender" class="field" required><option value="" disabled @selected(!old('gender'))>Choose…</option><option value="MALE" @selected(old('gender') === 'MALE')>Male</option><option value="FEMALE" @selected(old('gender') === 'FEMALE')>Female</option></select></x-field>
        <x-field label="Course"><select name="courseId" class="field" required><option value="" disabled @selected(!old('courseId', $chosen))>Choose…</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected(old('courseId', $chosen) === $c->id)>{{ $c->name }}</option>@endforeach</select></x-field>
      </div>
      <x-field label="Current level" hint="For example: complete beginner, Qaida page 20, reads fluently, 3 Juz memorised"><input name="currentLevel" class="field" value="{{ old('currentLevel') }}"></x-field>
      <div><p class="text-sm font-medium text-ink-800">Preferred days</p>
        <div class="mt-2 flex flex-wrap gap-2">
          @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-sand-300 px-3 py-1.5 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50"><input type="checkbox" name="preferredDays[]" value="{{ $d }}" @checked(in_array($d, old('preferredDays', []))) class="accent-brand-700"> {{ $d }}</label>
          @endforeach
        </div>
      </div>
      <x-field label="Preferred times (your local time)"><input name="preferredTimes" class="field" value="{{ old('preferredTimes') }}" placeholder="e.g. weekdays after 5pm"></x-field>
    </fieldset>
    <fieldset class="space-y-4 border-t border-sand-200 pt-6"><legend class="mb-1 font-display text-lg font-semibold text-ink-900">Parent or guardian</legend>
      <p class="text-sm text-ink-500">Required for students under 18. We send class updates and fees to this contact.</p>
      <div class="grid gap-4 sm:grid-cols-2">
        <x-field label="Name"><input name="guardianName" class="field" value="{{ old('guardianName') }}"></x-field>
        <x-field label="Relation"><input name="guardianRelation" class="field" value="{{ old('guardianRelation') }}" placeholder="Father, mother…"></x-field>
        <x-field label="Email"><input name="guardianEmail" type="email" class="field" value="{{ old('guardianEmail') }}"></x-field>
        <x-field label="Phone / WhatsApp"><input name="guardianPhone" type="tel" class="field" value="{{ old('guardianPhone') }}"></x-field>
      </div>
    </fieldset>
    <fieldset class="space-y-4 border-t border-sand-200 pt-6"><legend class="mb-1 font-display text-lg font-semibold text-ink-900">Free trial class</legend>
      <label class="flex items-start gap-3 rounded-xl border border-gold-300 bg-gold-200/30 p-4 text-sm text-ink-800"><input type="checkbox" name="trial" value="1" @checked(old('_form') ? old('trial') : true) class="mt-1 accent-brand-700">
        <span><strong>Start with a free trial class.</strong> We'll match you with a teacher and send you the time. No payment until you decide to continue.</span></label>
      <label class="flex items-center gap-3 text-sm text-ink-800"><input type="checkbox" name="preferFemaleTeacher" value="1" @checked(old('preferFemaleTeacher')) class="accent-brand-700"> I would prefer a female teacher</label>
    </fieldset>
    <fieldset class="space-y-4 border-t border-sand-200 pt-6"><legend class="mb-1 font-display text-lg font-semibold text-ink-900">Recording and privacy</legend>
      <p class="rounded-lg bg-sand-100 p-4 text-sm leading-relaxed text-ink-700">{{ $consent }}</p>
      <label class="flex items-start gap-3 text-sm text-ink-800"><input type="checkbox" name="consent" value="1" class="mt-1 accent-brand-700" required> I agree to classes being recorded and transcribed as described. If the student is under 18, I am their parent or guardian and give consent for them.</label>
    </fieldset>
    <x-submit class="w-full sm:w-auto">Submit application</x-submit>
  </x-form>
</div>
@endsection
