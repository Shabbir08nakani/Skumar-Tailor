<?php

use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\EnsurePasswordConfirmed;
use App\Http\Middleware\SecurityHeaders;
use App\Models\AuditLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        // There is no server-side login page to send API callers to.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
        $middleware->api(append: SecurityHeaders::class);
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'active' => EnsureAdminIsActive::class,
            'password.recent' => EnsurePasswordConfirmed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // A wrong password on a signed-in screen is worth knowing about.
        $exceptions->render(function (ValidationException $exception, Request $request): void {
            $field = $request->is('api/v1/auth/confirm-password') ? 'password' : 'current_password';

            if ($request->user() && $request->is('api/v1/auth/*') && $request->filled($field) && isset($exception->errors()[$field])) {
                AuditLog::record('auth.password_check_failed', $request->user()->id);
                Log::warning('Wrong password on a signed-in request', ['user_id' => $request->user()->id, 'ip' => $request->ip()]);
            }
        });
    })->create();
