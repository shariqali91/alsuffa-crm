<?php

namespace App\Support;

use App\Models\Setting;

/** Academy settings: defaults merged with what admins saved in Settings. One load per request. */
class Settings
{
    private static ?array $cache = null;

    public static function defaults(): array
    {
        return [
            'academy' => [
                'name' => 'Al-Suffa Islamic Academy',
                'tagline' => 'Online Quran Classes with Qualified Teachers',
                'email' => 'info@alsuffaislamic.com', // public address on the website and documents
                'inboxEmail' => 's.warisalirehmani@gmail.com', // where replies and admin alerts are delivered
                'phone' => '+92 335 1352535',
                'address' => 'Lahore, Pakistan',
                'website' => 'https://alsuffaislamic.com',
                'logoUploadId' => '',
                'currency' => 'USD',
                'payrollCurrency' => 'PKR',
                'defaultTimezone' => 'Asia/Karachi',
                'currencies' => ['USD', 'GBP', 'EUR', 'CAD', 'AUD', 'PKR', 'AED', 'SAR'],
            ],
            'billing' => [
                'invoiceDueDays' => 7,
                'siblingDiscountPercent' => 10,
                'bankName' => 'Meezan Bank',
                'accountTitle' => 'Al-Suffa Islamic Academy',
                'iban' => 'PK00MEZN0000000000000000',
                'jazzcashNumber' => '0300-0000000',
                'easypaisaNumber' => '0345-0000000',
                // Value of 1 unit of each currency in the reporting (billing) currency. Estimates: update in Settings → Billing.
                'exchangeRates' => ['USD' => 1, 'GBP' => 1.27, 'EUR' => 1.08, 'CAD' => 0.73, 'AUD' => 0.66, 'PKR' => 0.0036, 'AED' => 0.272, 'SAR' => 0.267],
            ],
            'google' => [
                // The academy's official Google account. It owns every class's calendar event and Meet link.
                'organizerEmail' => 'alsuffaislamic92@gmail.com',
                'connectedEmail' => '',
                'refreshTokenEnc' => '',
                'connectedAt' => '',
            ],
            'audit' => ['teacherCanView' => true],
            'consent' => [
                'version' => '2026-01',
                'text' => 'All Al-Suffa classes are recorded and transcribed using Google Meet and Gemini to ensure teaching quality and student safety. '
                    . "Recordings, transcripts and AI notes are stored in the academy's Google account and are only viewed by academy administrators "
                    . '(and, where enabled, by the teacher of that class). Recordings are kept for 12 months and then deleted. '
                    . 'A parent or guardian must give consent for students under 18.',
            ],
            'emailTemplates' => [
                'enrollmentReceived' => ['subject' => 'We received your application', 'body' => "Assalamu alaikum {{name}},\n\nThank you for applying to {{academy}}. Our team will review your application and reply within 2 working days."],
                'approved' => ['subject' => 'Your account is approved', 'body' => "Assalamu alaikum {{name}},\n\nYour {{academy}} account has been approved. Sign in at {{url}} to see your classes."],
                'rejected' => ['subject' => 'Update on your application', 'body' => "Assalamu alaikum {{name}},\n\nWe could not approve your application at this time. {{note}}"],
                'classReminder' => ['subject' => 'Class reminder: {{title}}', 'body' => "Assalamu alaikum {{name}},\n\nYour class \"{{title}}\" starts at {{time}}. Join from your dashboard: {{url}}"],
                'classCancelled' => ['subject' => 'Class cancelled: {{title}}', 'body' => "Assalamu alaikum {{name}},\n\nThe class \"{{title}}\" on {{time}} has been cancelled. Reason: {{reason}}"],
                'classRescheduled' => ['subject' => 'Class rescheduled: {{title}}', 'body' => "Assalamu alaikum {{name}},\n\nThe class \"{{title}}\" has moved to {{time}}. Reason: {{reason}}"],
                'invoiceDue' => ['subject' => 'Invoice {{number}} is due', 'body' => "Assalamu alaikum {{name}},\n\nInvoice {{number}} for {{amount}} is due on {{due}}. Pay online: {{url}}"],
                'paymentReceived' => ['subject' => 'Payment received — JazakAllah khair', 'body' => "Assalamu alaikum {{name}},\n\nWe received {{amount}} for invoice {{number}}. Your receipt: {{url}}"],
            ],
        ];
    }

    public static function all(): array
    {
        if (self::$cache !== null) return self::$cache;
        $out = self::defaults();
        try {
            foreach (Setting::all() as $row) {
                if (isset($out[$row->key]) && is_array($row->value)) {
                    $out[$row->key] = array_replace($out[$row->key], $row->value);
                }
            }
        } catch (\Throwable) {
            // Before installation the table may not exist yet.
        }
        return self::$cache = $out;
    }

    public static function get(string $path, mixed $default = null): mixed
    {
        return data_get(self::all(), $path, $default);
    }

    public static function save(string $key, array $value): void
    {
        $merged = array_replace(self::all()[$key] ?? [], $value);
        Setting::updateOrCreate(['key' => $key], ['value' => $merged]);
        self::$cache = null;
    }

    public static function fill(string $tpl, array $vars): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', fn ($m) => (string) ($vars[$m[1]] ?? ''), $tpl);
    }

    public static function forget(): void { self::$cache = null; }
}
