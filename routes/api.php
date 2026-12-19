<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AcademicTermController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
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
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\ParentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SchoolRosterController;
use App\Http\Controllers\Api\SchoolStructureController;
use App\Http\Controllers\Api\VideoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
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
    // Authentication
    Route::controller(AuthController::class)->group(function (): void {
        Route::get('/me', 'me');
        Route::post('/logout', 'logout');
    });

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

    Route::prefix('organization')
        ->middleware(['active.organization', 'subscription.access'])
        ->group(function (): void {
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->middleware('organization.permission:activity.view');

            // Organization members and roles
            Route::controller(OrganizationController::class)->group(function (): void {
                Route::get('/members', 'members')
                    ->middleware('organization.permission:member.view');

                Route::post('/members', 'addMember')
                    ->middleware('organization.permission:member.manage');
            });

            Route::controller(RoleController::class)->group(function (): void {
                Route::get('/permissions', 'permissions')
                    ->middleware('organization.permission:role.view');

                Route::get('/roles', 'index')
                    ->middleware('organization.permission:role.view');

                Route::post('/roles', 'store')
                    ->middleware('organization.permission:role.manage');

                Route::patch('/roles/{role}', 'update')
                    ->middleware('organization.permission:role.manage');

                Route::delete('/roles/{role}', 'destroy')
                    ->middleware('organization.permission:role.manage');

                Route::put('/members/{user}/role', 'assign')
                    ->middleware('organization.permission:member.manage');
            });

            // Academic years and terms
            Route::controller(AcademicYearController::class)->group(function (): void {
                Route::get('/academic-years', 'index')
                    ->middleware('organization.permission:academic_year.view');

                Route::post('/academic-years', 'store')
                    ->middleware('organization.permission:academic_year.manage');

                Route::get('/academic-years/{academicYear}', 'show')
                    ->middleware('organization.permission:academic_year.view');

                Route::patch('/academic-years/{academicYear}', 'update')
                    ->middleware('organization.permission:academic_year.manage');

                Route::delete('/academic-years/{academicYear}', 'destroy')
                    ->middleware('organization.permission:academic_year.manage');

                Route::get('/academic-years/{academicYear}/terms', 'terms')
                    ->middleware('organization.permission:academic_year.view');

                Route::post('/academic-years/{academicYear}/terms', 'storeTerm')
                    ->middleware('organization.permission:academic_year.manage');
            });

            Route::controller(AcademicTermController::class)->group(function (): void {
                Route::patch('/academic-terms/{academicTerm}', 'update')
                    ->middleware('organization.permission:academic_year.manage');

                Route::delete('/academic-terms/{academicTerm}', 'destroy')
                    ->middleware('organization.permission:academic_year.manage');
            });

            // School structure
            Route::controller(SchoolStructureController::class)->group(function (): void {
                Route::get('/{resource}', 'index')
                    ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
                    ->middleware('organization.permission:school_structure.view');

                Route::post('/{resource}', 'store')
                    ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
                    ->middleware('organization.permission:school_structure.manage');

                Route::patch('/{resource}/{id}', 'update')
                    ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
                    ->whereNumber('id')
                    ->middleware('organization.permission:school_structure.manage');

                Route::delete('/{resource}/{id}', 'destroy')
                    ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
                    ->whereNumber('id')
                    ->middleware('organization.permission:school_structure.manage');
            });

            // Teacher assignments, student enrollments, and guardians
            foreach ([
                'teacher-assignments' => 'teacher_assignment',
                'student-enrollments' => 'student_enrollment',
                'student-guardians' => 'student_guardian',
            ] as $resource => $permission) {
                Route::controller(SchoolRosterController::class)->group(function () use ($resource, $permission): void {
                    Route::get('/' . $resource, 'index')
                        ->defaults('resource', $resource)
                        ->middleware('organization.permission:' . $permission . '.view');

                    Route::post('/' . $resource, 'store')
                        ->defaults('resource', $resource)
                        ->middleware('organization.permission:' . $permission . '.manage');

                    Route::patch('/' . $resource . '/{id}', 'update')
                        ->defaults('resource', $resource)
                        ->whereNumber('id')
                        ->middleware('organization.permission:' . $permission . '.manage');

                    Route::delete('/' . $resource . '/{id}', 'destroy')
                        ->defaults('resource', $resource)
                        ->whereNumber('id')
                        ->middleware('organization.permission:' . $permission . '.manage');
                });
            }

            // Courses and lessons
            Route::controller(CourseController::class)->group(function (): void {
                Route::get('/courses', 'index')
                    ->middleware('organization.permission:course.view');

                Route::post('/courses', 'store')
                    ->middleware('organization.permission:course.manage');

                Route::get('/courses/{id}', 'show')
                    ->whereNumber('id')
                    ->middleware('organization.permission:course.view');

                Route::patch('/courses/{id}', 'update')
                    ->whereNumber('id')
                    ->middleware('organization.permission:course.manage');

                Route::delete('/courses/{id}', 'destroy')
                    ->whereNumber('id')
                    ->middleware('organization.permission:course.manage');

                Route::get('/courses/{courseId}/lessons', 'lessons')
                    ->whereNumber('courseId')
                    ->middleware('organization.permission:course.view');

                Route::post('/courses/{courseId}/lessons', 'storeLesson')
                    ->whereNumber('courseId')
                    ->middleware('organization.permission:lesson.manage');

                Route::patch('/courses/{courseId}/lessons/{lessonId}', 'updateLesson')
                    ->whereNumber('courseId')
                    ->whereNumber('lessonId')
                    ->middleware('organization.permission:lesson.manage');

                Route::delete('/courses/{courseId}/lessons/{lessonId}', 'destroyLesson')
                    ->whereNumber('courseId')
                    ->whereNumber('lessonId')
                    ->middleware('organization.permission:lesson.manage');
            });

            // Assessments, questions, and learner attempts
            Route::controller(AssessmentController::class)->middleware('subscription.feature:assessments')->group(function (): void {
                Route::get('/courses/{courseId}/assessments', 'index')
                    ->whereNumber('courseId')
                    ->middleware('organization.permission:assessment.view');

                Route::post('/courses/{courseId}/assessments', 'store')
                    ->whereNumber('courseId')
                    ->middleware('organization.permission:assessment.manage');

                Route::patch('/courses/{courseId}/assessments/{assessmentId}', 'update')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->middleware('organization.permission:assessment.manage');

                Route::delete('/courses/{courseId}/assessments/{assessmentId}', 'destroy')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->middleware('organization.permission:assessment.manage');

                Route::get('/courses/{courseId}/assessments/{assessmentId}/questions', 'questions')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->middleware('organization.permission:assessment.view');

                Route::post('/courses/{courseId}/assessments/{assessmentId}/questions', 'storeQuestion')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->middleware('organization.permission:assessment.manage');

                Route::patch('/courses/{courseId}/assessments/{assessmentId}/questions/{questionId}', 'updateQuestion')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->whereNumber('questionId')
                    ->middleware('organization.permission:assessment.manage');

                Route::delete('/courses/{courseId}/assessments/{assessmentId}/questions/{questionId}', 'destroyQuestion')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->whereNumber('questionId')
                    ->middleware('organization.permission:assessment.manage');

                Route::get('/available-assessments', 'available');

                Route::post('/assessments/{assessmentId}/attempts', 'start')
                    ->whereNumber('assessmentId');

                Route::get('/courses/{courseId}/assessments/{assessmentId}/attempts', 'attempts')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->middleware('organization.permission:assessment.view');

                Route::post('/assessments/{assessmentId}/attempts/{attemptId}/submit', 'submit')
                    ->whereNumber('assessmentId')
                    ->whereNumber('attemptId');

                Route::patch('/courses/{courseId}/assessments/{assessmentId}/attempts/{attemptId}/grade', 'grade')
                    ->whereNumber('courseId')
                    ->whereNumber('assessmentId')
                    ->whereNumber('attemptId')
                    ->middleware('organization.permission:assessment.manage');

                Route::get('/assessments/{assessmentId}/attempts/{attemptId}/result', 'result')
                    ->whereNumber('assessmentId')
                    ->whereNumber('attemptId');
            });

            // Assignments and grading
            Route::controller(AssignmentController::class)->group(function (): void {
                Route::get('/courses/{courseId}/assignments', 'index')
                    ->whereNumber('courseId')
                    ->middleware('organization.permission:assignment.view');

                Route::post('/courses/{courseId}/assignments', 'store')
                    ->whereNumber('courseId')
                    ->middleware('organization.permission:assignment.manage');

                Route::patch('/courses/{courseId}/assignments/{assignmentId}', 'update')
                    ->whereNumber('courseId')
                    ->whereNumber('assignmentId')
                    ->middleware('organization.permission:assignment.manage');

                Route::delete('/courses/{courseId}/assignments/{assignmentId}', 'destroy')
                    ->whereNumber('courseId')
                    ->whereNumber('assignmentId')
                    ->middleware('organization.permission:assignment.manage');

                Route::get('/available-assignments', 'available');

                Route::post('/assignments/{assignmentId}/submit', 'submit')
                    ->whereNumber('assignmentId');

                Route::get('/courses/{courseId}/assignments/{assignmentId}/submissions', 'submissions')
                    ->whereNumber('courseId')
                    ->whereNumber('assignmentId')
                    ->middleware('organization.permission:assignment.view');

                Route::patch('/courses/{courseId}/assignments/{assignmentId}/submissions/{submissionId}/grade', 'grade')
                    ->whereNumber('courseId')
                    ->whereNumber('assignmentId')
                    ->whereNumber('submissionId')
                    ->middleware('organization.permission:assignment.manage');
            });

            // Attendance
            Route::controller(AttendanceController::class)->middleware('subscription.feature:attendance')->group(function (): void {
                Route::get('/attendance', 'index')
                    ->middleware('organization.permission:attendance.view');

                Route::post('/attendance', 'store')
                    ->middleware('organization.permission:attendance.manage');

                Route::get('/attendance/{id}', 'show')
                    ->whereNumber('id')
                    ->middleware('organization.permission:attendance.view');

                Route::put('/attendance/{id}/records', 'mark')
                    ->whereNumber('id')
                    ->middleware('organization.permission:attendance.manage');

                Route::get('/my-attendance', 'mine');
            });

            // Announcements
            Route::controller(AnnouncementController::class)->middleware('subscription.feature:announcements')->group(function (): void {
                Route::get('/announcements', 'index')
                    ->middleware('organization.permission:announcement.view');

                Route::post('/announcements', 'store')
                    ->middleware('organization.permission:announcement.manage');

                Route::patch('/announcements/{id}', 'update')
                    ->whereNumber('id')
                    ->middleware('organization.permission:announcement.manage');

                Route::delete('/announcements/{id}', 'destroy')
                    ->whereNumber('id')
                    ->middleware('organization.permission:announcement.manage');

                Route::get('/my-announcements', 'mine');

                Route::post('/announcements/{id}/read', 'read')
                    ->whereNumber('id');
            });

            // Reports
            Route::controller(ReportController::class)->middleware('subscription.feature:reports')->group(function (): void {
                Route::get('/reports/overview', 'overview')
                    ->middleware('organization.permission:report.view');

                Route::get('/reports/courses', 'courses')
                    ->middleware('organization.permission:report.view');

                Route::get('/reports/attendance', 'attendance')
                    ->middleware('organization.permission:report.view');

                Route::get('/reports/students/{studentId}', 'student')
                    ->whereNumber('studentId')
                    ->middleware('organization.permission:report.view');
            });

            // Parent access to linked student records
            Route::controller(ParentController::class)->group(function (): void {
                Route::get('/my-children', 'children');

                Route::get('/my-children/{studentId}/attendance', 'attendance')
                    ->whereNumber('studentId');

                Route::get('/my-children/{studentId}/learning', 'learning')
                    ->whereNumber('studentId');
            });

            // Organization-scoped notification inbox.
            Route::controller(NotificationController::class)->prefix('notifications')->group(function (): void {
                Route::get('/', 'index');
                Route::patch('/read-all', 'readAll');
                Route::patch('/{notificationId}/read', 'read');
            });

            // Learning content reactions (one like per user and content item).
            Route::controller(ContentReactionController::class)->group(function (): void {
                Route::post('/reactions/{type}/{id}', 'store')->whereNumber('id')->where('type', 'lessons|discussions|replies')->middleware('throttle:60,1');
                Route::delete('/reactions/{type}/{id}', 'destroy')->whereNumber('id')->where('type', 'lessons|discussions|replies')->middleware('throttle:60,1');
            });

            // Course ratings and reviews.
            Route::controller(CourseReviewController::class)->prefix('courses/{courseId}/reviews')->group(function (): void {
                Route::get('/', 'index')->whereNumber('courseId');
                Route::post('/', 'store')->whereNumber('courseId')->middleware('throttle:10,1');
            });
            Route::controller(CourseReviewController::class)->prefix('course-reviews/{reviewId}')->group(function (): void {
                Route::put('/', 'update')->whereNumber('reviewId')->middleware('throttle:10,1');
                Route::delete('/', 'destroy')->whereNumber('reviewId')->middleware('throttle:10,1');
                Route::put('/response', 'respond')->whereNumber('reviewId')->middleware('throttle:10,1');
            });

            // Learning catalog, enrollments, bookmarks, and course discussions
            Route::controller(CourseDiscussionController::class)->prefix('courses/{courseId}/discussions')->group(function (): void {
                Route::get('/', 'index')->whereNumber('courseId');
                Route::post('/', 'store')->whereNumber('courseId');
                Route::post('/{discussionId}/replies', 'reply')->whereNumber('courseId')->whereNumber('discussionId');
                Route::patch('/{discussionId}', 'update')->whereNumber('courseId')->whereNumber('discussionId')->middleware('throttle:20,1');
                Route::patch('/{discussionId}/replies/{replyId}', 'updateReply')->whereNumber('courseId')->whereNumber('discussionId')->whereNumber('replyId')->middleware('throttle:20,1');
                Route::post('/{discussionId}/reports', [CourseDiscussionReportController::class, 'store'])->whereNumber('courseId')->whereNumber('discussionId')->middleware('throttle:5,1');
                Route::patch('/{discussionId}/moderation', 'moderate')->whereNumber('courseId')->whereNumber('discussionId')->middleware('throttle:30,1');
                Route::delete('/{discussionId}/replies/{replyId}', 'destroyReply')->whereNumber('courseId')->whereNumber('discussionId')->whereNumber('replyId')->middleware('throttle:30,1');
            });

            Route::controller(CourseDiscussionReportController::class)->prefix('courses/{courseId}/discussion-reports')->group(function (): void {
                Route::get('/', 'index')->whereNumber('courseId');
                Route::patch('/{reportId}', 'review')->whereNumber('courseId')->whereNumber('reportId')->middleware('throttle:30,1');
            });

            Route::controller(BookmarkController::class)->prefix('bookmarks')->group(function (): void {
                Route::get('/', 'index');
                Route::post('/courses/{courseId}', 'storeCourse')->whereNumber('courseId');
                Route::delete('/courses/{courseId}', 'destroyCourse')->whereNumber('courseId');
                Route::post('/courses/{courseId}/lessons/{lessonId}', 'storeLesson')->whereNumber('courseId')->whereNumber('lessonId');
                Route::delete('/courses/{courseId}/lessons/{lessonId}', 'destroyLesson')->whereNumber('courseId')->whereNumber('lessonId');
            });

            Route::controller(CourseLearningController::class)->group(function (): void {
                Route::get('/course-catalog', 'catalog');

                Route::post('/courses/{courseId}/enroll', 'enroll')
                    ->whereNumber('courseId');

                Route::get('/my-courses', 'myCourses');

                Route::get('/my-courses/{courseId}', 'myCourse')
                    ->whereNumber('courseId');

                Route::put('/courses/{courseId}/lessons/{lessonId}/progress', 'progress')
                    ->whereNumber('courseId')
                    ->whereNumber('lessonId');
            });

            // Video upload and playback authorization
            Route::controller(VideoController::class)->middleware('subscription.feature:video_streaming')->group(function (): void {
                Route::post('/courses/{courseId}/lessons/{lessonId}/video', 'upload')
                    ->whereNumber('courseId')
                    ->whereNumber('lessonId')
                    ->middleware('organization.permission:lesson.manage');

                Route::get('/courses/{courseId}/lessons/{lessonId}/video', 'stream')
                    ->whereNumber('courseId')
                    ->whereNumber('lessonId');
            });

            // Assignments and lesson attachments
            Route::controller(AttachmentController::class)->group(function (): void {
                Route::post('/courses/{courseId}/lessons/{lessonId}/attachments', 'storeLesson')
                    ->whereNumber('courseId')
                    ->whereNumber('lessonId')
                    ->middleware('organization.permission:lesson.manage');

                Route::post('/assignments/{assignmentId}/submissions/{submissionId}/attachments', 'storeSubmission')
                    ->whereNumber('assignmentId')
                    ->whereNumber('submissionId');

                Route::get('/attachments/{attachmentId}', 'download')
                    ->whereNumber('attachmentId');

                Route::delete('/attachments/{attachmentId}', 'destroy')
                    ->whereNumber('attachmentId');
            });

            // Certificates
            Route::controller(CertificateController::class)->middleware('subscription.feature:certificates')->group(function (): void {
                Route::post('/my-courses/{courseId}/certificate', 'issue')
                    ->whereNumber('courseId');

                Route::get('/my-certificates', 'mine');

                Route::get('/my-certificates/{certificateId}/download', 'download')
                    ->whereNumber('certificateId');
            });

            // Manual payment proof and organization payment review.
            Route::controller(PaymentController::class)->group(function (): void {
                Route::post('/orders/{order}/payment', 'initialize')->whereNumber('order');
                Route::post('/payments/{payment}/proof', 'submitProof')->whereNumber('payment');
                Route::get('/payments/{payment}/proof', 'organizationProof')->whereNumber('payment');
                Route::get('/payments/manual', 'organizationQueue');
                Route::post('/payments/{payment}/approve', 'organizationApprove')->whereNumber('payment');
                Route::post('/payments/{payment}/reject', 'organizationReject')->whereNumber('payment');
                Route::post('/payments/{payment}/confirm-refund', 'organizationConfirmManualRefund')->whereNumber('payment');
                Route::put('/billing/bank-accounts', 'updateBankAccounts');
            });

            // Subscription and billing
            Route::controller(BillingController::class)->group(function (): void {
                Route::get('/subscription-plans', 'plans')->middleware('organization.permission:billing.view');
                Route::get('/subscription', 'subscription')->middleware('organization.permission:billing.view');
                Route::get('/orders', 'orders');
                Route::get('/invoices', 'invoices');
                Route::post('/checkout', 'checkout');
                Route::post('/subscription/cancel', 'cancelSubscription')->middleware('organization.permission:billing.manage');
            });
        });
});
