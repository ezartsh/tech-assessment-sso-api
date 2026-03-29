<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {

    // --- Public auth routes (rate limited) ---
    Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
        Route::post('google', [AuthController::class, 'google']);
        Route::post('facebook', [AuthController::class, 'facebook']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('register', [AuthController::class, 'register']);
    });

    // --- Authenticated routes ---
    Route::middleware('auth:api')->group(function (): void {

        // Token refresh (under auth prefix)
        Route::post('auth/token/refresh/', [AuthController::class, 'refresh']);

        // User profile
        Route::get('users/profile/', [UserController::class, 'show']);
        Route::put('users/profile/', [UserController::class, 'update']);

        // Admin only
        Route::middleware('admin')->group(function (): void {
            Route::get('admin/users/', [AdminController::class, 'index']);
        });
    });
});
