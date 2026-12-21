<?php

namespace App\Support;

use App\Models\AppNotification;
use App\Models\User;

class Notify
{
    /**
     * In-app notification plus the matching templated email. For students the parent / guardian also gets
     * the email and sees it in their own bell.
     */
    public static function send(string $userId, string $template, array $vars, ?string $link = null, bool $whatsapp = false, ?string $type = null): void
    {
        $user = User::with('studentProfile.parent')->find($userId);
        if (!$user) return;
        $tpl = Settings::get("emailTemplates.$template");
        $all = ['name' => $user->name ?? '', 'academy' => Settings::get('academy.name'), 'url' => url($link ?? '/dashboard')] + $vars;
        $subject = Settings::fill($tpl['subject'], $all);
        $body = Settings::fill($tpl['body'], $all);
        $lines = array_values(array_filter(explode("\n", $body)));
        $short = implode(' ', array_slice($lines, 1)) ?: $body;

        AppNotification::create(['user_id' => $userId, 'type' => $type ?? $template, 'title' => mb_substr($subject, 0, 300), 'body' => mb_substr($short, 0, 1000), 'link' => $link]);
        $sp = $user->studentProfile;
        if ($sp?->parent_id) {
            AppNotification::create(['user_id' => $sp->parent_id, 'type' => $type ?? $template, 'title' => mb_substr("{$user->name}: $subject", 0, 300), 'body' => mb_substr($short, 0, 1000), 'link' => $link]);
        }
        $to = [$user->email];
        if ($sp?->parent?->email) $to[] = $sp->parent->email;
        elseif ($sp?->guardian_email) $to[] = $sp->guardian_email;
        Mailer::send($to, $subject, $body);
        if ($whatsapp) Mailer::whatsapp($user->phone ?? $sp?->guardian_phone, "$subject\n\n$body");
    }

    /** In-app only (no email). */
    public static function inApp(array $userIds, string $type, string $title, string $body, ?string $link = null): void
    {
        $now = now('UTC');
        foreach (array_unique(array_filter($userIds)) as $id) {
            AppNotification::create(['user_id' => $id, 'type' => $type, 'title' => mb_substr($title, 0, 300), 'body' => mb_substr($body, 0, 1000), 'link' => $link, 'created_at' => $now]);
        }
    }

    /** Emails the academy inbox (Settings → Academy profile → Academy inbox), e.g. new applications. */
    public static function academy(string $subject, string $body, ?string $link = null): void
    {
        $to = Settings::get('academy.inboxEmail') ?: Settings::get('academy.email');
        Mailer::send($to, $subject, $body . ($link ? "\n\nOpen: " . url($link) : ''));
    }

    public static function adminIds(): array
    {
        return User::whereIn('role', User::ADMIN_ROLES)->where('status', 'ACTIVE')->pluck('id')->all();
    }
}
