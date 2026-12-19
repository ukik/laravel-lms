<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AcademicTermController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\BookmarkController;
use App\Http\Controllers\Api\CourseDiscussionController;
use App\Http\Controllers\Api\CourseDiscussionReportController;
use App\Http\Controllers\Api\CourseReviewController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ContentReactionController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseLearningController;
use App\Http\Controllers\Api\ParentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SchoolRosterController;
use App\Http\Controllers\Api\SchoolStructureController;
use App\Http\Controllers\Api\VideoController;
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

    // Platform payment administration (global SUPERADMIN only).
    Route::prefix('admin')->controller(PaymentController::class)->group(function (): void {
        Route::get('/payments/manual', 'adminQueue');
        Route::get('/payments/reconciliation', 'adminReconciliationQueue');
        Route::get('/payments/{payment}/proof', 'adminProof')->whereNumber('payment');
        Route::post('/payments/{payment}/approve', 'adminApprove')->whereNumber('payment');
        Route::post('/payments/{payment}/reject', 'adminReject')->whereNumber('payment');
        Route::post('/payments/{payment}/refund', 'adminRefund')->whereNumber('payment');
        Route::post('/payments/{payment}/confirm-refund', 'adminConfirmManualRefund')->whereNumber('payment');
    });

    // Organization management
    Route::apiResource('organizations', OrganizationController::class)
        ->only(['index', 'store', 'show']);

    /*
    |--------------------------------------------------------------------------
    | Active Organization Routes
    |--------------------------------------------------------------------------
    */

    require __DIR__.'/api_lms.php';);
});
