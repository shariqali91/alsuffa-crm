<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\Invoice;

/** Scheduled work. Runs from a cPanel Cron Job (php artisan schedule:run) or the secret /cron URLs. */
class Jobs
{
    /** Daily: monthly invoices on the 1st, overdue marking, payment reminders, Meet sync, missing Meet links, today's class reminders. */
    public static function daily(): array
    {
        $now = now('UTC');
        $out = [];
        if ($now->day === 1) $out['invoices'] = count(Finance::generateMonthlyInvoices(Fmt::monthKey($now)));
        $out['overdue'] = Finance::markOverdue();

        $toRemind = Invoice::whereIn('status', ['UNPAID', 'PARTIALLY_PAID', 'OVERDUE'])->where('due_date', '<', $now->copy()->addDays(3))
            ->where(fn ($q) => $q->whereNull('last_reminder_at')->orWhere('last_reminder_at', '<', $now->copy()->subDays(7)))->limit(200)->get();
        foreach ($toRemind as $inv) {
            Notify::send($inv->student_id, 'invoiceDue', ['number' => $inv->number, 'amount' => Fmt::money($inv->balance(), $inv->currency), 'due' => $inv->due_date->format('D M j Y')], "/invoices/{$inv->id}", true);
            $inv->update(['last_reminder_at' => $now]);
        }
        $out['reminders'] = $toRemind->count();

        if (Google::configured()) {
            $recent = ClassSession::whereNotNull('meet_code')->whereNull('artifacts_synced_at')->whereIn('status', ['SCHEDULED', 'COMPLETED'])
                ->whereBetween('start_at', [$now->copy()->subDays(2), $now->copy()->subHour()])->limit(100)->pluck('id');
            $out['synced'] = $recent->map(function ($id) { try { return Google::syncArtifacts($id); } catch (\Throwable $e) { return 'error:' . $e->getMessage(); } })->all();
            // Classes still without a Meet link (created while Google was disconnected, or a Google hiccup).
            $out['meetLinks'] = Scheduling::backfill(150);
        }

        // Without Google, upcoming classes still get their teacher's standing Meet room.
        foreach (\App\Models\TeacherProfile::whereNotNull('meet_room')->pluck('user_id') as $tid) Scheduling::fillFromRoom($tid);

        $today = ClassSession::with('students')->where('status', 'SCHEDULED')->whereBetween('start_at', [$now, $now->copy()->addDay()])->get();
        foreach ($today as $s) foreach ($s->students as $st) {
            Notify::send($st->id, 'classReminder', ['title' => $s->title, 'time' => Fmt::dt($s->start_at, $st->timezone)], "/classes/{$s->id}");
        }
        $out['classReminders'] = $today->count();
        Activity::log(null, 'cron.daily', 'System', null, $out);
        return $out;
    }

    /** Every 15 minutes: "class starts soon" for classes starting in 15–30 minutes. */
    public static function reminders(): array
    {
        $now = now('UTC');
        $sessions = ClassSession::with('teacher', 'students')->where('status', 'SCHEDULED')
            ->where('start_at', '>=', $now->copy()->addMinutes(15))->where('start_at', '<', $now->copy()->addMinutes(30))->get();
        foreach ($sessions as $s) {
            $people = collect([$s->teacher])->concat($s->students);
            Notify::inApp($people->pluck('id')->all(), 'classReminder', 'Class starts soon', "{$s->title} starts in about 20 minutes.", "/classes/{$s->id}");
            foreach ($people as $p) Mailer::send($p->email, "Starting soon: {$s->title}", "Assalamu alaikum {$p->name},\n\n\"{$s->title}\" starts at " . Fmt::dt($s->start_at, $p->timezone) . '. Join from your dashboard.');
        }
        return ['reminded' => $sessions->count()];
    }
}
