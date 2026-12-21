<?php

namespace App\Http\Controllers;

use App\Support\Cfo;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FinanceController extends Controller
{
    /** Super admin only: the academy's money per month and per teacher. */
    public function index(Request $r)
    {
        $this->need('SUPER_ADMIN');
        $period = preg_match('/^\d{4}-\d{2}$/', (string) $r->query('period')) ? $r->query('period') : Fmt::monthKey();
        // The 12-month trend runs the full report 12 times, so it's cached for 10 minutes (shared hosting).
        $trend = Cache::remember('finance-trend:' . Fmt::monthKey(), 600, fn () => Cfo::trend(12));
        return view('finance.index', ['r' => Cfo::report($period), 'trend' => $trend, 'period' => $period, 'monthName' => Fmt::monthLabel($period)]);
    }
}
