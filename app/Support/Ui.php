<?php

namespace App\Support;

class Ui
{
    private static ?array $icons = null;

    public static function icon(string $name): string
    {
        self::$icons ??= require __DIR__ . '/icons.php';
        return self::$icons[$name] ?? '';
    }

    private const TONES = [
        'green' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'red' => 'bg-red-50 text-red-700 ring-red-600/20', 'blue' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
        'gray' => 'bg-sand-100 text-ink-700 ring-ink-500/15', 'violet' => 'bg-violet-50 text-violet-800 ring-violet-600/20',
    ];
    private const STATUS = [
        'ACTIVE' => 'green', 'APPROVED' => 'green', 'PAID' => 'green', 'PRESENT' => 'green', 'SUCCEEDED' => 'green', 'COMPLETED' => 'green', 'CONVERTED' => 'green',
        'PENDING' => 'amber', 'UNPAID' => 'amber', 'LATE' => 'amber', 'PARTIALLY_PAID' => 'amber', 'PAUSED' => 'amber', 'RESCHEDULED' => 'amber', 'REQUESTED' => 'amber',
        'REJECTED' => 'red', 'OVERDUE' => 'red', 'ABSENT' => 'red', 'FAILED' => 'red', 'SUSPENDED' => 'red', 'TEACHER_ABSENT' => 'red', 'NO_SHOW' => 'red',
        'CANCELLED' => 'gray', 'DRAFT' => 'gray', 'NOT_CONVERTED' => 'gray', 'ESTIMATE' => 'gray',
        'SCHEDULED' => 'blue', 'EXCUSED' => 'violet', 'REFUNDED' => 'violet',
    ];

    public static function tone(string $t): string { return self::TONES[$t] ?? self::TONES['gray']; }
    public static function statusTone(?string $s): string { return self::STATUS[$s] ?? 'gray'; }

    /** Old input only for the form that was submitted, so other forms on the page keep their own values. */
    public static function old(string $form, string $name, mixed $default = null): mixed
    {
        return session('form') === $form ? old($name, $default) : $default;
    }
}
