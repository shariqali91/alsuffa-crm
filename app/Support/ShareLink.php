<?php

namespace App\Support;

/**
 * Signed, expiring links so parents can open a report without signing in.
 * Format: base64url("studentId.period.expiry") + "." + signature. Changing anything breaks the signature.
 */
class ShareLink
{
    private static function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    private static function sign(string $payload): string
    {
        return substr(self::b64(hash_hmac('sha256', 'report:' . $payload, config('app.key'), true)), 0, 32);
    }

    public static function make(string $studentId, string $period, int $days = 30): string
    {
        $payload = $studentId . '.' . $period . '.' . (time() + $days * 86400);
        return self::b64($payload) . '.' . self::sign($payload);
    }

    /** @return array{studentId: string, period: string}|null */
    public static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) return null;
        $payload = base64_decode(strtr($parts[0], '-_', '+/'), true);
        if ($payload === false || !hash_equals(self::sign($payload), $parts[1])) return null;
        $p = explode('.', $payload);
        if (count($p) !== 3 || !preg_match('/^\d{4}-\d{2}$/', $p[1]) || (int) $p[2] < time()) return null;
        return ['studentId' => $p[0], 'period' => $p[1]];
    }
}
