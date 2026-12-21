<?php

use App\Support\Jobs;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('academy:daily', fn () => $this->info(json_encode(Jobs::daily())))->purpose('Daily invoices, reminders and Meet links');
Artisan::command('academy:reminders', fn () => $this->info(json_encode(Jobs::reminders())))->purpose('Class-starting-soon reminders');

// cPanel → Cron Jobs: run "php artisan schedule:run" every 5 minutes (see the setup guide).
Schedule::command('academy:daily')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('academy:reminders')->everyFifteenMinutes()->withoutOverlapping();
