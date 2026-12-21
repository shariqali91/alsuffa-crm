<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\ClassSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Google Calendar + Meet, called over plain HTTPS (no SDK, so the upload stays small).
 *
 * Two modes:
 *  - gmail: the academy's own account (alsuffaislamic92@gmail.com) is connected once in Settings → Google.
 *    Every class's event and Meet link is created on that account. Google only offers automatic recording,
 *    transcripts and Gemini notes on paid Workspace plans, so those stay empty in this mode.
 *  - workspace: a service account with domain-wide delegation acts as GOOGLE_WORKSPACE_ORGANIZER.
 * Either way, every meeting belongs to the one academy account — never a teacher's own account.
 */
class Google
{
    private const SCOPES = 'https://www.googleapis.com/auth/calendar https://www.googleapis.com/auth/drive.readonly '
        . 'https://www.googleapis.com/auth/meetings.space.readonly https://www.googleapis.com/auth/meetings.space.settings';

    public static function serviceAccountConfigured(): bool
    {
        return (bool) (env('GOOGLE_SERVICE_ACCOUNT_EMAIL') && env('GOOGLE_SERVICE_ACCOUNT_KEY') && env('GOOGLE_WORKSPACE_ORGANIZER'));
    }

    /** @return array{id: string, secret: string}|null */
    public static function oauthClient(): ?array
    {
        $id = env('GOOGLE_CLIENT_ID');
        $secret = env('GOOGLE_CLIENT_SECRET');
        return $id && $secret ? ['id' => $id, 'secret' => $secret] : null;
    }

    /** @return array{mode: ?string, organizer: ?string, connectedAt?: string} */
    public static function status(): array
    {
        if (self::serviceAccountConfigured()) return ['mode' => 'workspace', 'organizer' => env('GOOGLE_WORKSPACE_ORGANIZER')];
        $g = Settings::get('google');
        if (!empty($g['refreshTokenEnc']) && !empty($g['connectedEmail']) && self::oauthClient()) {
            return ['mode' => 'gmail', 'organizer' => $g['connectedEmail'], 'connectedAt' => $g['connectedAt'] ?? ''];
        }
        return ['mode' => null, 'organizer' => null];
    }

    public static function configured(): bool { return self::status()['mode'] !== null; }

