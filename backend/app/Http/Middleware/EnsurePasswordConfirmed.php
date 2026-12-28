<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sensitive changes need the password again, so an unattended screen cannot make them. */
class EnsurePasswordConfirmed
{
    public const SESSION_KEY = 'auth.password_confirmed_at';

    public function handle(Request $request, Closure $next): Response
    {
        $confirmedAt = $request->hasSession() ? $request->session()->get(self::SESSION_KEY, 0) : 0;

        if (now()->timestamp - $confirmedAt > config('auth.password_timeout')) {
            return response()->json(['message' => 'Enter your password to continue.'], 423);
        }

        return $next($request);
    }
}
