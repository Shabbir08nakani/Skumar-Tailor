<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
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
