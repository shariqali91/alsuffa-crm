@php($F = \App\Support\Fmt::class)
@php($s = $p['student'])
@extends('pdf.frame', ['docTitle' => 'PROGRESS REPORT', 'meta' => [$p['monthLabel'], $s->name]])
@section('content')
<table style="width:100%"><tr>
  <td><div class="label">Student</div><div style="font-size:12px">{{ $s->name }}</div><div class="muted">{{ $s->studentEnrollments->pluck('course.name')->join(', ') }}</div></td>
  <td style="text-align:right"><div class="label">Teacher</div><div>{{ $s->studentEnrollments->pluck('teacher.name')->unique()->join(', ') }}</div></td>
</tr></table>
<table style="width:100%;margin-top:16px;border-collapse:separate;border-spacing:6px 0"><tr>
  @foreach ([['Attendance', ($p['attendanceRate'] ?? '—') . '%'], ['Present', $p['present']], ['Absent', $p['absent']], ['Avg rating', ($p['avgRating'] ?? '—') . ' / 5']] as [$l, $v])
    <td class="box" style="width:25%"><div class="label">{{ $l }}</div><div style="font-size:14px;font-weight:bold;color:#252c41">{{ $v }}</div></td>
  @endforeach
</tr></table>
@if ($p['hifz'])
  <h2>Hifz position</h2>
  <table class="t"><tr><th>Current</th><th>Juz</th><th>Pages</th><th>Sabqi</th><th>Manzil</th></tr>
    <tr><td>{{ $p['hifz']->surah }} {{ $p['hifz']->ayah_to }}</td><td>{{ $p['hifz']->juz ?? '—' }}</td><td>{{ $p['hifz']->pages_memorized }} / 604</td><td>{{ $p['hifz']->sabqi ?? '—' }}</td><td>{{ $p['hifz']->manzil ?? '—' }}</td></tr></table>
@endif
<h2>Lessons this month</h2>
@if ($p['reports']->count())
  <table class="t"><tr><th style="width:14%">Date</th><th style="width:18%">Course</th><th style="width:36%">Covered</th><th style="width:22%">Homework</th><th class="r">Rating</th></tr>
    @foreach ($p['reports'] as $r)<tr><td>{{ $F::date($r->date, $s->timezone) }}</td><td>{{ $r->course->name }}</td><td>{{ $r->covered }}</td><td>{{ $r->homework }}</td><td class="r">{{ $r->rating }}/5</td></tr>@endforeach
  </table>
@else<p class="muted">No lesson reports this month.</p>@endif
@endsection
