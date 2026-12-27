<?php

use Illuminate\Support\Facades\Route;

Route::get('/{path?}', function (?string $path = null) {
    abort_unless(app()->environment('local'), 404);

    return redirect()->away(
        rtrim(config('app.frontend_url'), '/').request()->getRequestUri(),
    );
})->where('path', '^(?!api(?:/|$)).*');
