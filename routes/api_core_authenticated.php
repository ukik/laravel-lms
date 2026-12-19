<?php

use App\Modules\Core\Http\Controllers\Api\AuthController;
use App\Modules\Core\Http\Controllers\Api\OrganizationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authenticated Core API Routes
|--------------------------------------------------------------------------
|
| This file is required from the auth:sanctum group in api.php.
|
*/

// Authentication
    Route::controller(AuthController::class)->group(function (): void {
        Route::get('/me', 'me');
        Route::post('/logout', 'logout');
    });


    // Organization management
    Route::apiResource('organizations', OrganizationController::class)
        ->only(['index', 'store', 'show']);
