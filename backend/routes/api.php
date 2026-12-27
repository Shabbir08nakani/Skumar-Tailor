<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Support\Facades\Route;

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
        Route::middleware('permission:dashboard.view')->prefix('dashboard')->group(function () {
            Route::get('/summary', [DashboardController::class, 'summary']);
            Route::get('/recent-customers', [DashboardController::class, 'recentCustomers']);
            Route::get('/recent-orders', [DashboardController::class, 'recentOrders']);
            Route::get('/low-stock', [DashboardController::class, 'lowStock']);
        });

        Route::apiResource('admins', AdminController::class)
            ->except(['destroy'])
            ->parameters(['admins' => 'admin']);
        Route::post('/admins/{admin}/activate', [AdminController::class, 'activate']);
        Route::post('/admins/{admin}/deactivate', [AdminController::class, 'deactivate']);
    });
});
