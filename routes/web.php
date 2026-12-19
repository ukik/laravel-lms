<?php

use App\Http\Controllers\Web\AttendanceController;
use App\Http\Controllers\Web\AnnouncementController;
use App\Http\Controllers\Web\ActivityLogController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\AssessmentController;
use App\Http\Controllers\Web\AssignmentController;
use App\Http\Controllers\Web\AcademicController;
use App\Http\Controllers\Web\SchoolStructureController;
use App\Http\Controllers\Web\SchoolRosterController;
use App\Http\Controllers\Web\LessonController;
use App\Http\Controllers\Web\BillingController;
use App\Http\Controllers\Web\BookmarkController;
use App\Http\Controllers\Web\CourseDiscussionController;
use App\Http\Controllers\Web\CourseDiscussionReportController;
use App\Http\Controllers\Web\CourseReviewController;
use App\Http\Controllers\Web\FriendController;
use App\Http\Controllers\Web\ContentReactionController;
use App\Http\Controllers\Web\CourseController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\OrganizationController;
use App\Http\Controllers\Web\StudentLearningController;
use App\Http\Controllers\Web\ParentLearningController;
use App\Http\Controllers\Web\CourseAssetController;
use App\Http\Controllers\Web\CertificateController;
use Illuminate\Support\Facades\Route;

Route::get('/certificates/verify/{verificationCode}', [CertificateController::class, 'verify'])->name('web.certificates.verify');

require __DIR__.'/web_core.php';

Route::middleware('auth')->group(function (): void {
    require __DIR__.'/web_core_authenticated.php';

    Route::get('/', fn () => redirect()->route('web.dashboard'))->name('web.home');

    Route::get('/organizations', [OrganizationController::class, 'index'])->name('web.organizations.index');
    Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->whereNumber('organization')->name('web.organizations.show');
    Route::post('/organizations', [OrganizationController::class, 'store'])->name('web.organizations.store');
    Route::patch('/organizations/{organization}', [OrganizationController::class, 'update'])->whereNumber('organization')->name('web.organizations.update');
    Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])->whereNumber('organization')->name('web.organizations.destroy');
    Route::post('/organizations/{organization}/switch', [OrganizationController::class, 'switch'])->name('web.organizations.switch');

    // Platform-level subscription payment review is restricted to SUPERADMIN.
    Route::get('/platform/payments/manual', [BillingController::class, 'platformQueue'])->name('web.billing.platform.queue');
    Route::get('/platform/payments/{payment}/proof', [BillingController::class, 'platformProof'])->whereNumber('payment')->name('web.billing.platform.proof');
    Route::post('/platform/payments/{payment}/review', [BillingController::class, 'review'])->whereNumber('payment')->name('web.billing.platform.review');
    Route::get('/platform/payments/reconciliation', [BillingController::class, 'platformReconciliationQueue'])->name('web.billing.platform.reconciliation');
    Route::post('/platform/payments/{payment}/refund', [BillingController::class, 'adminRefund'])->whereNumber('payment')->name('web.billing.platform.refund');
    Route::post('/platform/payments/{payment}/confirm-refund', [BillingController::class, 'confirmManualRefund'])->whereNumber('payment')->name('web.billing.platform.confirm-refund');

    require __DIR__.'/web_lms.php';);
});

require __DIR__.'/web_sosmed.php';
