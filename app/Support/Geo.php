<?php

namespace App\Support;

/** Country names as people type them → ISO code, flag and a tidy display name. */
class Geo
{
    private const CODES = [
        'GB' => ['united kingdom', 'uk', 'u.k.', 'great britain', 'britain', 'england', 'scotland', 'wales', 'northern ireland', 'gb'],
        'US' => ['united states', 'united states of america', 'usa', 'u.s.a.', 'us', 'u.s.', 'america'],
        'CA' => ['canada', 'ca'], 'AU' => ['australia', 'au'], 'NZ' => ['new zealand', 'nz'],
        'PK' => ['pakistan', 'pk'], 'IN' => ['india'], 'BD' => ['bangladesh'],
        'AE' => ['united arab emirates', 'uae', 'u.a.e.', 'dubai', 'abu dhabi', 'sharjah', 'ae'], 'SA' => ['saudi arabia', 'ksa', 'saudia'],
        'QA' => ['qatar'], 'KW' => ['kuwait'], 'BH' => ['bahrain'], 'OM' => ['oman'], 'TR' => ['turkey', 'türkiye', 'turkiye'],
        'DE' => ['germany'], 'FR' => ['france'], 'IE' => ['ireland'], 'NL' => ['netherlands', 'holland'], 'BE' => ['belgium'],
        'IT' => ['italy'], 'ES' => ['spain'], 'NO' => ['norway'], 'SE' => ['sweden'], 'DK' => ['denmark'],
        'MY' => ['malaysia'], 'ZA' => ['south africa'], 'SG' => ['singapore'], 'EG' => ['egypt'],
    ];

    private const NAMES = [
        'GB' => 'United Kingdom', 'US' => 'United States', 'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia',
    ];

    /** Most likely time zone per country, to pre-fill forms (the admin can still change it). */
    private const ZONES = [
        'GB' => 'Europe/London', 'US' => 'America/New_York', 'CA' => 'America/Toronto', 'AU' => 'Australia/Sydney', 'NZ' => 'Pacific/Auckland',
        'PK' => 'Asia/Karachi', 'IN' => 'Asia/Kolkata', 'BD' => 'Asia/Dhaka', 'AE' => 'Asia/Dubai', 'SA' => 'Asia/Riyadh', 'QA' => 'Asia/Qatar',
        'KW' => 'Asia/Kuwait', 'BH' => 'Asia/Bahrain', 'OM' => 'Asia/Muscat', 'TR' => 'Europe/Istanbul', 'DE' => 'Europe/Berlin', 'FR' => 'Europe/Paris',
        'IE' => 'Europe/Dublin', 'NL' => 'Europe/Amsterdam', 'BE' => 'Europe/Brussels', 'IT' => 'Europe/Rome', 'ES' => 'Europe/Madrid',
        'NO' => 'Europe/Oslo', 'SE' => 'Europe/Stockholm', 'DK' => 'Europe/Copenhagen', 'MY' => 'Asia/Kuala_Lumpur', 'ZA' => 'Africa/Johannesburg',
        'SG' => 'Asia/Singapore', 'EG' => 'Africa/Cairo',
    ];

    /** Every spelling we recognise → its likely time zone, for the browser. */
    public static function zoneHints(): array
    {
        $out = [];
        foreach (self::CODES as $code => $names) foreach ($names as $n) if (isset(self::ZONES[$code])) $out[$n] = self::ZONES[$code];
        return $out;
    }

    public static function code(?string $country): ?string
    {
        $c = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $country)));
        if ($c === '') return null;
        foreach (self::CODES as $code => $names) if (in_array($c, $names, true)) return $code;
        return null;
    }

    /** Flag emoji for a country, or '' when the country isn't recognised. */
    public static function flag(?string $country): string
    {
        $code = self::code($country);
        if (!$code) return '';
        return mb_chr(0x1F1E6 + ord($code[0]) - 65) . mb_chr(0x1F1E6 + ord($code[1]) - 65);
    }

    /** One spelling per country, so "UK" and "United Kingdom" group together. */
    public static function name(?string $country): string
    {
        $code = self::code($country);
        if ($code && isset(self::NAMES[$code])) return self::NAMES[$code];
        $c = trim((string) $country);
        return $c === '' ? 'Not set' : ($code ? ucwords(mb_strtolower($c)) : $c);
    }

    /** "Texas, United States" — region first when there is one. */
    public static function place(?string $region, ?string $country): string
    {
        return implode(', ', array_filter([trim((string) $region), $country ? self::name($country) : null]));
    }
}
