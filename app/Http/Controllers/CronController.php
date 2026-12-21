<?php

namespace App\Http\Controllers;

use App\Support\Jobs;
use Illuminate\Http\Request;

/** Same jobs as the cron commands, for hosts where a URL is easier: /cron/daily?key=CRON_SECRET */
class CronController extends Controller
{
    private function ok(Request $r): bool
    {
        $secret = (string) env('CRON_SECRET');
        $given = $r->bearerToken() ?? (string) $r->query('key');
        return $secret !== '' && hash_equals($secret, $given);
    }

    public function daily(Request $r)
    {
        if (!$this->ok($r)) return response()->json(['error' => 'unauthorized'], 401);
        return response()->json(Jobs::daily());
    }

    public function reminders(Request $r)
    {
        if (!$this->ok($r)) return response()->json(['error' => 'unauthorized'], 401);
        return response()->json(Jobs::reminders());
    }
}
