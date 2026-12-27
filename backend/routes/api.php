<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AdminController;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'api_version' => 'v1',
    ]));

    Route::middleware('web')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1');
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum');
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->middleware('auth:sanctum');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('admins', AdminController::class)
            ->except(['destroy'])
            ->parameters(['admins' => 'admin']);
        Route::post('/admins/{admin}/activate', [AdminController::class, 'activate']);
        Route::post('/admins/{admin}/deactivate', [AdminController::class, 'deactivate']);
    });
});
