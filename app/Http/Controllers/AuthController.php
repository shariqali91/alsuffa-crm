<?php

namespace App\Http\Controllers;

use App\Models\TrialRequest;
use App\Models\User;
use App\Support\Activity;
use App\Support\RateLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLogin(Request $r)
    {
        if (Auth::check()) return redirect('/dashboard');
        return view('auth.login', ['applied' => $r->has('applied'), 'callbackUrl' => $r->query('callbackUrl', '')]);
    }

    /** Only same-site paths are allowed after sign-in (no open redirect). */
    public static function safeNext(?string $next): string
    {
        return $next && preg_match('#^/(?!/|\\\\)#', $next) && !str_starts_with($next, '/login') ? $next : '/dashboard';
    }

    public function login(Request $r)
    {
        $email = strtolower(trim($r->text('email')));
        $key = "login:$email";
        $back = fn ($msg) => back()->withInput($r->only('email', 'callbackUrl'))->with(['error' => $msg, 'form' => 'login']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$r->filled('password')) return $back('Email or password is incorrect.');
        // Only failed attempts count; a successful sign-in clears the counter.
        if (RateLimit::limited($key, 8, 15 * 60)) return $back('Too many attempts. Try again in 15 minutes.');
        $user = User::where('email', $email)->first();
        if (!$user || !$user->password || !Hash::check($r->text('password'), $user->password)) {
            RateLimit::hit($key, 15 * 60);
            return $back('Email or password is incorrect.');
        }
        if ($user->status === 'SUSPENDED') return $back('Email or password is incorrect.');
        RateLimit::clear($key);
        Auth::login($user, true);
        $r->session()->regenerate();
        Activity::log($user->id, 'auth.login');
        if ($user->must_change_password) return redirect('/profile?welcome=1');
        return redirect(self::safeNext($r->input('callbackUrl')));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }

    public function google()
    {
        abort_unless(config('services.google.client_id'), 404);
        return Socialite::driver('google')->redirect();
    }

    /** Google sign-in: links to an existing account with the same email, or starts a pending applicant. */
    public function googleCallback(Request $r)
    {
        abort_unless(config('services.google.client_id'), 404);
        try {
            $g = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect('/login')->with('error', 'Google sign-in was cancelled or failed. Please try again.');
        }
        $email = strtolower($g->getEmail());
        $user = User::where('google_id', $g->getId())->orWhere('email', $email)->first();
        if (!$user) {
            $user = User::forceCreate(['name' => $g->getName(), 'email' => $email, 'google_id' => $g->getId(), 'role' => 'STUDENT', 'status' => 'PENDING']);
            Activity::log($user->id, 'auth.signup.google', 'User', $user->id);
        } elseif (!$user->google_id) {
            $user->forceFill(['google_id' => $g->getId()])->save();
        }
        if ($user->status === 'SUSPENDED') return redirect('/login')->with('error', 'This account is suspended. Please contact the academy.');
        Auth::login($user, true);
        $r->session()->regenerate();
        Activity::log($user->id, 'auth.login.google');
        return redirect('/dashboard');
    }

    public function pending()
    {
        $user = Auth::user();
        if ($user->status === 'ACTIVE') return redirect('/dashboard');
        $applied = $user->studentProfile()->exists() || $user->teacherProfile()->exists();
        $trial = TrialRequest::with('course')->where('student_id', $user->id)->latest('created_at')->first();
        return view('auth.pending', compact('user', 'applied', 'trial'));
    }
}
