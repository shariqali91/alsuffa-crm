<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\TeacherProfile;
use Illuminate\Support\Facades\Log;

class Scheduling
{
    /** Creates the class's calendar event + Meet link on the academy Google account and invites teacher, students, guardians. */
    public static function attachMeet(string $sessionId): bool
    {
        $s = ClassSession::with(['teacher', 'course', 'students.studentProfile.parent'])->find($sessionId);
        if (!$s) return false;
        $emails = [];
        foreach ($s->students as $st) {
            $emails[] = $st->email;
            $emails[] = $st->studentProfile?->parent?->email ?? $st->studentProfile?->guardian_email;
        }
        try {
            $ev = Google::createMeetEvent("{$s->course->name}: {$s->title}", $s->start_at, $s->duration_min, $s->teacher->email, array_filter($emails));
            if ($ev) $s->update(['calendar_event_id' => $ev['eventId'], 'meet_link' => $ev['meetLink'], 'meet_code' => $ev['meetCode']]);
            return (bool) $ev;
        } catch (\Throwable $e) {
            Log::error('[google] create event failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Turns what an admin pasted into a clean Google Meet link: a full link, or just the code (abc-defg-hij).
     * Returns null when it isn't a Meet link.
     */
    public static function meetUrl(?string $in): ?string
    {
        $in = strtolower(trim((string) $in));
        if ($in === '') return null;
        if (preg_match('~^(?:https?://)?meet\.google\.com/([a-z]{3}-[a-z]{4}-[a-z]{3})(?:[/?#].*)?$~', $in, $m)) return 'https://meet.google.com/' . $m[1];
        if (preg_match('~^[a-z]{3}-[a-z]{4}-[a-z]{3}$~', $in)) return 'https://meet.google.com/' . $in;
        return null;
    }

    public static function meetCode(string $url): ?string
    {
        return preg_match('~meet\.google\.com/([a-z]{3}-[a-z]{4}-[a-z]{3})~', $url, $m) ? $m[1] : null;
    }

    /**
     * Makes sure a scheduled class has a Meet link, so it is ready the moment the class is booked:
     * 1. its own link; 2. a new one from the academy Google account; 3. the teacher's standing Meet room.
     */
    public static function ensureLink(ClassSession $s): bool
    {
        if ($s->meet_link) return true;
        if ($s->status !== 'SCHEDULED') return false;
        if (Google::configured() && self::attachMeet($s->id)) { $s->refresh(); return true; }
        $room = TeacherProfile::where('user_id', $s->teacher_id)->value('meet_room');
        if (!$room) return false;
        $s->forceFill(['meet_link' => $room, 'meet_code' => self::meetCode($room)])->save();
        return true;
    }

    /** After a teacher's Meet room is set: give it to their upcoming classes that still have no link. */
    public static function fillFromRoom(string $teacherId): int
    {
        $room = TeacherProfile::where('user_id', $teacherId)->value('meet_room');
        if (!$room) return 0;
        return ClassSession::where('teacher_id', $teacherId)->where('status', 'SCHEDULED')->whereNull('meet_link')
            ->where('start_at', '>=', now('UTC')->subHours(4))
            ->update(['meet_link' => $room, 'meet_code' => self::meetCode($room)]);
    }

    /** A scheduled class of this teacher overlapping [start, start + duration), ignoring $excludeId. */
    public static function findClash(string $teacherId, \Carbon\CarbonInterface $start, int $durationMin, ?string $excludeId = null): ?ClassSession
    {
        $end = $start->copy()->addMinutes($durationMin);
        return ClassSession::where('teacher_id', $teacherId)->where('status', 'SCHEDULED')
            ->where('start_at', '<', $end)->where('start_at', '>=', $start->copy()->subMinutes(240))
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get(['id', 'start_at', 'duration_min', 'title'])
            ->first(fn ($c) => $c->start_at->copy()->addMinutes($c->duration_min)->gt($start));
    }

    /** Upcoming classes (next 60 days) without a Meet link, e.g. created before Google was connected. */
    public static function missingMeetQuery()
    {
        return ClassSession::where('status', 'SCHEDULED')->whereNull('meet_link')
            ->where('start_at', '>=', now('UTC')->subMinutes(15))->where('start_at', '<', now('UTC')->addDays(60));
    }

    /** Creates missing Meet links, soonest first. Stops after 3 failures in a row so it never hammers Google. */
    public static function backfill(int $limit = 50): array
    {
        $created = 0; $failed = 0; $streak = 0;
        foreach (self::missingMeetQuery()->orderBy('start_at')->limit($limit)->get() as $s) {
            if (self::ensureLink($s)) { $created++; $streak = 0; } else { $failed++; if (++$streak >= 3) break; }
        }
        return ['created' => $created, 'failed' => $failed, 'remaining' => self::missingMeetQuery()->count()];
    }
}
