<?php

use App\Modules\Billing\Http\Controllers\Api\MidtransWebhookController;
use App\Modules\Billing\Http\Controllers\Api\OrganizationBillingController;
use App\Modules\Billing\Http\Controllers\Api\PaymentController;
use App\Modules\Billing\Http\Controllers\Api\PlatformPlanController;
use Illuminate\Support\Facades\Route;

// Public payment gateway callback; signature and transaction are verified by Billing.
Route::post('/payments/midtrans/notification', MidtransWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('payments.midtrans.notification');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::prefix('admin/subscription-plans')->controller(PlatformPlanController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('/{plan}', 'update')->whereNumber('plan');
        Route::patch('/subscriptions/{subscription}/overrides', 'override')->whereNumber('subscription');
    });

    Route::prefix('admin')->controller(PaymentController::class)->group(function (): void {
        Route::get('/payments/manual', 'adminQueue');
        Route::get('/payments/reconciliation', 'adminReconciliationQueue');
        Route::get('/payments/{payment}/proof', 'adminProof')->whereNumber('payment');
        Route::post('/payments/{payment}/approve', 'adminApprove')->whereNumber('payment');
        Route::post('/payments/{payment}/reject', 'adminReject')->whereNumber('payment');
        Route::post('/payments/{payment}/reconcile', 'adminReconcileMidtrans')->whereNumber('payment');
    });

    Route::prefix('organization')
        ->middleware(['active.organization', 'subscription.access'])
        ->controller(PaymentController::class)
        ->group(function (): void {
            Route::post('/orders/{order}/payment', 'initialize')->whereNumber('order');
            Route::post('/payments/{payment}/proof', 'submitProof')->whereNumber('payment');
            Route::get('/payments/{payment}/proof', 'organizationProof')->whereNumber('payment');
            Route::get('/payments/manual', 'organizationQueue');
            Route::post('/payments/{payment}/approve', 'organizationApprove')->whereNumber('payment');
            Route::post('/payments/{payment}/reject', 'organizationReject')->whereNumber('payment');
            Route::put('/billing/bank-accounts', 'updateBankAccounts');
        });
    Route::prefix('organization')
        ->middleware(['active.organization', 'subscription.access'])
        ->controller(OrganizationBillingController::class)
        ->group(function (): void {
            Route::get('/subscription-plans', 'plans')->middleware('organization.permission:billing.view');
            Route::get('/subscription', 'subscription')->middleware('organization.permission:billing.view');
            Route::get('/orders', 'orders');
            Route::get('/invoices', 'invoices');
            Route::post('/subscription/cancel', 'cancelSubscription')->middleware('organization.permission:billing.manage');
        });

});
