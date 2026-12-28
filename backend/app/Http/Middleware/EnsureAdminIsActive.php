<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ends access for an admin who was deactivated while signed in. */
class EnsureAdminIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user() && ! $request->user()->is_active, 401, 'This account is inactive.');

        return $next($request);
    }
}
