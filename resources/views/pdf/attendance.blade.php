@php($F = \App\Support\Fmt::class)
@extends('pdf.frame', ['docTitle' => 'ATTENDANCE', 'meta' => ["$from to $to", $rows->count() . ' records']])
@section('content')
<h2 style="margin-top:0">Summary</h2>
<table class="t"><tr><th>Student</th><th class="r">Present</th><th class="r">Late</th><th class="r">Absent</th><th class="r">Excused</th><th class="r">Other</th><th class="r">Rate</th></tr>
  @foreach ($summary as $s)<tr><td>{{ $s['name'] }}</td><td class="r">{{ $s['counts']['PRESENT'] ?? 0 }}</td><td class="r">{{ $s['counts']['LATE'] ?? 0 }}</td><td class="r">{{ $s['counts']['ABSENT'] ?? 0 }}</td><td class="r">{{ $s['counts']['EXCUSED'] ?? 0 }}</td><td class="r">{{ ($s['counts']['TEACHER_ABSENT'] ?? 0) + ($s['counts']['CANCELLED'] ?? 0) }}</td><td class="r">{{ $s['rate'] !== null ? $s['rate'] . '%' : '—' }}</td></tr>@endforeach
</table>
<h2>Records</h2>
<table class="t"><tr><th>Date</th><th>Student</th><th>Course</th><th>Teacher</th><th>Status</th></tr>
  @foreach ($rows as $r)<tr><td>{{ $F::dt($r->session->start_at, $tz, 'j M Y g:i A') }}</td><td>{{ $r->user->name }}</td><td>{{ $r->session->course->name }}</td><td>{{ $r->session->teacher->name }}</td><td>{{ $F::label($r->status) }}</td></tr>@endforeach
</table>
@endsection
