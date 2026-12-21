@extends('layouts.auth', ['title' => 'Teach with Al-Suffa', 'heading' => 'Teach with Al-Suffa', 'subheading' => 'Teach Quran online to students around the world. Apply in about 10 minutes. Shortlisted teachers are invited to a short interview.', 'wide' => true])
@php($TP = \App\Models\TeacherProfile::class)
@php($chip = 'flex cursor-pointer items-center gap-2 rounded-lg border border-sand-300 bg-white px-3 py-2 text-sm text-ink-800 hover:border-sand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-900 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500')
@php($legend = 'flex items-center gap-3 font-display text-lg font-semibold text-ink-900')
@php($num = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-900 text-xs font-semibold text-gold-300')
@section('content')
<div class="card rounded-2xl p-6 sm:p-8">

  {{-- What happens after applying --}}
  <ol class="grid gap-3 rounded-xl bg-sand-50 p-4 text-sm sm:grid-cols-3">
    @foreach ([['file-text', 'Apply', 'This form, ideally with a short Qirat recording'], ['message-circle', 'Interview', 'A call on WhatsApp within a few days'], ['graduation-cap', 'Demo class', 'Teach a short trial lesson, then start']] as $i => [$icon, $t, $d])
      <li class="flex items-start gap-3">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-brand-700 ring-1 ring-sand-200"><x-icon :name="$icon" class="h-4 w-4" /></span>
        <span><span class="block font-medium text-ink-900">{{ $i + 1 }}. {{ $t }}</span><span class="text-ink-500">{{ $d }}</span></span>
      </li>
    @endforeach
  </ol>
  <p class="mt-4 text-sm text-ink-500">Every field is required unless it says <em>optional</em>.</p>

  @if (session('form') === 'enroll' && session('error'))
    <x-notice tone="error" class="mt-4">{{ session('error') }} Your answers are kept, but files can't be: please attach your Qirat recording or CV again.</x-notice>
  @endif

  <x-form action="/enroll/teacher" id="enroll" files class="mt-6 space-y-10" :message="false">

    {{-- 1. About you --}}
    <fieldset class="space-y-4">
      <legend class="{{ $legend }}"><span class="{{ $num }}">1</span> About you</legend>
      @include('partials.account-fields', ['phoneRequired' => true])
      <div class="space-y-1.5">
        <p class="label">Gender</p>
        <div class="flex flex-wrap gap-2">
          @foreach (['MALE' => 'Male', 'FEMALE' => 'Female'] as $v => $l)
            <label class="{{ $chip }}"><input type="radio" name="gender" value="{{ $v }}" @checked(old('gender') === $v) class="accent-brand-700" required> {{ $l }}</label>
          @endforeach
        </div>
        <p class="text-xs text-ink-500">Many families ask for a female teacher for girls and women.</p>
      </div>
    </fieldset>

    {{-- 2. Education --}}
    <div class="border-t border-sand-200 pt-8"><fieldset class="space-y-4">
      <legend class="{{ $legend }}"><span class="{{ $num }}">2</span> Academic education</legend>
      <x-field label="Highest education">
        <select name="educationLevel" class="field block sm:w-96" required>
          <option value="" disabled @selected(!old('educationLevel'))>Choose…</option>
          @foreach ($TP::EDUCATION as $v => $l)<option value="{{ $v }}" @selected(old('educationLevel') === $v)>{{ $l }}</option>@endforeach
        </select>
      </x-field>
      <x-field label="Degrees and where you studied" hint="For example: Dars-e-Nizami, Jamia Binoria, 2016 · BA Islamic Studies, University of Karachi, 2019">
        <textarea name="education" rows="3" class="field" minlength="10" maxlength="1000" required>{{ old('education') }}</textarea>
      </x-field>
      <x-field label="Ijazah / sanad / certificates" optional hint="Ijazah in Hafs, Tajweed certificate, Qirat competitions">
        <textarea name="ijazah" rows="2" class="field" maxlength="500">{{ old('ijazah') }}</textarea>
      </x-field>
    </fieldset></div>

    {{-- 3. Teaching experience --}}
    <div class="border-t border-sand-200 pt-8"><fieldset class="space-y-4">
      <legend class="{{ $legend }}"><span class="{{ $num }}">3</span> Teaching experience</legend>
      <div class="space-y-1.5">
        <p class="label">How long have you taught Quran?</p>
        <div class="flex flex-wrap gap-2">
          @foreach ($TP::EXPERIENCE as $v => $l)
            <label class="{{ $chip }}"><input type="radio" name="experienceYears" value="{{ $v }}" @checked(old('experienceYears') === (string) $v) class="accent-brand-700" required> {{ $l }}</label>
          @endforeach
        </div>
      </div>
      <x-field label="Where and whom you have taught" hint="Madrasa, masjid, school or online; children or adults; one-to-one or groups">
        <textarea name="experience" rows="3" class="field" minlength="10" maxlength="1000" required>{{ old('experience') }}</textarea>
      </x-field>
      <div class="space-y-1.5">
        <p class="label">Courses you can teach</p>
        <div class="flex flex-wrap gap-2">
          @foreach ($courses as $c)
            <label class="{{ $chip }}"><input type="checkbox" name="courseIds[]" value="{{ $c->id }}" @checked(in_array($c->id, old('courseIds', []))) class="accent-brand-700"> {{ $c->name }}</label>
          @endforeach
        </div>
      </div>
    </fieldset></div>

    {{-- 4. English --}}
    <div class="border-t border-sand-200 pt-8"><fieldset class="space-y-4">
      <legend class="{{ $legend }}"><span class="{{ $num }}">4</span> English proficiency</legend>
      <p class="text-sm text-ink-500">Many of our students live in the UK, USA, Canada and Australia, so lessons are often explained in English.</p>
      <div class="grid gap-2 sm:grid-cols-2">
        @foreach ($TP::ENGLISH as $v => [$l, $d])
          <label class="{{ $chip }} items-start py-3">
            <input type="radio" name="englishLevel" value="{{ $v }}" @checked(old('englishLevel') === $v) class="mt-1 accent-brand-700" required>
            <span><span class="block font-medium">{{ $l }}</span><span class="text-xs text-ink-500">{{ $d }}</span></span>
          </label>
        @endforeach
      </div>
    </fieldset></div>

    {{-- 5. Qirat --}}
    <div class="border-t border-sand-200 pt-8"><fieldset class="space-y-4">
      <legend class="{{ $legend }}"><span class="{{ $num }}">5</span> Your Qirat <span class="font-sans text-sm font-normal text-ink-400">(optional)</span></legend>
      <p class="text-sm text-ink-500">Recite Surah Al-Fatiha and a few ayat of your choice, for 1 to 3 minutes. Use a quiet room and hold the phone close. Applications with a recording are reviewed first.</p>

      <div x-data="qiratRecorder(180, 20)" class="rounded-xl border border-sand-200 bg-sand-50 p-4 sm:p-5">
        {{-- Idle: one big button --}}
        <div x-show="state === 'idle'" class="flex flex-wrap items-center gap-4">
          <button type="button" @click="start()" class="inline-flex items-center gap-2 rounded-full bg-red-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
            <span class="h-3 w-3 rounded-full bg-white"></span> Start recording
          </button>
          <p class="text-sm text-ink-500">Your browser will ask to use the microphone.</p>
        </div>

        {{-- Recording --}}
        <div x-show="state === 'recording'" x-cloak class="flex flex-wrap items-center gap-4" role="status" aria-live="polite">
          <button type="button" @click="stop()" class="inline-flex items-center gap-2 rounded-full bg-ink-900 px-5 py-3 text-sm font-semibold text-white hover:bg-ink-800">
            <span class="h-3 w-3 rounded-sm bg-white"></span> Stop
          </button>
          <span class="flex items-center gap-2 text-sm font-medium text-red-700"><span class="h-2.5 w-2.5 animate-pulse rounded-full bg-red-600"></span> Recording <span class="tabular-nums" x-text="clock"></span> <span class="font-normal text-ink-400">/ 3:00</span></span>
        </div>

        {{-- Ready: listen back --}}
        <div x-show="state === 'ready'" x-cloak class="space-y-3">
          <p class="flex items-center gap-2 text-sm font-medium text-emerald-800"><x-icon name="circle-check" class="h-4 w-4" /> <span x-text="name"></span></p>
          <audio x-bind:src="url" controls class="w-full"></audio>
          <button type="button" @click="reset()" class="text-sm font-medium text-brand-700 hover:underline">Record again</button>
        </div>

        <p x-show="state === 'denied'" x-cloak class="text-sm text-ink-700">The microphone is blocked. Allow it in your browser's address bar and try again, or upload a recording below.</p>
        <p x-show="state === 'unsupported'" x-cloak class="text-sm text-ink-700">This browser can't record. Upload a recording from your phone below.</p>

        {{-- Upload instead (same field as the recorder) --}}
        <div x-show="state !== 'recording' && state !== 'ready'" class="mt-4 border-t border-sand-200 pt-4">
          <label class="block space-y-1.5">
            <span class="text-sm text-ink-700">Or upload a recording <span class="text-ink-400">· MP3, M4A, WAV or voice note, up to 6 MB</span></span>
            <input x-ref="file" name="qirat" type="file" accept="audio/*,.m4a,.mp3,.wav,.ogg,.opus,.webm" data-max="6291456" @change="picked()" class="field bg-white">
          </label>
        </div>
        <p x-show="error" x-text="error" x-cloak role="alert" class="mt-3 text-sm font-medium text-red-700"></p>
      </div>
    </fieldset></div>

    {{-- 6. Availability --}}
    <div class="border-t border-sand-200 pt-8"><fieldset class="space-y-4">
      <legend class="{{ $legend }}"><span class="{{ $num }}">6</span> Availability</legend>
      <x-field label="When can you teach?" hint="Days and hours in your own time zone, for example: Mon–Fri 4 pm–10 pm, Sat–Sun mornings">
        <input name="availability" class="field" value="{{ old('availability') }}" minlength="3" maxlength="500" required>
      </x-field>
      <x-field label="About you" optional hint="A few lines families will read: your teaching style and what you enjoy teaching">
        <textarea name="bio" rows="3" class="field" maxlength="1000">{{ old('bio') }}</textarea>
      </x-field>
      <x-field label="CV" optional hint="PDF or Word, up to 4 MB">
        <input name="cv" type="file" accept=".pdf,.doc,.docx" class="field">
      </x-field>
    </fieldset></div>

    <div class="space-y-4 border-t border-sand-200 pt-8">
      <label class="flex items-start gap-3 text-sm text-ink-700">
        <input type="checkbox" name="declaration" value="1" @checked(old('declaration')) class="mt-0.5 h-4 w-4 accent-brand-700" required>
        <span>The information I've given is true. I agree the academy may keep my recording and documents to review my application. <a href="/privacy" class="text-brand-700 hover:underline" target="_blank">Privacy notice</a></span>
      </label>
      <x-submit class="w-full py-3 sm:w-auto sm:px-8">Submit application</x-submit>
    </div>
  </x-form>
</div>
@endsection
