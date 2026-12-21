<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Sends branded emails through the academy mailbox (SMTP from cPanel). Replies go to the academy inbox. */
class Mailer
{
    public static function html(string $body, ?string $academy = null): string
    {
        $academy = e($academy ?? Settings::get('academy.name'));
        $logo = rtrim(config('app.url'), '/') . '/brand/logo-gold.png';
        $paras = implode('', array_map(
            fn ($p) => '<p style="margin:0 0 14px;line-height:1.6">' . nl2br(e($p)) . '</p>',
            preg_split('/\n{2,}/', $body)
        ));
        return <<<HTML
<div style="background:#fbf9f3;padding:24px;font-family:Arial,sans-serif;color:#1d2233">
  <div style="max-width:560px;margin:auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e7e0cc">
    <div style="background:#252c41;padding:18px 24px;border-bottom:3px solid #cfa83f"><img src="{$logo}" alt="{$academy}" height="56" style="display:block;height:56px;width:auto"></div>
    <div style="padding:24px">{$paras}</div>
    <div style="padding:14px 24px;font-size:12px;color:#7a7a6e;border-top:1px solid #eee">You are receiving this because you have an account with {$academy}.</div>
  </div>
</div>
HTML;
    }

    /** @param string|string[] $to */
    public static function send(string|array $to, string $subject, string $text, ?string $replyTo = null): void
    {
        $recipients = array_values(array_unique(array_filter((array) $to)));
        if (!$recipients) return;
        $replyTo ??= Settings::get('academy.inboxEmail') ?: null;
        try {
            Mail::html(self::html($text), function ($m) use ($recipients, $subject, $text, $replyTo) {
                $m->to($recipients)->subject($subject);
                if ($replyTo) $m->replyTo($replyTo);
                $m->getSymfonyMessage()->text($text);
            });
        } catch (\Throwable $e) {
            Log::error('[email] failed: ' . $e->getMessage(), ['to' => $recipients, 'subject' => $subject]);
        }
    }

    /** Optional WhatsApp message via the Meta WhatsApp Cloud API. */
    public static function whatsapp(?string $phone, string $text): void
    {
        $token = env('WHATSAPP_TOKEN');
        $phoneId = env('WHATSAPP_PHONE_NUMBER_ID');
        if (!$token || !$phoneId || !$phone) return;
        try {
            Http::withToken($token)->timeout(10)->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp', 'to' => preg_replace('/\D/', '', $phone), 'type' => 'text', 'text' => ['body' => $text],
            ]);
        } catch (\Throwable $e) {
            Log::error('[whatsapp] failed: ' . $e->getMessage());
        }
    }
}
