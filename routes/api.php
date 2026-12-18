<?php

use Illuminate\\Support\\Facades\\Route;

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'LMS API is running.',
    'data' => [
        'application' => config('app.name'),
        'version' => '1.0.0',
    ],
]));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (\\Illuminate\\Http\\Request $request) => $request->user());
});