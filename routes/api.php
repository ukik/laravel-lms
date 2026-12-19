<?php

use App\Modules\LMS\Http\Controllers\Api\MidtransWebhookController;
use App\Modules\LMS\Http\Controllers\Api\PaymentController;
use App\Modules\LMS\Http\Controllers\Api\PlatformPlanController;
use App\Modules\LMS\Http\Controllers\Api\CertificateController;
use App\Modules\LMS\Http\Controllers\Api\VideoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/api_core.php';

Route::get('/videos/{videoAsset}/stream/{userId}', [VideoController::class, 'streamSigned'])
    ->middleware('signed')
    ->name('videos.stream');

Route::get('/certificates/verify/{verificationCode}', [CertificateController::class, 'verify'])
    ->name('certificates.verify');

// Midtrans calls this public endpoint; authenticity is verified server-side.
Route::post('/payments/midtrans/notification', MidtransWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('payments.midtrans.notification');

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

    // Platform subscription plans and per-organization entitlements (SUPERADMIN only).
    Route::prefix('admin/subscription-plans')->controller(PlatformPlanController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('/{plan}', 'update')->whereNumber('plan');
        Route::patch('/subscriptions/{subscription}/overrides', 'override')->whereNumber('subscription');
    });

    // Platform payment administration (global SUPERADMIN only).
    Route::prefix('admin')->controller(PaymentController::class)->group(function (): void {
        Route::get('/payments/manual', 'adminQueue');
        Route::get('/payments/reconciliation', 'adminReconciliationQueue');
        Route::get('/payments/{payment}/proof', 'adminProof')->whereNumber('payment');
        Route::post('/payments/{payment}/approve', 'adminApprove')->whereNumber('payment');
        Route::post('/payments/{payment}/reject', 'adminReject')->whereNumber('payment');
        Route::post('/payments/{payment}/refund', 'adminRefund')->whereNumber('payment');
        Route::post('/payments/{payment}/reconcile', 'adminReconcileMidtrans')->whereNumber('payment');
        Route::post('/payments/{payment}/confirm-refund', 'adminConfirmManualRefund')->whereNumber('payment');
    });



    /*
    |--------------------------------------------------------------------------
    | Active Organization Routes
    |--------------------------------------------------------------------------
    */

    require __DIR__.'/api_lms.php';
});
