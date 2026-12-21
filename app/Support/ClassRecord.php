<?php

namespace App\Support;

use App\Models\ClassSession;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * What happened in a class, in one place, so the class board, the class page and the KPIs always agree.
 * Teacher presence lives on the class; student presence in `attendance` (both filled from Google Meet,
 * the CRM "Join class" button, or by hand).
 */
class ClassRecord
{
    /** Minutes after the start that still count as on time. */
    public const GRACE = 5;
    /** A class that ran less than this share of its scheduled length counts as ended early. */
    public const SHORT = 0.8;

    public const OUTCOMES = [
        'held' => ['Held', 'green'], 'held_short' => ['Ended early', 'amber'], 'held_partial' => ['Held · some absent', 'amber'],
        'teacher_no_show' => ['Teacher no-show', 'red'], 'student_no_show' => ['Student no-show', 'red'], 'excused' => ['Excused', 'violet'],
        'not_recorded' => ['Not recorded', 'amber'], 'cancelled' => ['Cancelled', 'gray'], 'live' => ['Live now', 'blue'], 'upcoming' => ['Upcoming', 'blue'],
    ];

    /** Groups used by the board's outcome filter and the KPI strip. */
    public const GROUPS = [
        'held' => ['held', 'held_short', 'held_partial'], 'missed' => ['teacher_no_show', 'student_no_show', 'excused'],
        'not_recorded' => ['not_recorded'], 'cancelled' => ['cancelled'], 'upcoming' => ['live', 'upcoming'],
    ];

    /** Minutes the teacher joined after the start (negative = early), or null when unknown. */
    public static function teacherLateBy(ClassSession $s): ?int
    {
        return $s->teacher_joined_at ? (int) round(($s->teacher_joined_at->getTimestamp() - $s->start_at->getTimestamp()) / 60) : null;
    }

    /** ['key' => present|late|absent|unknown|pending, 'label', 'tone', 'detail'] */
    public static function teacher(ClassSession $s, ?string $tz = null): array
    {
        $late = self::teacherLateBy($s);
        $joined = $s->teacher_joined_at ? 'joined ' . Fmt::dt($s->teacher_joined_at, $tz ?? 'UTC', 'g:i A') : null;
        $mins = $s->teacher_minutes !== null ? $s->teacher_minutes . ' min in class' : null;
        $status = $s->teacher_status ?? ($s->attendance->contains('status', 'TEACHER_ABSENT') ? 'ABSENT' : null);
        if ($s->status === 'CANCELLED') return ['key' => 'pending', 'label' => '—', 'tone' => 'gray', 'detail' => null];
        if ($status === 'ABSENT') return ['key' => 'absent', 'label' => 'Did not join', 'tone' => 'red', 'detail' => null];
        if ($status === 'LATE' || ($late !== null && $late > self::GRACE)) {
            return ['key' => 'late', 'label' => 'Late' . ($late !== null && $late > 0 ? " $late min" : ''), 'tone' => 'amber', 'detail' => self::join([$joined, $mins])];
        }
        if ($status === 'PRESENT' || $s->teacher_joined_at) return ['key' => 'present', 'label' => 'On time', 'tone' => 'green', 'detail' => self::join([$joined, $mins])];
        if ($s->start_at->isFuture()) return ['key' => 'pending', 'label' => 'Not started', 'tone' => 'gray', 'detail' => null];
        return ['key' => 'unknown', 'label' => 'Not recorded', 'tone' => 'gray', 'detail' => null];
    }

    /** One student's presence in a class. */
    public static function student(ClassSession $s, string $studentId, ?string $tz = null): array
    {
        $a = $s->attendance->firstWhere('user_id', $studentId);
        if ($s->status === 'CANCELLED') return ['key' => 'cancelled', 'label' => 'Cancelled', 'tone' => 'gray', 'detail' => null];
        if (!$a) {
            return $s->start_at->isFuture() ? ['key' => 'pending', 'label' => 'Not started', 'tone' => 'gray', 'detail' => null]
                : ['key' => 'unknown', 'label' => 'Not marked', 'tone' => 'gray', 'detail' => null];
        }
        $detail = self::join([$a->joined_at ? 'joined ' . Fmt::dt($a->joined_at, $tz ?? 'UTC', 'g:i A') : null, $a->minutes !== null ? "$a->minutes min" : null]);
        return match ($a->status) {
            'PRESENT' => ['key' => 'present', 'label' => 'Joined', 'tone' => 'green', 'detail' => $detail],
            'LATE' => ['key' => 'late', 'label' => 'Late', 'tone' => 'amber', 'detail' => $detail],
            'ABSENT' => ['key' => 'absent', 'label' => 'Absent', 'tone' => 'red', 'detail' => $a->note],
            'EXCUSED' => ['key' => 'excused', 'label' => 'Excused', 'tone' => 'violet', 'detail' => $a->note],
            'TEACHER_ABSENT' => ['key' => 'teacher_absent', 'label' => 'Teacher absent', 'tone' => 'red', 'detail' => null],
            default => ['key' => 'cancelled', 'label' => 'Cancelled', 'tone' => 'gray', 'detail' => $a->note],
        };
    }

