<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Formatting helpers: money in minor units, dates in the viewer's time zone, labels. */
class Fmt
{
    /** Year for the © line. From December it already shows the coming year. */
    public static function copyrightYear(): int
    {
        $now = now('Asia/Karachi');
        return $now->month === 12 ? $now->year + 1 : $now->year;
    }

    private const SYMBOLS = ['USD' => '$', 'GBP' => '£', 'EUR' => '€', 'CAD' => 'CA$', 'AUD' => 'A$'];

    public const TIMEZONES = [
        'Asia/Karachi', 'Asia/Dubai', 'Asia/Riyadh', 'Asia/Kolkata', 'Asia/Dhaka', 'Asia/Kuala_Lumpur', 'Europe/London', 'Europe/Berlin',
        'Europe/Istanbul', 'Africa/Cairo', 'Africa/Johannesburg', 'America/New_York', 'America/Chicago', 'America/Denver',
        'America/Los_Angeles', 'America/Toronto', 'Australia/Sydney', 'UTC',
    ];

    /** 4500, "USD" → "$45"; 1250000, "PKR" → "PKR 12,500". */
    public static function money(int|float|null $cents, string $currency = 'USD'): string
    {
        $cents = (int) round($cents ?? 0);
        $neg = $cents < 0;
        $abs = abs($cents);
        $decimals = $abs % 100 === 0 ? 0 : 2;
        $num = number_format($abs / 100, $decimals);
        $sym = self::SYMBOLS[$currency] ?? null;
        $s = $sym ? $sym . $num : $currency . "\u{00A0}" . $num;
        return ($neg ? '-' : '') . $s;
    }

    public static function tz(?string $tz): string
    {
        return $tz && in_array($tz, timezone_identifiers_list(), true) ? $tz : 'UTC';
    }

    /** Default: "Thu 22 Oct 2026, 9:00 PM". */
    public static function dt(CarbonInterface|string|null $date, ?string $tz = 'UTC', string $pattern = 'D j M Y, g:i A'): string
    {
        if (!$date) return '—';
        $d = $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date, 'UTC');
        return $d->setTimezone(self::tz($tz))->format($pattern);
    }

    public static function date(CarbonInterface|string|null $date, ?string $tz = 'UTC'): string
    {
        return self::dt($date, $tz, 'j M Y');
    }

    /** Wall-clock "YYYY-MM-DD HH:MM" in a time zone → UTC Carbon (null if invalid). */
    public static function zonedToUtc(string $local, string $tz): ?Carbon
    {
        try {
            $d = Carbon::createFromFormat('Y-m-d H:i', $local, self::tz($tz));
            return $d ? $d->utc() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** "YYYY-MM-DD" → 12:00 UTC that day, so it shows as the same date in every time zone. */
    public static function dateOnly(string $ymd): ?Carbon
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd) ? Carbon::parse($ymd . ' 12:00:00', 'UTC') : null;
    }

    public static function monthKey(?CarbonInterface $d = null): string
    {
        return ($d ? $d->copy()->utc() : Carbon::now('UTC'))->format('Y-m');
    }

    /** @return array{0: Carbon, 1: Carbon} [start, end) of a "YYYY-MM" period in UTC */
    public static function monthRange(string $period): array
    {
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $period . '-01 00:00:00', 'UTC');
        return [$start, $start->copy()->addMonth()];
    }

    public static function monthLabel(string $period, bool $short = false): string
    {
        return Carbon::createFromFormat('Y-m-d', $period . '-01', 'UTC')->format($short ? 'M' : 'F Y');
    }

    public static function validPeriod(?string $p): string
    {
        return $p && preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $p) ? $p : self::monthKey();
    }

    /** A real calendar date as Y-m-d (from a filter or a link), or null for anything else, e.g. 2026-13-45. */
    public static function validDate(mixed $d): ?string
    {
        if (!is_string($d) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) return null;
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $d : null;
    }

    public static function initials(?string $name): string
    {
        $parts = array_slice(array_values(array_filter(explode(' ', (string) ($name ?: '?')))), 0, 2);
        return mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), $parts)));
    }

    public static function label(?string $v): string
    {
        if (!$v) return '';
        return implode(' ', array_map(fn ($w) => ucfirst($w), explode('_', strtolower($v))));
    }

    public static function tzLabel(?string $tz): string
    {
        return str_replace('_', ' ', (string) $tz);
    }

    public static function stars(int $rating): string
    {
        return str_repeat('★', max(0, min(5, $rating)));
    }
}
