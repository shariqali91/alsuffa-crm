<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Fixed-window rate limiter in the database (works on shared hosting without Redis). */
class RateLimit
{
    /** Counts this call; true when still allowed. */
    public static function attempt(string $key, int $limit, int $windowSec): bool
    {
        $now = now('UTC');
        $row = DB::table('rate_limits')->where('key', $key)->first();
        if (!$row || \Carbon\Carbon::parse($row->window_start, 'UTC')->lt($now->copy()->subSeconds($windowSec))) {
            DB::table('rate_limits')->updateOrInsert(['key' => $key], ['count' => 1, 'window_start' => $now]);
            return true;
        }
        if ($row->count >= $limit) return false;
        DB::table('rate_limits')->where('key', $key)->increment('count');
        return true;
    }

    /** True when `key` already reached `limit` in the current window (doesn't count this call). */
    public static function limited(string $key, int $limit, int $windowSec): bool
    {
        $row = DB::table('rate_limits')->where('key', $key)->first();
        return $row && \Carbon\Carbon::parse($row->window_start, 'UTC')->gt(now('UTC')->subSeconds($windowSec)) && $row->count >= $limit;
    }

    public static function hit(string $key, int $windowSec): void { self::attempt($key, PHP_INT_MAX, $windowSec); }

    public static function clear(string $key): void { DB::table('rate_limits')->where('key', $key)->delete(); }
}
