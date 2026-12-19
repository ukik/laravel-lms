<?php

use App\Modules\Core\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Core API Routes
|--------------------------------------------------------------------------
|
| Health and account authentication endpoints. These routes are registered
| by the API entry point and intentionally do not require an organization.
|
*/

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'LMS API is running.',
    'data' => [
        'application' => config('app.name'),
        'version' => '1.0.0',
    ],
]));

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
