@extends('layouts.base', ['title' => null])
@php($AUD = ['online-quran' => 'All ages', 'nazra' => 'Kids & adult beginners', 'tajweed' => 'Male & female tutors', 'hifz' => 'Full-time or part-time', 'tafseer' => 'English or Urdu', 'islamic-studies' => 'Children', 'arabic' => 'Kids & adults', 'namaz' => 'Learning to pray'])
@php($ICON = fn ($c) => ['tafseer' => 'scroll-text', 'namaz' => 'hand-heart', 'nazra' => 'sparkles', 'online-quran' => 'book-open'][$c->slug] ?? ['QURAN' => 'book-open', 'HIFZ' => 'brain', 'TAJWEED' => 'mic-vocal', 'ARABIC' => 'languages', 'ISLAMIC_STUDIES' => 'scroll-text'][$c->kind] ?? 'book-open')
@section('body')
<div class="bg-sand-50">
  <section class="pattern-bg relative overflow-hidden bg-brand-900">
    <header class="absolute inset-x-0 top-0 z-10">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6">
        <a href="/" aria-label="Al-Suffa Islamic Academy home"><x-logo variant="gold" class="h-16 w-auto sm:h-20" eager /></a>
        <nav class="flex items-center gap-2">
          <a href="/enroll/teacher" class="hidden px-3 py-2 text-sm text-brand-100 hover:text-white sm:block">Teach with us</a>
          @auth<a href="/dashboard" class="btn border border-white/30 bg-white/10 text-white hover:bg-white/20">Dashboard</a>@else<a href="/login" class="btn border border-white/30 bg-white/10 text-white hover:bg-white/20">Sign in</a>@endauth
        </nav>
      </div>
    </header>
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-32 pb-24 sm:px-6 lg:grid-cols-[1.2fr_1fr] lg:pt-40">
      <div>
        <p class="font-arabic text-2xl text-gold-300" lang="ar" dir="rtl">اقْرَأْ بِاسْمِ رَبِّكَ الَّذِي خَلَقَ</p>
        <h1 class="mt-4 font-display text-4xl leading-tight font-semibold text-white sm:text-5xl lg:text-6xl">Learn the Quran online with teachers you can trust</h1>
        <p class="mt-5 max-w-xl text-lg text-brand-100">Quran reading, Tajweed, Hifz, Arabic and Islamic Studies for children and adults, live and one-to-one.</p>
        <div class="mt-8 flex flex-wrap gap-3">
          <a href="/enroll/student" class="btn btn-gold px-5 py-3 text-base">Enroll as a student</a>
          <a href="/enroll/teacher" class="btn border border-white/30 bg-transparent px-5 py-3 text-base text-white hover:bg-white/10">Apply to teach</a>
        </div>
        <p class="mt-6 text-sm text-brand-200">Free assessment class. Classes begin after approval, usually within 2 days.</p>
      </div>
      <div class="card rounded-2xl hidden border-white/10 bg-white/5 p-6 text-white backdrop-blur lg:block">
        <p class="text-xs tracking-widest text-gold-300 uppercase">Today</p>
        @foreach ([['5:00 pm', 'Hifz — Surah An-Naba', 'Qari Abdullah'], ['5:45 pm', 'Tajweed — Rules of Noon Sakinah', 'Ustadha Maryam'], ['7:00 pm', 'Arabic — Verbal sentences', 'Shaykh Yusuf']] as [$t, $c, $who])
          <div class="mt-4 flex items-center gap-4 rounded-xl bg-white/5 p-4">
            <span class="font-display text-xl text-gold-300">{{ $t }}</span>
            <span class="flex-1"><span class="block font-medium">{{ $c }}</span><span class="text-sm text-brand-200">{{ $who }}</span></span>
            <span class="rounded-lg bg-gold-400 px-3 py-1.5 text-xs font-semibold text-brand-900">Join</span>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <section id="courses" class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-xs font-semibold tracking-[0.2em] text-gold-600 uppercase">Our courses</p>
        <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900">Choose a course to start</h2>
        <p class="mt-2 max-w-2xl text-ink-500">Live, one-to-one classes with certified teachers, with flexible timings and female teachers available. Every course starts with a free trial class.</p>
      </div>
      <a href="/enroll/student" class="btn btn-outline">Book a free trial</a>
    </div>
    <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      @foreach ($courses as $c)
        <li><a href="/enroll/student?course={{ $c->slug }}&trial=1" class="group flex h-full flex-col rounded-2xl border border-sand-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-gold-400 hover:shadow-[0_8px_24px_-12px_rgba(37,44,65,0.35)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
          <div class="flex items-start justify-between gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-800 text-gold-300"><x-icon :name="$ICON($c)" class="h-5 w-5" /></span>
            @if ($c->name_ur)<span class="font-urdu text-sm leading-loose text-brand-600" lang="ur" dir="rtl">{{ $c->name_ur }}</span>@endif
          </div>
          <h3 class="mt-4 leading-snug font-semibold text-ink-900">{{ $c->name }}</h3>
          <p class="mt-1.5 flex-1 text-sm leading-relaxed text-ink-500">{{ $c->description }}</p>
          <div class="mt-4 flex items-center justify-between gap-2">
            <span class="min-w-0 truncate rounded-full bg-sand-100 px-2.5 py-0.5 text-xs text-ink-700">{{ $AUD[$c->slug] ?? 'Kids & adults' }}</span>
            <span class="flex shrink-0 items-center gap-1 text-xs font-semibold whitespace-nowrap text-brand-700 group-hover:text-gold-600">Free trial <x-icon name="arrow-right" class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" /></span>
          </div>
        </a></li>
      @endforeach
    </ul>
  </section>

  <section class="border-y border-sand-200 bg-white">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-20 sm:grid-cols-2 sm:px-6 lg:grid-cols-3">
      @foreach ([
        ['video', 'Live one-to-one classes', 'Every class runs on Google Meet with a link created for you. Join from your dashboard in one click.'],
        ['clock-3', 'Your time zone', 'Pick the days and times that suit you. Schedules show in your local time, wherever you live.'],
        ['chart-line', 'Progress you can see', 'Teachers log Sabaq, Sabqi and Manzil after each class. Parents get a monthly report.'],
        ['shield-check', 'Safe and reviewed', 'Classes are recorded and reviewed by the academy for quality and safeguarding.'],
        ['book-open-check', 'Qualified teachers', 'Huffaz and scholars with Ijazah, including female teachers for sisters and children.'],
        ['heart-handshake', 'Fair fees', 'Sibling discounts and scholarships for families who need them.'],
      ] as [$ic, $t, $b])
        <div><x-icon :name="$ic" class="h-6 w-6 text-gold-600" /><h3 class="mt-3 font-semibold text-ink-900">{{ $t }}</h3><p class="mt-1 text-sm leading-relaxed text-ink-500">{{ $b }}</p></div>
      @endforeach
    </div>
  </section>

  <footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-10 text-sm text-ink-500 sm:px-6">
    <div class="space-y-2">
      <p>© {{ \App\Support\Fmt::copyrightYear() }} Al-Suffa Islamic Academy</p>
      <p class="flex flex-wrap gap-4">
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $a['phone']) }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 hover:text-ink-900"><x-icon name="message-circle" /> WhatsApp {{ $a['phone'] }}</a>
        <a href="mailto:{{ $a['email'] }}" class="flex items-center gap-1.5 hover:text-ink-900"><x-icon name="mail" /> {{ $a['email'] }}</a>
      </p>
    </div>
    <div class="flex flex-wrap gap-4">
      <a href="{{ $a['website'] }}" class="hover:text-ink-900">alsuffaislamic.com</a>
      <a href="/privacy" class="hover:text-ink-900">Privacy and recording notice</a>
      <a href="/login" class="hover:text-ink-900">Sign in</a>
    </div>
  </footer>
</div>
@endsection
