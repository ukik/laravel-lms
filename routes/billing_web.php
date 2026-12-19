<?php

use App\Modules\Billing\Http\Controllers\Web\PlatformPlanController;
use App\Modules\Billing\Http\Controllers\Web\OrganizationBillingController;
use Illuminate\Support\Facades\Route;

// Platform subscription plans and entitlement administration.
Route::get('/platform/plans', [PlatformPlanController::class, 'index'])->name('web.platform.plans.index');
Route::post('/platform/plans', [PlatformPlanController::class, 'store'])->name('web.platform.plans.store');
Route::patch('/platform/plans/{plan}', [PlatformPlanController::class, 'update'])->whereNumber('plan')->name('web.platform.plans.update');
Route::patch('/platform/subscriptions/{subscription}/overrides', [PlatformPlanController::class, 'override'])->whereNumber('subscription')->name('web.platform.plans.override');

 // Platform payment administration.
Route::get('/platform/payments/manual', [OrganizationBillingController::class, 'platformQueue'])->name('web.billing.platform.queue');
Route::get('/platform/payments/{payment}/proof', [OrganizationBillingController::class, 'platformProof'])->whereNumber('payment')->name('web.billing.platform.proof');
Route::post('/platform/payments/{payment}/review', [OrganizationBillingController::class, 'review'])->whereNumber('payment')->name('web.billing.platform.review');
Route::get('/platform/payments/reconciliation', [OrganizationBillingController::class, 'platformReconciliationQueue'])->name('web.billing.platform.reconciliation');
Route::post('/platform/payments/{payment}/reconcile', [OrganizationBillingController::class, 'reconcileMidtrans'])->whereNumber('payment')->name('web.billing.platform.reconcile');

// Organization billing screens and payment workflows.
Route::middleware('active.web.organization')->group(function (): void {
    Route::get('/billing', [OrganizationBillingController::class, 'index'])->name('web.billing.index');
    Route::post('/billing/orders/{order}/payment', [OrganizationBillingController::class, 'initializePayment'])->whereNumber('order')->name('web.billing.payment.initialize');
    Route::get('/billing/payments/{payment}/manual', [OrganizationBillingController::class, 'manualPayment'])->whereNumber('payment')->name('web.billing.manual');
    Route::post('/billing/payments/{payment}/proof', [OrganizationBillingController::class, 'submitProof'])->whereNumber('payment')->name('web.billing.proof.submit');
    Route::get('/billing/payments/{payment}/proof', [OrganizationBillingController::class, 'proof'])->whereNumber('payment')->name('web.billing.proof');
    Route::get('/billing/payments/manual-review', [OrganizationBillingController::class, 'organizationQueue'])->name('web.billing.organization.queue');
    Route::post('/billing/payments/{payment}/review', [OrganizationBillingController::class, 'review'])->whereNumber('payment')->name('web.billing.review');
    Route::post('/billing/subscription/cancel', [OrganizationBillingController::class, 'cancelSubscription'])->name('web.billing.subscription.cancel');
    Route::put('/billing/bank-accounts', [OrganizationBillingController::class, 'updateBankAccounts'])->name('web.billing.bank-accounts.update');
});
