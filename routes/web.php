<?php

use App\Modules\LMS\Http\Controllers\Web\BillingController;
use App\Modules\LMS\Http\Controllers\Web\CertificateController;
use Illuminate\Support\Facades\Route;

Route::get('/certificates/verify/{verificationCode}', [CertificateController::class, 'verify'])->name('web.certificates.verify');

require __DIR__.'/web_core.php';

Route::middleware('auth')->group(function (): void {
    require __DIR__.'/web_core_authenticated.php';
    require __DIR__.'/web_acl_global.php';

    Route::get('/', fn () => redirect()->route('web.dashboard'))->name('web.home');



    // Platform subscription plan and entitlement configuration (SUPERADMIN only).\n    Route::get('/platform/plans', [PlatformPlanController::class, 'index'])->name('web.platform.plans.index');\n    Route::post('/platform/plans', [PlatformPlanController::class, 'store'])->name('web.platform.plans.store');\n    Route::patch('/platform/plans/{plan}', [PlatformPlanController::class, 'update'])->whereNumber('plan')->name('web.platform.plans.update');\n    Route::patch('/platform/subscriptions/{subscription}/overrides', [PlatformPlanController::class, 'override'])->whereNumber('subscription')->name('web.platform.plans.override');\n\n    // Platform-level subscription payment review is restricted to SUPERADMIN.
    Route::get('/platform/payments/manual', [BillingController::class, 'platformQueue'])->name('web.billing.platform.queue');
    Route::get('/platform/payments/{payment}/proof', [BillingController::class, 'platformProof'])->whereNumber('payment')->name('web.billing.platform.proof');
    Route::post('/platform/payments/{payment}/review', [BillingController::class, 'review'])->whereNumber('payment')->name('web.billing.platform.review');
    Route::get('/platform/payments/reconciliation', [BillingController::class, 'platformReconciliationQueue'])->name('web.billing.platform.reconciliation');
    Route::post('/platform/payments/{payment}/refund', [BillingController::class, 'adminRefund'])->whereNumber('payment')->name('web.billing.platform.refund');
    Route::post('/platform/payments/{payment}/confirm-refund', [BillingController::class, 'confirmManualRefund'])->whereNumber('payment')->name('web.billing.platform.confirm-refund');

    require __DIR__.'/web_lms.php';
});

require __DIR__.'/web_sosmed.php';
