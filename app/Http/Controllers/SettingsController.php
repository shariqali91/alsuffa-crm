<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Google;
use App\Support\JazzCash;
use App\Support\Scheduling;
use App\Support\SecretBox;
use App\Support\Settings;
use App\Support\Uploads;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public const GOOGLE_RESULT = [
        'connected' => ['success', 'Google account connected. New classes will get Meet links from it.'],
        'cancelled' => ['warn', 'Google sign-in was cancelled.'],
        'wrong-account' => ['error', "That wasn't the academy's Google account. Sign in with the account shown below."],
        'no-refresh-token' => ['error', "Google didn't grant offline access. Remove the app at myaccount.google.com/permissions, then connect again."],
        'no-client' => ['error', 'Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET (the Google OAuth client) first.'],
        'bad-state' => ['error', 'The sign-in link expired. Please try again.'],
        'error' => ['error', 'Google sign-in failed. Please try again.'],
    ];

    public function index(Request $r)
    {
        $this->admin();
        return view('settings.index', ['s' => Settings::all(), 'gst' => Google::status(), 'oauth' => (bool) Google::oauthClient(), 'sa' => Google::serviceAccountConfigured(),
            'missingLinks' => Scheduling::missingMeetQuery()->count(), 'jazzcash' => JazzCash::configured(), 'mailOn' => config('mail.default') !== 'log',
            'gResult' => self::GOOGLE_RESULT[$r->query('google')] ?? null, 'gAs' => $r->query('as'), 'gLinks' => $r->query('links')]);
    }

    /** "USD=1, PKR=0.0036" → ['USD' => 1, 'PKR' => 0.0036] */
    private static function parseRates(string $raw): array
    {
        $out = [];
        foreach (array_filter(array_map('trim', preg_split('/[,\n]/', $raw))) as $part) {
            if (!preg_match('/^([A-Za-z]{3})\s*=\s*([0-9]*\.?[0-9]+)$/', $part, $m)) throw new UserError("Exchange rate \"$part\" should look like PKR=0.0036");
            $out[strtoupper($m[1])] = (float) $m[2];
        }
        return $out;
    }

    public function save(Request $r, string $section)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me, $section) {
            switch ($section) {
                case 'academy':
                    $d = $r->validate(['name' => 'required|string|min:2|max:100', 'tagline' => 'nullable|string|max:200', 'email' => 'required|email', 'inboxEmail' => 'required|email',
                        'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:200', 'website' => 'nullable|string|max:200', 'currency' => 'required|alpha|size:3',
                        'payrollCurrency' => 'required|alpha|size:3', 'defaultTimezone' => 'required|string', 'currencies' => 'required|string'], ['inboxEmail.email' => 'Enter a valid inbox email.']);
                    $d['currency'] = strtoupper($d['currency']);
                    $d['payrollCurrency'] = strtoupper($d['payrollCurrency']);
                    $d['currencies'] = array_values(array_filter(array_map(fn ($c) => strtoupper(trim($c)), explode(',', $d['currencies']))));
                    foreach ($d['currencies'] as $c) if (!preg_match('/^[A-Z]{3}$/', $c)) throw new UserError("\"$c\" isn't a 3-letter currency code.");
                    if ($logo = Uploads::save($r->file('logo'), 'logo', $me->id)) $d['logoUploadId'] = $logo;
                    Settings::save('academy', array_map(fn ($v) => $v ?? '', $d));
                    break;
                case 'billing':
                    $d = $r->validate(['invoiceDueDays' => 'required|integer|min:0|max:60', 'siblingDiscountPercent' => 'required|integer|min:0|max:100', 'bankName' => 'nullable|string|max:100',
                        'accountTitle' => 'nullable|string|max:100', 'iban' => 'nullable|string|max:60', 'jazzcashNumber' => 'nullable|string|max:30', 'easypaisaNumber' => 'nullable|string|max:30']);
                    $d['exchangeRates'] = self::parseRates($r->text('exchangeRates'));
                    $d['invoiceDueDays'] = (int) $d['invoiceDueDays'];
                    $d['siblingDiscountPercent'] = (int) $d['siblingDiscountPercent'];
                    Settings::save('billing', array_map(fn ($v) => $v ?? '', $d));
                    break;
                case 'consent':
                    $text = trim($r->text('text'));
                    if (mb_strlen($text) < 20 || mb_strlen($text) > 3000) throw new UserError('The consent text should be between 20 and 3,000 characters.');
                    $cur = Settings::get('consent');
                    // Changing the wording creates a new version, so everyone is asked to accept again.
                    Settings::save('consent', ['text' => $text, 'version' => $text !== $cur['text'] ? now('UTC')->format('Y-m-d') : $cur['version']]);
                    Settings::save('audit', ['teacherCanView' => $r->boolean('teacherCanView')]);
                    break;
                case 'templates':
                    $out = [];
                    foreach (array_keys(Settings::defaults()['emailTemplates']) as $k) {
                        $sub = trim($r->text("{$k}_subject"));
                        $body = trim($r->text("{$k}_body"));
                        if (mb_strlen($sub) < 2 || mb_strlen($body) < 2) throw new UserError('Every template needs a subject and a body.');
                        $out[$k] = ['subject' => mb_substr($sub, 0, 200), 'body' => mb_substr($body, 0, 5000)];
                    }
                    Settings::save('emailTemplates', $out);
                    break;
                case 'google-account':
                    $email = strtolower(trim($r->text('organizerEmail')));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new UserError("Enter the academy's Google email.");
                    $g = Settings::get('google');
                    // Changing the account disconnects the old one.
                    Settings::save('google', ['organizerEmail' => $email] + ($g['connectedEmail'] && strtolower($g['connectedEmail']) !== $email ? ['connectedEmail' => '', 'refreshTokenEnc' => '', 'connectedAt' => ''] : []));
                    break;
                case 'google-test':
                    $t = Google::test();
                    Activity::log($me->id, 'settings.google-test', 'Setting', 'google', $t);
                    if (!$t['ok']) throw new UserError($t['message']);
                    return $t['message'];
                case 'google-disconnect':
                    $g = Settings::get('google');
                    if ($g['refreshTokenEnc'] && ($tok = SecretBox::open($g['refreshTokenEnc']))) {
                        try { Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $tok]); } catch (\Throwable) {}
                    }
                    Google::forgetToken();
                    Settings::save('google', ['connectedEmail' => '', 'refreshTokenEnc' => '', 'connectedAt' => '']);
                    Activity::log($me->id, 'settings.google-disconnected', 'Setting', 'google');
                    return 'Google account disconnected.';
                case 'meet-links':
                    if (!Google::configured()) throw new UserError('Connect the academy Google account first.');
                    $res = Scheduling::backfill(40);
                    Activity::log($me->id, 'class.meet-backfill', 'ClassSession', null, $res);
                    if (!$res['created'] && $res['failed']) throw new UserError('Google refused to create the links. Press “Test Google connection” to see why.');
                    return "{$res['created']} Meet link" . ($res['created'] === 1 ? '' : 's') . ' created' . ($res['remaining'] ? "; {$res['remaining']} left — press again to continue" : '; every upcoming class has a link') . '.';
            }
            Activity::log($me->id, "settings.$section", 'Setting', $section);
            return 'Settings saved.';
        });
    }

    private function back(string $result)
    {
        return redirect("/settings?google=$result#google");
    }

    /** Admin connects the academy's Google account (alsuffaislamic92@gmail.com) so classes get Meet links from it. */
    public function googleConnect(Request $r)
    {
        $this->admin();
        $c = Google::oauthClient();
        if (!$c) return $this->back('no-client');
        $state = Str::random(40);
        $r->session()->put('google_state', $state);
        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $c['id'], 'redirect_uri' => url('/settings/google/callback'), 'response_type' => 'code', 'access_type' => 'offline', 'prompt' => 'consent',
            'include_granted_scopes' => 'true', 'login_hint' => Settings::get('google.organizerEmail'), 'state' => $state,
            'scope' => 'openid email https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/meetings.space.settings https://www.googleapis.com/auth/meetings.space.readonly',
        ]));
    }

    public function googleCallback(Request $r)
    {
        $me = $this->admin();
        if ($r->filled('error')) return $this->back('cancelled');
        $state = $r->session()->pull('google_state');
        if (!$state || !hash_equals($state, (string) $r->query('state'))) return $this->back('bad-state');
        $c = Google::oauthClient();
        if (!$c) return $this->back('no-client');
        $tok = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', ['code' => $r->query('code'), 'client_id' => $c['id'], 'client_secret' => $c['secret'],
            'redirect_uri' => url('/settings/google/callback'), 'grant_type' => 'authorization_code']);
        if (!$tok->successful()) return $this->back('error');
        $info = Http::withToken($tok->json('access_token'))->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo')->json();
        $wanted = strtolower(Settings::get('google.organizerEmail'));
        if (strtolower($info['email'] ?? '') !== $wanted) {
            // Only the academy account may be used: give the access straight back.
            try { Http::asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $tok->json('access_token')]); } catch (\Throwable) {}
            return redirect('/settings?google=wrong-account&as=' . urlencode($info['email'] ?? 'unknown') . '#google');
        }
        if (!$tok->json('refresh_token')) return $this->back('no-refresh-token');
        Settings::save('google', ['connectedEmail' => $info['email'], 'refreshTokenEnc' => SecretBox::seal($tok->json('refresh_token')), 'connectedAt' => now('UTC')->toIso8601String()]);
        Activity::log($me->id, 'settings.google-connected', 'Setting', 'google', ['email' => $info['email']]);
        // Give the next classes their Meet links straight away; the rest are done daily or from Settings.
        $fill = null;
        try { $fill = Scheduling::backfill(20); } catch (\Throwable) {}
        return redirect('/settings?google=connected' . ($fill ? "&links={$fill['created']}" : '') . '#google');
    }

    public function activity(Request $r)
    {
        $u = $this->admin();
        $q = ActivityLog::with('actor:id,name,role')
            ->when($r->filled('q'), fn ($x) => $x->where('action', 'like', '%' . $r->query('q') . '%'))
            ->when($r->filled('actor'), fn ($x) => $x->where('actor_id', $r->query('actor')));
        $page = max(1, (int) $r->query('page', 1));
        $total = (clone $q)->count();
        return view('settings.activity', ['u' => $u, 'sp' => $r->query(), 'page' => $page, 'pages' => (int) ceil($total / 50),
            'rows' => $q->latest('created_at')->skip(($page - 1) * 50)->take(50)->get(),
            'staff' => User::whereIn('role', ['ADMIN', 'SUPER_ADMIN', 'TEACHER'])->orderBy('name')->get(['id', 'name', 'email'])]);
    }
}
