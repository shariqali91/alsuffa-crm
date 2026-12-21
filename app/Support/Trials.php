<?php

namespace App\Support;

use App\Models\Enrollment;
use App\Models\TrialRequest;
use App\Models\User;

class Trials
{
    public const DECIDED = ['CONVERTED', 'NOT_CONVERTED', 'NO_SHOW'];

    /** Per teacher: trials in the last 30 days, total, conversion rate (converted ÷ decided). */
    public static function statsByTeacher(): array
    {
        $since = now('UTC')->subDays(30);
        $out = [];
        foreach (TrialRequest::whereNotNull('teacher_id')->get(['teacher_id', 'status', 'created_at']) as $r) {
            $s = $out[$r->teacher_id] ?? ['last30' => 0, 'total' => 0, 'converted' => 0, 'decided' => 0, 'rate' => null];
            $s['total']++;
            if ($r->created_at->gte($since)) $s['last30']++;
            if (in_array($r->status, self::DECIDED, true)) $s['decided']++;
            if ($r->status === 'CONVERTED') $s['converted']++;
            $out[$r->teacher_id] = $s;
        }
        foreach ($out as &$s) $s['rate'] = $s['decided'] ? (int) round($s['converted'] / $s['decided'] * 100) : null;
        return $out;
    }

    /**
     * Teachers who can take a trial, best first: fewest trials in the last 30 days (fair share), then the best
     * trial-to-student conversion (first impressions), then the lightest load. Only teachers of the course;
     * only female teachers when the family asked for one.
     */
    public static function suggest(string $courseId, bool $preferFemale): array
    {
        $stats = self::statsByTeacher();
        $loads = Enrollment::where('status', 'ACTIVE')->groupBy('teacher_id')->selectRaw('teacher_id, count(*) c')->pluck('c', 'teacher_id')->all();
        $teachers = User::where('role', 'TEACHER')->where('status', 'ACTIVE')->with('teacherProfile')->get()
            ->filter(fn ($t) => $t->teacherProfile?->teaches($courseId))
            ->filter(fn ($t) => !$preferFemale || $t->teacherProfile?->gender === 'FEMALE');
        $list = $teachers->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name ?? $t->email, 'gender' => $t->teacherProfile?->gender,
            'last30' => $stats[$t->id]['last30'] ?? 0, 'students' => $loads[$t->id] ?? 0, 'rate' => $stats[$t->id]['rate'] ?? null,
        ])->values()->all();
        usort($list, fn ($a, $b) => [$a['last30'], -($a['rate'] ?? -1), $a['students']] <=> [$b['last30'], -($b['rate'] ?? -1), $b['students']]);
        foreach ($list as &$t) {
            $t['reason'] = implode(' · ', [
                $t['last30'] . ' trial' . ($t['last30'] === 1 ? '' : 's') . ' in 30 days',
                $t['rate'] !== null ? "{$t['rate']}% of trials became students" : 'no trial results yet',
                $t['students'] . ' active student' . ($t['students'] === 1 ? '' : 's'),
            ]);
        }
        return $list;
    }
}
