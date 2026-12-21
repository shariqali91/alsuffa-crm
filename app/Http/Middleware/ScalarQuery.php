<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No page filters by a list, so a list in the address bar (?status[]=x) is only ever tampering.
 * Drop it: the page then opens with that filter unset instead of failing with a server error.
 */
class ScalarQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        $q = $request->query->all();
        $clean = array_filter($q, fn ($v) => !is_array($v));
        if (count($clean) !== count($q)) {
            $request->query->replace($clean);
        }
        return $next($request);
    }
}
