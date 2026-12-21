@extends('layouts.app', ['title' => 'Add account'])
@php($O = fn ($n, $d = null) => \App\Support\Ui::old('newperson', $n, $d))
@php($isStudent = $role === 'STUDENT')
@php($zones = collect(\App\Support\Fmt::TIMEZONES)->merge(array_values(\App\Support\Geo::zoneHints()))->unique()->sort()->values())
@section('content')
<div class="mx-auto max-w-5xl">
  <x-page-header title="Add account" subtitle="Create a sign-in for a teacher or student. You'll get the details to share straight away." />

  {{-- Who is this for? Switching reloads the form for that role. --}}
  <nav class="mb-6 grid max-w-md grid-cols-2 gap-1 rounded-xl bg-sand-100 p-1 text-sm" aria-label="Account type">
    @foreach (['STUDENT' => ['Student', 'users'], 'TEACHER' => ['Teacher', 'graduation-cap']] as $k => [$l, $ic])
      <a href="/people/new?role={{ $k }}" class="flex items-center justify-center gap-2 rounded-lg px-4 py-2 {{ $role === $k ? 'bg-white font-medium text-ink-900 shadow-sm' : 'text-ink-500 hover:text-ink-800' }}" @if($role === $k) aria-current="page" @endif><x-icon :name="$ic" /> {{ $l }}</a>
    @endforeach
  </nav>

  <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
    <x-form action="/people" id="newperson">
      {{-- Alpine state lives on a plain element: Blade directives don't run inside component attributes. --}}
      <div class="space-y-6" x-data="{ tz: @js($O('timezone', 'Asia/Karachi')), hints: @js(\App\Support\Geo::zoneHints()), pw: @js($O('pwMode', 'auto')),
               guess(c) { const z = this.hints[(c || '').trim().toLowerCase()]; if (z) this.tz = z; } }">
      <input type="hidden" name="role" value="{{ $role }}">

      <div class="card rounded-2xl">
        <x-card-header :title="$isStudent ? 'Student' : 'Teacher'" subtitle="The email is what they sign in with." />
        <div class="grid gap-4 p-5 sm:grid-cols-2">
          <x-field label="Full name"><input name="name" class="field" value="{{ $O('name') }}" required autocomplete="off" autofocus></x-field>
          <x-field label="Email"><input name="email" type="email" class="field" value="{{ $O('email') }}" required autocomplete="off"></x-field>
          <x-field label="Phone / WhatsApp" hint="Used to send the sign-in details on WhatsApp"><input name="phone" type="tel" class="field" value="{{ $O('phone') }}" placeholder="+44 7700 900123"></x-field>
          @if ($isStudent)
            <div class="grid grid-cols-2 gap-4">
              <x-field label="Age"><input name="age" type="number" min="3" max="100" class="field" value="{{ $O('age') }}"></x-field>
              <x-field label="Gender"><select name="gender" class="field"><option value="">—</option><option value="MALE" @selected($O('gender') === 'MALE')>Male</option><option value="FEMALE" @selected($O('gender') === 'FEMALE')>Female</option></select></x-field>
            </div>
          @endif
        </div>
      </div>

      <div class="card rounded-2xl">
        <x-card-header title="Where they live" subtitle="Shown on the class board. The country also sets the fee currency." />
        <div class="grid gap-4 p-5 sm:grid-cols-3">
          <x-field label="Country">
            <input name="country" list="country-list" class="field" value="{{ $O('country') }}" required autocomplete="off" @change="guess($event.target.value)" @blur="guess($event.target.value)">
            <datalist id="country-list">@foreach (\App\Support\Currency::COUNTRY_SUGGESTIONS as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
          </x-field>
          <x-field label="State / province"><input name="region" class="field" value="{{ $O('region') }}" placeholder="e.g. Texas, Punjab, Ontario" autocomplete="off"></x-field>
          <x-field label="Time zone" hint="Filled in from the country">
            <select name="timezone" class="field" x-model="tz">@foreach ($zones as $z)<option value="{{ $z }}">{{ str_replace('_', ' ', $z) }}</option>@endforeach</select>
          </x-field>
        </div>
      </div>

      @if ($isStudent)
        <div class="card rounded-2xl">
          <x-card-header title="Parent or guardian" subtitle="Needed for students under 18." />
          <div class="grid gap-4 p-5 sm:grid-cols-2">
            <x-field label="Name"><input name="guardianName" class="field" value="{{ $O('guardianName') }}"></x-field>
            <x-field label="Phone / WhatsApp"><input name="guardianPhone" type="tel" class="field" value="{{ $O('guardianPhone') }}"></x-field>
          </div>
        </div>
        <div class="card rounded-2xl">
          <x-card-header title="Place in a class" subtitle="Optional. You can also do this later from the student's page." />
          <div class="grid gap-4 p-5 sm:grid-cols-2">
            <x-field label="Course"><select name="courseId" class="field"><option value="">Not yet</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected($O('courseId') === $c->id)>{{ $c->name }}</option>@endforeach</select></x-field>
            <x-field label="Teacher"><select name="teacherId" class="field"><option value="">Not yet</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($O('teacherId') === $t->id)>{{ $t->name }}</option>@endforeach</select></x-field>
            <x-field label="Usual days and time" class="sm:col-span-2" hint="A note for scheduling, e.g. Mon, Wed, Fri at 5 pm their time"><input name="schedule" class="field" value="{{ $O('schedule') }}"></x-field>
          </div>
        </div>
      @else
        <div class="card rounded-2xl">
          <x-card-header title="Teaching" subtitle="Courses they can take, and how they're paid." />
          <div class="space-y-5 p-5">
            <fieldset>
              <legend class="label mb-2">Courses</legend>
              <div class="flex flex-wrap gap-2">
                @foreach ($courses as $c)
                  <label class="cursor-pointer rounded-full border border-sand-300 bg-white px-3 py-1.5 text-sm text-ink-700 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-700 has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                    <input type="checkbox" name="courseIds[]" value="{{ $c->id }}" class="sr-only" @checked(in_array($c->id, (array) $O('courseIds', []), true))> {{ $c->name }}
                  </label>
                @endforeach
              </div>
            </fieldset>
            @include('partials.pay-fields', ['form' => 'newperson', 'currency' => $payrollCurrency])
          </div>
        </div>
      @endif

      <div class="card rounded-2xl">
        <x-card-header title="Sign-in" subtitle="They'll choose their own password the first time they sign in." />
        <div class="space-y-4 p-5">
          <fieldset class="grid gap-2 sm:grid-cols-2">
            <legend class="sr-only">Password</legend>
            <label class="flex cursor-pointer gap-3 rounded-xl border border-sand-300 p-3 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
              <input type="radio" name="pwMode" value="auto" x-model="pw" class="mt-1 accent-brand-700">
              <span><span class="block text-sm font-medium text-ink-900">Create one for me</span><span class="text-xs text-ink-500">Easy to read out, e.g. Suffa-KmPq-4827</span></span>
            </label>
            <label class="flex cursor-pointer gap-3 rounded-xl border border-sand-300 p-3 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
              <input type="radio" name="pwMode" value="manual" x-model="pw" class="mt-1 accent-brand-700">
              <span><span class="block text-sm font-medium text-ink-900">I'll type one</span><span class="text-xs text-ink-500">At least 8 characters</span></span>
            </label>
          </fieldset>
          <div x-show="pw === 'manual'" x-cloak>
            <x-field label="Temporary password"><input name="password" type="text" class="field font-mono" minlength="8" autocomplete="off" :disabled="pw !== 'manual'" :required="pw === 'manual'"></x-field>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <x-submit><x-icon name="key-round" /> Create account and get sign-in details</x-submit>
        <a href="{{ $isStudent ? '/students' : '/teachers' }}" class="btn btn-ghost">Cancel</a>
      </div>
      </div>
    </x-form>

    {{-- What happens next --}}
    <aside class="space-y-4 lg:sticky lg:top-20 lg:self-start">
      <div class="card rounded-2xl p-5">
        <p class="text-xs font-semibold tracking-wide text-ink-500 uppercase">How it works</p>
        <ol class="mt-4 space-y-4 text-sm">
          @foreach ([['Create the account', 'It is active straight away, with no approval step.'], ['Share the sign-in details', 'Copy them, or send them on WhatsApp in one tap.'], ['They sign in', 'At ' . preg_replace('#^https?://#', '', url('/')) . ', then choose their own password.']] as $i => [$h, $b])
            <li class="flex gap-3">
              <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">{{ $i + 1 }}</span>
              <span><span class="block font-medium text-ink-900">{{ $h }}</span><span class="text-ink-500">{{ $b }}</span></span>
            </li>
          @endforeach
        </ol>
      </div>
      <p class="px-1 text-xs text-ink-500">Lost password? Open the person's page and choose <span class="font-medium text-ink-700">Reset password</span>.</p>
    </aside>
  </div>
</div>
@endsection