    /** Access token for the academy account (cached ~50 min). */
    public static function token(): string
    {
        $st = self::status();
        if (!$st['mode']) throw new \RuntimeException('Google is not connected');
        return Cache::remember('google-token:' . md5($st['organizer'] . ($st['connectedAt'] ?? '')), 3000, function () use ($st) {
            if ($st['mode'] === 'workspace') {
                $now = time();
                $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
                $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
                $claim = $b64(json_encode(['iss' => env('GOOGLE_SERVICE_ACCOUNT_EMAIL'), 'sub' => $st['organizer'], 'scope' => self::SCOPES,
                    'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600]));
                $key = str_replace('\n', "\n", env('GOOGLE_SERVICE_ACCOUNT_KEY'));
                openssl_sign("$head.$claim", $sig, $key, 'sha256WithRSAEncryption');
                $r = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => "$head.$claim." . $b64($sig),
                ]);
            } else {
                $c = self::oauthClient();
                $r = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $c['id'], 'client_secret' => $c['secret'], 'grant_type' => 'refresh_token',
                    'refresh_token' => SecretBox::open(Settings::get('google.refreshTokenEnc')),
                ]);
            }
            if (!$r->successful() || !$r->json('access_token')) throw new \RuntimeException('Google sign-in failed: ' . ($r->json('error_description') ?? $r->json('error') ?? $r->status()));
            return $r->json('access_token');
        });
    }

    private static function api()
    {
        return Http::withToken(self::token())->timeout(20)->acceptJson();
    }

    private static function meetCodeFrom(?string $link): ?string
    {
        return $link && preg_match('#meet\.google\.com/([a-z]{3}-[a-z]{4}-[a-z]{3})#', $link, $m) ? $m[1] : null;
    }

    /** @return array{eventId: string, meetLink: ?string, meetCode: ?string}|null */
    public static function createMeetEvent(string $title, \Carbon\CarbonInterface $startAt, int $durationMin, string $teacherEmail, array $attendeeEmails): ?array
    {
        if (!self::configured()) return null;
        $organizer = self::status()['organizer'];
        $attendees = collect(array_merge([$teacherEmail], $attendeeEmails))->filter()->unique()
            ->reject(fn ($e) => strcasecmp($e, $organizer) === 0)->map(fn ($e) => ['email' => $e])->values()->all();
        $r = self::api()->post('https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1&sendUpdates=all', [
            'summary' => $title,
            'description' => "This class may be recorded for quality and safeguarding. Please join from your Al-Suffa dashboard.",
            'start' => ['dateTime' => $startAt->copy()->utc()->toIso8601ZuluString(), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $startAt->copy()->utc()->addMinutes($durationMin)->toIso8601ZuluString(), 'timeZone' => 'UTC'],
            'attendees' => $attendees,
            'guestsCanInviteOthers' => false,
            'guestsCanSeeOtherGuests' => false,
            'conferenceData' => ['createRequest' => ['requestId' => (string) Str::uuid(), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
            'reminders' => ['useDefault' => false, 'overrides' => [['method' => 'popup', 'minutes' => 10]]],
        ]);
        if (!$r->successful()) throw new \RuntimeException('Calendar error: ' . ($r->json('error.message') ?? $r->status()));
        $link = $r->json('hangoutLink') ?? collect($r->json('conferenceData.entryPoints') ?? [])->firstWhere('entryPointType', 'video')['uri'] ?? null;
        $code = self::meetCodeFrom($link);
        if ($code) {
            try { self::configureSpace($code); } catch (\Throwable) { /* not fatal */ }
        }
        return ['eventId' => $r->json('id'), 'meetLink' => $link, 'meetCode' => $code];
    }

    /**
     * Gmail mode: nobody from the academy account is in class to admit people, so anyone with the link joins directly.
     * Workspace mode: turn on automatic recording, transcripts and Gemini notes.
     */
    private static function configureSpace(string $code): void
    {
        $space = self::api()->get("https://meet.googleapis.com/v2/spaces/$code")->json('name');
        if (!$space) return;
        if (self::status()['mode'] === 'gmail') {
            self::api()->patch("https://meet.googleapis.com/v2/$space?updateMask=config.accessType", ['config' => ['accessType' => 'OPEN']]);
            return;
        }
        self::api()->patch("https://meet.googleapis.com/v2/$space?updateMask=config.artifactConfig", ['config' => ['artifactConfig' => [
            'recordingConfig' => ['autoRecordingGeneration' => 'ON'],
            'transcriptionConfig' => ['autoTranscriptionGeneration' => 'ON'],
            'smartNotesConfig' => ['autoSmartNotesGeneration' => 'ON'],
        ]]]);
    }

    public static function updateMeetEvent(string $eventId, \Carbon\CarbonInterface $startAt, int $durationMin): void
    {
        if (!self::configured()) return;
        self::api()->patch("https://www.googleapis.com/calendar/v3/calendars/primary/events/$eventId?sendUpdates=all", [
            'start' => ['dateTime' => $startAt->copy()->utc()->toIso8601ZuluString(), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $startAt->copy()->utc()->addMinutes($durationMin)->toIso8601ZuluString(), 'timeZone' => 'UTC'],
        ]);
    }

    public static function cancelMeetEvent(string $eventId): void
    {
        if (!self::configured()) return;
        try { self::api()->delete("https://www.googleapis.com/calendar/v3/calendars/primary/events/$eventId?sendUpdates=all"); } catch (\Throwable) {}
    }

    private static function docText(string $fileId): ?string
    {
        $r = Http::withToken(self::token())->timeout(30)->get("https://www.googleapis.com/drive/v3/files/$fileId/export", ['mimeType' => 'text/plain']);
        return $r->successful() ? $r->body() : null;
    }

    private static function norm(?string $s): string { return preg_replace('/[^a-z]/', '', strtolower((string) $s)); }

    /** Pulls recording, transcript, notes and participants for a finished class; fills automatic attendance. */
    public static function syncArtifacts(string $sessionId): string
    {
        if (!self::configured()) return 'google-not-configured';
        $s = ClassSession::with(['teacher', 'students', 'attendance'])->find($sessionId);
        if (!$s?->meet_code) return 'no-meet-code';
        $base = 'https://meet.googleapis.com/v2';
        $records = self::api()->get("$base/conferenceRecords", ['filter' => "space.meeting_code = \"{$s->meet_code}\""])->json('conferenceRecords') ?? [];
        $startMs = $s->start_at->getTimestamp();
        $record = collect($records)->filter(fn ($r) => !empty($r['startTime']) && abs(strtotime($r['startTime']) - $startMs) < 3 * 3600)
            ->sortBy(fn ($r) => abs(strtotime($r['startTime']) - $startMs))->first();
        if (!$record) return 'no-conference-record';
        $name = $record['name'];
        $data = ['artifacts_synced_at' => now('UTC')];

        // Recordings and transcripts only exist on Workspace plans; never let them block attendance.
        try {
            $rec = collect(self::api()->get("$base/$name/recordings")->json('recordings') ?? [])->first(fn ($r) => !empty($r['driveDestination']['file']));
            if ($rec) { $data['recording_file_id'] = $rec['driveDestination']['file']; $data['recording_url'] = $rec['driveDestination']['exportUri'] ?? null; }
            $tr = collect(self::api()->get("$base/$name/transcripts")->json('transcripts') ?? [])->first(fn ($t) => !empty($t['docsDestination']['document']));
            if ($tr) { $data['transcript_url'] = $tr['docsDestination']['exportUri'] ?? null; $data['transcript_text'] = self::docText($tr['docsDestination']['document']); }
            if ($s->calendar_event_id) {
                $ev = self::api()->get("https://www.googleapis.com/calendar/v3/calendars/primary/events/{$s->calendar_event_id}")->json();
                $notes = collect($ev['attachments'] ?? [])->first(fn ($a) => preg_match('/gemini|notes/i', $a['title'] ?? '') && !empty($a['fileId']));
                if ($notes) { $data['notes_url'] = $notes['fileUrl'] ?? null; $data['ai_summary'] = self::docText($notes['fileId']); }
            }
        } catch (\Throwable) {}

        // Participants → automatic attendance (manual entries are never overwritten).
        $people = [];
        foreach (self::api()->get("$base/$name/participants", ['pageSize' => 100])->json('participants') ?? [] as $p) {
            $pname = $p['signedinUser']['displayName'] ?? $p['anonymousUser']['displayName'] ?? $p['phoneUser']['displayName'] ?? '';
            $first = INF; $secs = 0;
            foreach (self::api()->get("$base/{$p['name']}/participantSessions")->json('participantSessions') ?? [] as $ps) {
                $st = isset($ps['startTime']) ? strtotime($ps['startTime']) : null;
                $en = isset($ps['endTime']) ? strtotime($ps['endTime']) : $st;
                if ($st) { $first = min($first, $st); $secs += max(0, $en - $st); }
            }
            $people[] = ['name' => $pname, 'first' => $first, 'minutes' => (int) round($secs / 60)];
        }
        $find = function (?string $full) use ($people) {
            $n = self::norm($full);
            foreach ($people as $p) { $pn = self::norm($p['name']); if ($n && $pn && ($pn === $n || str_contains($pn, $n) || str_contains($n, $pn))) return $p; }
            return null;
        };
        $tp = $find($s->teacher->name);
        $teacherPresent = (bool) $tp;
        if ($s->record_source !== 'MANUAL') {
            $joined = $tp && is_finite($tp['first']) ? \Carbon\Carbon::createFromTimestampUTC($tp['first']) : null;
            $data += ['record_source' => 'AUTO', 'teacher_joined_at' => $joined, 'teacher_minutes' => $tp['minutes'] ?? null,
                'teacher_status' => !$tp ? 'ABSENT' : ($joined && $joined->getTimestamp() - $startMs > ClassRecord::GRACE * 60 ? 'LATE' : 'PRESENT'),
                // The class ran for as long as the teacher was in it.
                'actual_minutes' => $tp ? min($tp['minutes'], 300) : 0];
        }
        foreach ($s->students as $st) {
            $existing = $s->attendance->firstWhere('user_id', $st->id);
            if ($existing?->source === 'MANUAL') continue;
            $p = $find($st->name);
            $status = !$teacherPresent ? 'TEACHER_ABSENT' : ($p ? ($p['first'] - $startMs > 600 ? 'LATE' : 'PRESENT') : 'ABSENT');
            Attendance::updateOrCreate(['session_id' => $s->id, 'user_id' => $st->id], [
                'status' => $status, 'source' => 'AUTO', 'joined_at' => $p && is_finite($p['first']) ? \Carbon\Carbon::createFromTimestampUTC($p['first']) : null,
                'minutes' => $p['minutes'] ?? null,
            ]);
        }
        $s->update($data + ['status' => $s->status === 'SCHEDULED' ? 'COMPLETED' : $s->status]);
        return "synced:$name";
    }

    /** Connectivity test for Settings. */
    public static function test(): array
    {
        $st = self::status();
        if (!$st['mode']) return ['ok' => false, 'message' => "Google isn't connected. Use \"Connect {$st['organizer']}\" in Settings → Google."];
        try {
            Cache::forget('google-token:' . md5($st['organizer'] . ($st['connectedAt'] ?? '')));
            $r = self::api()->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', ['maxResults' => 1, 'timeMin' => now('UTC')->toIso8601ZuluString()]);
            if (!$r->successful()) return ['ok' => false, 'message' => $r->json('error.message') ?? 'Calendar not reachable'];
            return ['ok' => true, 'message' => "Connected as {$st['organizer']} (" . ($st['mode'] === 'workspace' ? 'Google Workspace' : 'Gmail') . '). Calendar reachable.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public static function forgetToken(): void
    {
        $st = self::status();
        if ($st['organizer']) Cache::forget('google-token:' . md5($st['organizer'] . ($st['connectedAt'] ?? '')));
    }
}
