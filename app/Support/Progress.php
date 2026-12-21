<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\LessonReport;
use App\Models\User;

class Progress
{
    /** Everything in a student's monthly report: shared by the PDF, the parent share link and the WhatsApp message. */
    public static function load(string $studentId, string $period): ?array
    {
        $student = User::with(['studentEnrollments' => fn ($q) => $q->where('status', 'ACTIVE')->with('course', 'teacher'), 'studentProfile.parent'])->find($studentId);
        if (!$student) return null;
        [$start, $end] = Fmt::monthRange($period);
        $att = Attendance::where('user_id', $studentId)->whereHas('session', fn ($q) => $q->where('start_at', '>=', $start)->where('start_at', '<', $end))->pluck('status');
        $reports = LessonReport::with('course')->where('student_id', $studentId)->where('date', '>=', $start)->where('date', '<', $end)->orderBy('date')->get();
        $count = fn ($s) => $att->filter(fn ($x) => $x === $s)->count();
        $hifz = $reports->reverse()->first(fn ($r) => $r->pages_memorized !== null);
        $lastQuran = $reports->reverse()->first(fn ($r) => $r->surah);
        $last = $reports->last();
        return [
            'student' => $student, 'period' => $period, 'monthLabel' => Fmt::monthLabel($period),
            'attendanceRate' => Stats::rate(array_count_values($att->all())),
            'present' => $count('PRESENT') + $count('LATE'), 'absent' => $count('ABSENT'),
            'classes' => $att->reject(fn ($s) => $s === 'CANCELLED')->count(),
            'reports' => $reports, 'hifz' => $hifz,
            'position' => $lastQuran ? $lastQuran->surah . ($lastQuran->ayah_from ? " {$lastQuran->ayah_from}–" . ($lastQuran->ayah_to ?? '') : '') : null,
            'lastLesson' => $last?->lesson_title ?? $last?->covered,
            'avgRating' => $reports->count() ? round($reports->avg('rating'), 1) : null,
        ];
    }

    /** Ready-made WhatsApp message for parents. */
    public static function message(array $p, string $link): string
    {
        $first = $p['student']->firstName() ?: 'your child';
        $lines = ['Assalamu alaikum,', '', "{$first}'s {$p['monthLabel']} report from " . Settings::get('academy.name') . ':',
            '• Attendance: ' . ($p['attendanceRate'] !== null ? "{$p['attendanceRate']}%" : '—') . " ({$p['present']} attended, {$p['absent']} missed)"];
        if ($p['position']) $lines[] = "• Current lesson: {$p['position']}";
        if ($p['hifz']?->pages_memorized !== null && $p['hifz']) $lines[] = "• Pages memorised: {$p['hifz']->pages_memorized} of 604";
        if (!$p['position'] && $p['lastLesson']) $lines[] = "• Latest lesson: {$p['lastLesson']}";
        if ($p['avgRating'] !== null) $lines[] = "• Average lesson rating: {$p['avgRating']}/5";
        array_push($lines, '', "Full report (PDF): $link", '', 'JazakAllah khair.');
        return implode("\n", $lines);
    }

    /** Digits-only international number for wa.me, or null. Local Pakistani numbers (03…) become 92…. */
    public static function waNumber(?string $raw): ?string
    {
        if (!$raw) return null;
        $d = preg_replace('/\D/', '', $raw);
        if (str_starts_with($d, '00')) $d = substr($d, 2);
        if (str_starts_with($d, '03') && strlen($d) === 11) $d = '92' . substr($d, 1);
        return strlen($d) >= 8 ? $d : null;
    }

    /** Guardian / parent phone for a student. */
    public static function familyPhone(User $s): ?string
    {
        $sp = $s->studentProfile;
        return $sp?->parent?->phone ?? $sp?->guardian_phone ?? $s->phone;
    }
}
