{{-- A teacher's application details, for the office: education, experience, English and the Qirat sample. $tp: TeacherProfile · $courseNames: string --}}
@php($TP = \App\Models\TeacherProfile::class)
@if ($tp->qirat_upload_id)
  <div class="mt-3 rounded-xl border border-sand-200 bg-sand-50 p-3">
    <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-ink-500 uppercase"><x-icon name="mic-vocal" class="h-3.5 w-3.5" /> Qirat sample</p>
    <audio controls preload="metadata" src="/files/{{ $tp->qirat_upload_id }}" class="w-full"></audio>
  </div>
@endif
<dl class="mt-3 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
  @foreach ([
    ['Education', trim(($TP::EDUCATION[$tp->education_level] ?? '') . ($tp->education ? ' · ' . $tp->education : ''), ' ·')],
    ['Teaching experience', trim(($tp->experience_years !== null ? ($TP::EXPERIENCE[$tp->experience_years] ?? $tp->experience_years . ' years') : '') . ($tp->experience ? ' · ' . $tp->experience : ''), ' ·')],
    ['English', $tp->english_level ? $TP::ENGLISH[$tp->english_level][0] ?? $tp->english_level : null],
    ['Courses', $courseNames], ['Availability', $tp->availability], ['Ijazah / certificates', $tp->ijazah],
    ['Qualifications', $tp->qualifications], ['About', $tp->bio],
  ] as [$k, $v])
    @if ($v || in_array($k, ['Education', 'Teaching experience', 'English'], true))
      <div><dt class="text-ink-500">{{ $k }}</dt><dd class="whitespace-pre-line text-ink-800">{{ $v ?: '—' }}</dd></div>
    @endif
  @endforeach
  @if ($tp->cv_upload_id)<div><dt class="text-ink-500">CV</dt><dd><a class="text-brand-700 hover:underline" href="/files/{{ $tp->cv_upload_id }}" target="_blank">Download CV</a></dd></div>@endif
</dl>
