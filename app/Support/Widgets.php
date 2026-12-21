<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\LessonReport;
use App\Models\User;

/** Data for blocks shared by several pages. */
class Widgets
{
    /** Next classes the user may see (still running or not started), soonest first. */
    public static function upcoming(User $u, int $take = 6)
    {
        $q = ClassSession::with(['course:id,name', 'teacher:id,name', 'students:id,name'])
            ->where('status', 'SCHEDULED')->where('start_at', '>=', now('UTC')->subMinutes(90))->orderBy('start_at');
        return Access::scopeSessions($q, $u)->limit($take + 4)->get()
            ->filter(fn ($s) => $s->start_at->copy()->addMinutes($s->duration_min)->isFuture())->take($take)->values();
    }

    /** Weekly average rating and Hifz pages for the last 10 weeks. */
    public static function progress(string $studentId, ?string $courseId = null): array
    {
        $reports = LessonReport::where('student_id', $studentId)->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->where('date', '>=', now('UTC')->subDays(70))->orderBy('date')->get(['date', 'rating', 'pages_memorized']);
        $weeks = [];
        foreach ($reports as $r) {
            $k = $r->date->copy()->utc()->startOfWeek(\Carbon\CarbonInterface::SUNDAY)->format('Y-m-d');
            $weeks[$k]['ratings'][] = $r->rating;
            if ($r->pages_memorized !== null) $weeks[$k]['pages'] = $r->pages_memorized;
        }
        $labels = []; $rating = []; $pages = [];
        foreach ($weeks as $k => $w) {
            $labels[] = \Carbon\Carbon::parse($k)->format('j M');
            $rating[] = round(array_sum($w['ratings']) / count($w['ratings']), 1);
            $pages[] = $w['pages'] ?? null;
        }
        return ['labels' => $labels, 'rating' => $rating, 'pages' => $pages, 'hasPages' => count(array_filter($pages, fn ($p) => $p !== null)) > 0, 'empty' => !$reports->count()];
    }
}
