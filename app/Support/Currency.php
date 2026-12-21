<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\FeePlan;
use App\Models\User;

/**
 * Students are billed in their own country's currency (UK → GBP, USA → USD, Pakistan → PKR …).
 * Unlisted countries fall back to the academy billing currency.
 */
class Currency
{
    private const MAP = [
        '/^(uk|u\.k\.|united kingdom|great britain|britain|england|scotland|wales|northern ireland|gb)$/' => 'GBP',
        '/^(us|u\.s\.|usa|u\.s\.a\.|united states( of america)?|america)$/' => 'USD',
        '/^(canada|ca)$/' => 'CAD',
        '/^(australia|au)$/' => 'AUD',
        '/^(pakistan|pk)$/' => 'PKR',
        '/^(uae|u\.a\.e\.|united arab emirates|dubai|abu dhabi|sharjah|ae)$/' => 'AED',
        '/^(saudi arabia|ksa|saudia|sa)$/' => 'SAR',
        '/^(germany|france|ireland|netherlands|holland|belgium|italy|spain|portugal|austria|finland|greece|luxembourg|slovakia|slovenia|estonia|latvia|lithuania|malta|cyprus|croatia)$/' => 'EUR',
    ];

    public const COUNTRY_SUGGESTIONS = [
        'United Kingdom', 'United States', 'Canada', 'Australia', 'Pakistan', 'United Arab Emirates', 'Saudi Arabia',
        'Germany', 'France', 'Ireland', 'Netherlands', 'Belgium', 'Italy', 'Spain', 'Qatar', 'Kuwait', 'Bahrain', 'Oman',
        'Malaysia', 'South Africa', 'New Zealand', 'Norway', 'Sweden', 'Denmark', 'Turkey', 'India', 'Bangladesh',
    ];

    public static function forCountry(?string $country): ?string
    {
        $c = preg_replace('/\s+/', ' ', strtolower(trim((string) $country)));
        if ($c === '') return null;
        foreach (self::MAP as $re => $cur) if (preg_match($re, $c)) return $cur;
        return null;
    }

    /** The student's currency: plans they already pay on, else their country's, else the academy default. */
    public static function forStudent(string $studentId): array
    {
        $existing = Enrollment::with('feePlan')->where('student_id', $studentId)->whereIn('status', ['ACTIVE', 'PAUSED'])->whereNotNull('fee_plan_id')->first();
        if ($existing?->feePlan) return ['currency' => $existing->feePlan->currency, 'source' => 'existing plans'];
        $country = User::where('id', $studentId)->value('country');
        if ($cur = self::forCountry($country)) return ['currency' => $cur, 'source' => "country ($country)"];
        return ['currency' => Settings::get('academy.currency'), 'source' => 'academy default'];
    }

    public static function planFor(string $courseId, string $currency): ?FeePlan
    {
        return FeePlan::where('course_id', $courseId)->where('currency', $currency)->where('active', true)->orderBy('amount_cents')->first();
    }

    /** The plan to use when the admin doesn't pick one: the course's plan in the student's currency. */
    public static function defaultPlanId(string $studentId, string $courseId): string
    {
        ['currency' => $cur, 'source' => $src] = self::forStudent($studentId);
        $plan = self::planFor($courseId, $cur);
        if (!$plan) {
            $name = Course::where('id', $courseId)->value('name') ?? 'This course';
            throw new UserError("$name has no fee plan in $cur (the student's currency, from $src). Add one in Courses & fees, or choose a plan.");
        }
        return $plan->id;
    }

    /** Converts to the reporting (academy billing) currency with Settings → Billing rates. Never add raw cents across currencies. */
    public static function toReporting(int|float $cents, string $currency): int
    {
        $rep = Settings::get('academy.currency');
        if ($currency === $rep) return (int) round($cents);
        $rates = Settings::get('billing.exchangeRates');
        return (int) round($cents * ($rates[$currency] ?? 0) / ($rates[$rep] ?? 1));
    }
}
