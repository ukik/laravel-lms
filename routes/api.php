<?php

use App\Modules\LMS\Http\Controllers\Api\CertificateController;
use App\Modules\LMS\Http\Controllers\Api\VideoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/api_core.php';
require __DIR__.'/billing_api.php';

Route::get('/videos/{videoAsset}/stream/{userId}', [VideoController::class, 'streamSigned'])
    ->middleware('signed')
    ->name('videos.stream');

Route::get('/certificates/verify/{verificationCode}', [CertificateController::class, 'verify'])
    ->name('certificates.verify');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function (): void {
    require __DIR__.'/api_core_authenticated.php';
    require __DIR__.'/api_acl_global.php';

    // Organization ACL is independent from LMS subscription access.
    Route::prefix('organization')->middleware('active.organization')->group(function (): void {
        require __DIR__.'/api_acl.php';
    });


    /*
    |--------------------------------------------------------------------------
    | Active Organization Routes
    |--------------------------------------------------------------------------
    */

    require __DIR__.'/api_lms.php';
});
