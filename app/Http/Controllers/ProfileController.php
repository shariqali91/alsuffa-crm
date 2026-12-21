<?php

namespace App\Http\Controllers;

use App\Support\Fmt;
use App\Support\I18n;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index()
    {
        return view('profile.index', ['u' => $this->user()]);
    }

    public function update(Request $r)
    {
        return $this->act(function () use ($r) {
            $d = $r->validate([
                'name' => 'required|string|min:2|max:100', 'phone' => 'nullable|string|max:30', 'country' => 'nullable|string|max:60', 'region' => 'nullable|string|max:80',
                'timezone' => ['required', fn ($a, $v, $fail) => in_array($v, timezone_identifiers_list(), true) || $fail('Unknown time zone.')],
            ]);
            $this->user()->update($d);
            return 'Profile updated.';
        });
    }

    public function password(Request $r)
    {
        return $this->act(function () use ($r) {
            $u = $this->user();
            $next = $r->text('next');
            if (strlen($next) < 8 || strlen($next) > 200) throw new UserError('Use at least 8 characters.');
            if ($u->password && !Hash::check($r->text('current'), $u->password)) throw new UserError('Current password is wrong.');
            if ($u->must_change_password && Hash::check($next, (string) $u->password)) throw new UserError('Choose a new password, not the temporary one.');
            $first = $u->must_change_password;
            $u->forceFill(['password' => Hash::make($next), 'must_change_password' => false])->save();
            return $first ? redirect('/dashboard')->with('ok', 'Password set. Welcome to the academy!') : 'Password changed.';
        });
    }

    /** Language switch (also before sign-in): a cookie, plus saved on the account. */
    public function locale(Request $r)
    {
        $l = $r->input('locale');
        if (!in_array($l, I18n::LOCALES, true)) return back();
        if ($u = $r->user()) $u->update(['locale' => $l]);
        return back()->withCookie(cookie('locale', $l, 60 * 24 * 365, '/', null, null, false, false, 'lax'));
    }
}
