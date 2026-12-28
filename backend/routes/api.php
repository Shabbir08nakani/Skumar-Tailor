<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\GroupController;
use App\Http\Controllers\Api\V1\GroupCustomerController;
use App\Http\Controllers\Api\V1\InventoryCategoryController;
use App\Http\Controllers\Api\V1\InventoryItemController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\MeasurementController;
use App\Http\Controllers\Api\V1\MeasurementFieldController;
use App\Http\Controllers\Api\V1\OrderClothController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PasswordConfirmationController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SettingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'api_version' => 'v1',
    ]));

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login');
    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->middleware('auth:sanctum');
    Route::post('/auth/confirm-password', PasswordConfirmationController::class)
        ->middleware(['auth:sanctum', 'active', 'throttle:5,1']);
    Route::patch('/auth/profile', ProfileController::class)
        ->middleware(['auth:sanctum', 'active', 'throttle:mutations', 'throttle:password-check']);
    Route::post('/auth/password', PasswordController::class)
        ->middleware(['auth:sanctum', 'active', 'throttle:5,1']);
    Route::get('/auth/me', [AuthController::class, 'me'])
        ->middleware(['auth:sanctum', 'active']);

    Route::middleware(['auth:sanctum', 'active', 'throttle:mutations'])->group(function () {
        Route::middleware('permission:dashboard.view')->prefix('dashboard')->group(function () {
            Route::get('/summary', [DashboardController::class, 'summary']);
            Route::get('/recent-customers', [DashboardController::class, 'recentCustomers']);
            Route::get('/recent-orders', [DashboardController::class, 'recentOrders']);
            Route::get('/low-stock', [DashboardController::class, 'lowStock']);
        });

        Route::get('/customers/lookup', [CustomerController::class, 'lookup']);
        Route::apiResource('customers', CustomerController::class);
        Route::post('/customers/{customer}/reactivate', [CustomerController::class, 'reactivate']);

        Route::apiResource('groups', GroupController::class);
        Route::post('/groups/{group}/reactivate', [GroupController::class, 'reactivate']);
        Route::apiResource('groups.customers', GroupCustomerController::class)->only(['index', 'store', 'destroy']);

        Route::apiResource('measurements', MeasurementController::class)->only(['index', 'show', 'update']);
        Route::get('/customers/{customer}/measurements', [MeasurementController::class, 'forCustomer']);
        Route::post('/customers/{customer}/measurements', [MeasurementController::class, 'store']);
        Route::apiResource('measurement-fields', MeasurementFieldController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['measurement-fields' => 'field']);

        Route::apiResource('orders', OrderController::class)->except(['destroy']);
        Route::get('/orders/{order}/invoice', InvoiceController::class);
        Route::post('/orders/{order}/stage', [OrderController::class, 'stage']);
        Route::post('/orders/{order}/complete', [OrderController::class, 'complete']);
        Route::post('/orders/{order}/deliver', [OrderController::class, 'deliver']);
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
        Route::post('/orders/{order}/payments', [PaymentController::class, 'store']);
        Route::post('/orders/{order}/payments/{payment}/void', [PaymentController::class, 'void'])->scopeBindings();
        Route::post('/orders/{order}/items/{item}/cloths', [OrderClothController::class, 'store'])->scopeBindings();
        Route::delete('/orders/{order}/items/{item}/cloths/{cloth}', [OrderClothController::class, 'destroy'])->scopeBindings();
        Route::get('/customers/{customer}/orders', [OrderController::class, 'forCustomer']);
        Route::get('/groups/{group}/orders', [OrderController::class, 'forGroup']);

        Route::apiResource('inventory-items', InventoryItemController::class)->parameters(['inventory-items' => 'item']);
        Route::post('/inventory-items/{item}/reactivate', [InventoryItemController::class, 'reactivate']);
        Route::post('/inventory-items/{item}/stock-in', [InventoryItemController::class, 'move']);
        Route::post('/inventory-items/{item}/stock-out', [InventoryItemController::class, 'move']);
        Route::post('/inventory-items/{item}/adjust', [InventoryItemController::class, 'move']);
        Route::get('/inventory-items/{item}/movements', [InventoryItemController::class, 'movements']);
        Route::apiResource('inventory-categories', InventoryCategoryController::class)->only(['index', 'store']);

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/settings', [SettingController::class, 'show']);
            Route::get('/roles', [RoleController::class, 'index']);

            Route::middleware('password.recent')->group(function () {
                Route::patch('/settings', [SettingController::class, 'update']);
                Route::apiResource('roles', RoleController::class)->only(['store', 'update']);
            });
        });

        Route::middleware('permission:admins.view')->group(function () {
            Route::get('/admins', [AdminController::class, 'index']);
            Route::get('/admins/{admin}', [AdminController::class, 'show']);

            Route::middleware('password.recent')->group(function () {
                Route::post('/admins', [AdminController::class, 'store']);
                Route::match(['put', 'patch'], '/admins/{admin}', [AdminController::class, 'update']);
                Route::post('/admins/{admin}/activate', [AdminController::class, 'activate']);
                Route::post('/admins/{admin}/deactivate', [AdminController::class, 'deactivate']);
            });
        });
    });
});
