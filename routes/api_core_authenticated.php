<?php

use App\Modules\Core\Http\Controllers\Api\AuthController;
use App\Modules\Core\Http\Controllers\Api\LocationController;
use App\Modules\Core\Http\Controllers\Api\OrganizationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authenticated Core API Routes
|--------------------------------------------------------------------------
*/

Route::controller(AuthController::class)->group(function (): void {
    Route::get('/me', 'me');
    Route::post('/logout', 'logout');
});

Route::apiResource('organizations', OrganizationController::class)
    ->only(['index', 'store', 'show']);

Route::post('/organizations/{organization}/active-location', [LocationController::class, 'switchActive'])->whereNumber('organization');\nRoute::get('/organizations/{organization}/locations', [LocationController::class, 'index'])->whereNumber('organization');
Route::post('/organizations/{organization}/locations', [LocationController::class, 'store'])->whereNumber('organization');
Route::patch('/organizations/{organization}/locations/{location}', [LocationController::class, 'update'])->whereNumber('organization')->whereNumber('location');
Route::post('/organizations/{organization}/locations/{location}/members', [LocationController::class, 'assignMember'])->whereNumber('organization')->whereNumber('location');
Route::delete('/organizations/{organization}/locations/{location}/members/{user}', [LocationController::class, 'removeMember'])->whereNumber('organization')->whereNumber('location')->whereNumber('user');
