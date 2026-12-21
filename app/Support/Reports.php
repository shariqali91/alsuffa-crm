<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\User;

class Reports
{
    /** Default range: last 30 days. */
    public static function range(array $f): array
    {
        $to = Fmt::validDate($f['to'] ?? null) ?? now('UTC')->format('Y-m-d');
        $from = Fmt::validDate($f['from'] ?? null) ?? now('UTC')->subDays(30)->format('Y-m-d');
        return [$from, $to];
    }

    /** Attendance rows the user may see, filtered. Shared by the page, CSV and PDF exports. */
    public static function attendanceQuery(User $u, array $f)
    {
        [$from, $to] = self::range($f);
        $ids = Access::visibleStudentIds($u);
        $q = Attendance::query()->select('attendance.*')
            ->join('class_sessions', 'class_sessions.id', '=', 'attendance.session_id')
            ->where('class_sessions.start_at', '>=', $from . ' 00:00:00')->where('class_sessions.start_at', '<', \Carbon\Carbon::parse($to)->addDay()->format('Y-m-d 00:00:00'))
            ->with(['user:id,name,email', 'session:id,start_at,course_id,teacher_id', 'session.course:id,name', 'session.teacher:id,name'])
            ->orderByDesc('class_sessions.start_at');
        if (!empty($f['course'])) $q->where('class_sessions.course_id', $f['course']);
        if ($u->isTeacher()) $q->where('class_sessions.teacher_id', $u->id);
        elseif (!empty($f['teacher']) && $u->isAdmin()) $q->where('class_sessions.teacher_id', $f['teacher']);
        if (!empty($f['status'])) $q->where('attendance.status', $f['status']);
        if (!empty($f['student'])) $q->where('attendance.user_id', $ids === null || in_array($f['student'], $ids, true) ? $f['student'] : '__none__');
        elseif ($ids !== null) $q->whereIn('attendance.user_id', $ids);
        return $q;
    }

    public static function summarise($rows): array
    {
        $by = [];
        foreach ($rows as $r) {
            $e = $by[$r->user_id] ?? ['id' => $r->user_id, 'name' => $r->user->name ?? $r->user->email, 'counts' => [], 'total' => 0];
            $e['counts'][$r->status] = ($e['counts'][$r->status] ?? 0) + 1;
            $e['total']++;
            $by[$r->user_id] = $e;
        }
        $out = array_map(fn ($e) => $e + ['rate' => Stats::rate($e['counts'])], array_values($by));
        usort($out, fn ($a, $b) => strcmp($a['name'], $b['name']));
        return $out;
    }
}
