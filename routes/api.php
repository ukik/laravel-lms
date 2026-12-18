<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\RoleController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'LMS API is running.',
    'data' => [
        'application' => config('app.name'),
        'version' => '1.0.0',
    ],
]));

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('organizations', OrganizationController::class)
        ->only(['index', 'store', 'show']);

    Route::middleware(['active.organization'])->group(function (): void {
        Route::get('/organization/members', [OrganizationController::class, 'members'])
            ->middleware('organization.permission:member.view');

        Route::get('/organization/roles', [RoleController::class, 'index'])
            ->middleware('organization.permission:role.view');

        Route::post('/organization/roles', [RoleController::class, 'store'])
            ->middleware('organization.permission:role.manage');

        Route::patch('/organization/roles/{role}', [RoleController::class, 'update'])
            ->middleware('organization.permission:role.manage');

        Route::put('/organization/members/{user}/role', [RoleController::class, 'assign'])
            ->middleware('organization.permission:member.manage');
    });
});