    /** Minutes the class actually ran: recorded length, else the teacher's time in Meet. Null when unknown. */
    public static function deliveredMinutes(ClassSession $s): ?int
    {
        return $s->actual_minutes ?? $s->teacher_minutes;
    }

    /** ['key', 'label', 'tone', 'reason'] — the one-line answer to "did this class happen?" */
    public static function outcome(ClassSession $s, ?CarbonInterface $now = null): array
    {
        $now ??= now('UTC');
        $make = fn ($key, $reason = null) => ['key' => $key, 'label' => self::OUTCOMES[$key][0], 'tone' => self::OUTCOMES[$key][1], 'reason' => $reason];
        if ($s->status === 'CANCELLED') return $make('cancelled', $s->cancel_reason);
        $att = $s->attendance;
        $teacherAbsent = $s->teacher_status === 'ABSENT' || $att->contains('status', 'TEACHER_ABSENT');
        if ($teacherAbsent) return $make('teacher_no_show', $s->outcome_note);
        if ($now->lt($s->start_at)) return $make('upcoming');
        if ($now->lte($s->endAt()) && $s->status === 'SCHEDULED') return $make('live');

        $students = $s->students->count();
        $marked = $att->whereIn('user_id', $s->students->pluck('id'));
        $came = $marked->whereIn('status', ['PRESENT', 'LATE'])->count();
        $excused = $marked->where('status', 'EXCUSED')->count();
        $teacherCame = in_array($s->teacher_status, ['PRESENT', 'LATE'], true) || $s->teacher_joined_at;
        if ($marked->isEmpty() && !$teacherCame && $s->actual_minutes === null) return $make('not_recorded', 'No attendance or class length yet');
        if ($students > 0 && $marked->count() === $students && $came === 0) {
            return $excused === $students ? $make('excused', $s->outcome_note ?? $marked->pluck('note')->filter()->first()) : $make('student_no_show', $s->outcome_note ?? $marked->pluck('note')->filter()->first());
        }
        $mins = self::deliveredMinutes($s);
        if ($mins !== null && $s->duration_min > 0 && $mins < $s->duration_min * self::SHORT) return $make('held_short', $s->outcome_note ?? "Ran $mins of $s->duration_min min");
        if ($students > 1 && $came < $students) return $make('held_partial', ($students - $came) . " of $students absent");
        return $make('held', $s->outcome_note);
    }

    public static function group(string $outcomeKey): string
    {
        foreach (self::GROUPS as $g => $keys) if (in_array($outcomeKey, $keys, true)) return $g;
        return 'upcoming';
    }

    /**
     * Delivery KPIs for a set of classes.
     * held/missed/notRecorded/cancelled/upcoming: counts · heldRate: held ÷ classes that were due (not cancelled, not upcoming)
     * onTime: teacher on time ÷ classes with a known teacher join · attendance: student seats present ÷ seats marked
     * delivered/scheduled: minutes for classes that were held · noLength: held classes with no recorded length.
     */
    public static function kpis(Collection $sessions, ?CarbonInterface $now = null): array
    {
        $k = ['classes' => $sessions->count(), 'held' => 0, 'missed' => 0, 'not_recorded' => 0, 'cancelled' => 0, 'upcoming' => 0,
            'teacherNoShow' => 0, 'onTimeN' => 0, 'onTimeD' => 0, 'seatsCame' => 0, 'seatsMarked' => 0, 'delivered' => 0, 'scheduled' => 0, 'noLength' => 0, 'lateMinutes' => 0];
        foreach ($sessions as $s) {
            $o = self::outcome($s, $now);
            $g = self::group($o['key']);
            $k[$g]++;
            if ($o['key'] === 'teacher_no_show') $k['teacherNoShow']++;
            if (in_array($g, ['held', 'missed'], true)) {
                $late = self::teacherLateBy($s);
                if ($late !== null) { $k['onTimeD']++; if ($late <= self::GRACE) $k['onTimeN']++; else $k['lateMinutes'] += $late; }
                elseif ($o['key'] === 'teacher_no_show') $k['onTimeD']++;
                $marked = $s->attendance->whereIn('status', ['PRESENT', 'LATE', 'ABSENT', 'TEACHER_ABSENT']);
                $k['seatsMarked'] += $marked->count();
                $k['seatsCame'] += $marked->whereIn('status', ['PRESENT', 'LATE'])->count();
            }
            if ($g === 'held') {
                $mins = self::deliveredMinutes($s);
                if ($mins === null) $k['noLength']++;
                $k['delivered'] += min($mins ?? $s->duration_min, $s->duration_min);
                $k['scheduled'] += $s->duration_min;
            }
        }
        $due = $k['held'] + $k['missed'] + $k['not_recorded'];
        $pct = fn ($n, $d) => $d > 0 ? (int) round($n / $d * 100) : null;
        return $k + [
            'due' => $due, 'heldRate' => $pct($k['held'], $due), 'onTime' => $pct($k['onTimeN'], $k['onTimeD']),
            'attendance' => $pct($k['seatsCame'], $k['seatsMarked']), 'deliveryRate' => $pct($k['delivered'], $k['scheduled']),
        ];
    }

    private static function join(array $parts): ?string
    {
        $p = array_values(array_filter($parts));
        return $p ? implode(' · ', $p) : null;
    }
}
