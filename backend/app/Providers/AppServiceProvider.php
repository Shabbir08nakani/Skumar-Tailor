<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers()->symbols());

        // Tests fail on a query hidden inside a list.
        Model::preventLazyLoading($this->app->runningUnitTests());

        // Only a proxy named here may say who the visitor is.
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at(explode(',', $proxies));
        }

        // Guessing one account is limited harder than one address.
        RateLimiter::for('login', function (Request $request): array {
            // This runs before validation, so the input may be anything.
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('password-check', fn (Request $request) => $request->filled('current_password')
            ? Limit::perMinute(5)->by('password-check:'.$request->user()?->id)
            : Limit::none());

        // Limits changes, not reading.
        RateLimiter::for('mutations', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip())));

        if (app()->environment('local') && isset($_ENV['PHPRC'])) {
            if (! in_array('PHPRC', ServeCommand::$passthroughVariables, true)) {
                ServeCommand::$passthroughVariables[] = 'PHPRC';
            }
        }
    }
}
