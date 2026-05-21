<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Admin\ApplicationController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\ExternalUserController;
use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\SessionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider or bootstrap/app.php
| which assigns the "api" middleware group.
|
*/

Route::prefix('v1')->group(function () {
    
    // Public authentication route
    Route::post('auth/login', [AuthController::class, 'login']);

    // Protected authentication routes
    Route::middleware(['web', 'auth:api,web'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // Admin management routes
        Route::prefix('admin')->group(function () {
            // Applications CRUD
            Route::apiResource('applications', ApplicationController::class);

            // Users CRUD & mappings
            Route::get('users/fetch-external', [ExternalUserController::class, 'fetch']);
            Route::post('users/import-external', [ExternalUserController::class, 'import']);
            Route::apiResource('users', UserController::class);
            Route::post('users/assign-role', [UserController::class, 'assignRole']);
            Route::post('users/remove-access', [UserController::class, 'removeAccess']);
            Route::get('roles', [UserController::class, 'roles']);

            // Audit Trail
            Route::get('audit-logs', [AuditLogController::class, 'index']);

            // Active Sessions
            Route::get('sessions', [SessionController::class, 'index']);
            Route::post('sessions/{id}/revoke', [SessionController::class, 'revoke']);
        });
    });
});
