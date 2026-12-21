<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Signed-in users whose account isn't active (pending, rejected, suspended) only see the waiting screen. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->status !== 'ACTIVE') {
            if ($request->isMethod('GET') && !$request->expectsJson()) return redirect('/pending');
            abort(403, 'Account not active');
        }
        if ($u?->must_change_password && !$request->is('profile', 'profile/password', 'logout', 'locale')) {
            if ($request->isMethod('GET') && !$request->expectsJson()) return redirect('/profile?welcome=1');
            abort(403, 'Choose a new password first');
        }
        return $next($request);
    }
}
