<?php

namespace App\Support;

/** AES-256-GCM encryption for secrets stored in the database (e.g. the Google refresh token). Key derived from APP_KEY. */
class SecretBox
{
    private static function key(): string
    {
        return hash('sha256', 'secret-box:' . config('app.key'), true);
    }

    public static function seal(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $enc = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return implode('.', array_map(fn ($b) => rtrim(strtr(base64_encode($b), '+/', '-_'), '='), [$iv, $tag, $enc]));
    }

    public static function open(string $sealed): ?string
    {
        $parts = array_map(fn ($p) => base64_decode(strtr($p, '-_', '+/')), explode('.', $sealed));
        if (count($parts) !== 3) return null;
        [$iv, $tag, $enc] = $parts;
        $out = openssl_decrypt($enc, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $out === false ? null : $out;
    }
}
