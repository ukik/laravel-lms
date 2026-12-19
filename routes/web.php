<?php

use App\Http\Controllers\Web\AccessController;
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
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BillingController;
use App\Http\Controllers\Web\BookmarkController;
use App\Http\Controllers\Web\CourseDiscussionController;
use App\Http\Controllers\Web\CourseDiscussionReportController;
use App\Http\Controllers\Web\CourseReviewController;
use App\Http\Controllers\Web\NotificationController;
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

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('web.login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('web.register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('web.register.store');
    Route::get('/forgot-password', [AuthController::class, 'forgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('web.logout');

    // Global social network: friendships belong to user accounts, not organizations.
    Route::get('/people', [FriendController::class, 'people'])->name('web.friends.people');
    Route::get('/people/{user}', [FriendController::class, 'profile'])->whereNumber('user')->name('web.friends.profile');
    Route::post('/people/{user}/block', [FriendController::class, 'block'])->whereNumber('user')->middleware('throttle:20,1')->name('web.friends.block');
    Route::delete('/people/{user}/block', [FriendController::class, 'unblock'])->whereNumber('user')->middleware('throttle:30,1')->name('web.friends.unblock');
    Route::get('/friends', [FriendController::class, 'friends'])->name('web.friends.index');
    Route::get('/friends/requests', [FriendController::class, 'requests'])->name('web.friends.requests');
    Route::post('/friends/{user}', [FriendController::class, 'send'])->whereNumber('user')->middleware('throttle:20,1')->name('web.friends.send');
    Route::delete('/friends/{user}', [FriendController::class, 'unfriend'])->whereNumber('user')->middleware('throttle:30,1')->name('web.friends.unfriend');
    Route::patch('/friend-requests/{friendship}/accept', [FriendController::class, 'accept'])->whereNumber('friendship')->middleware('throttle:30,1')->name('web.friends.accept');
    Route::patch('/friend-requests/{friendship}/reject', [FriendController::class, 'reject'])->whereNumber('friendship')->middleware('throttle:30,1')->name('web.friends.reject');
    Route::delete('/friend-requests/{friendship}', [FriendController::class, 'cancel'])->whereNumber('friendship')->middleware('throttle:30,1')->name('web.friends.cancel');
    Route::get('/social-settings', [FriendController::class, 'settings'])->name('web.friends.settings');
    Route::put('/social-settings', [FriendController::class, 'updateSettings'])->middleware('throttle:20,1')->name('web.friends.settings.update');

    // Notifications include account-wide social events and organization-scoped learning events.
        Route::get('/notifications', [NotificationController::class, 'index'])->name('web.notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('web.notifications.read');
        Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('web.notifications.read-all');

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

    Route::middleware('active.web.organization')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('web.dashboard');
        Route::get('/billing', [BillingController::class, 'index'])->name('web.billing.index');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('web.billing.checkout');
        Route::post('/billing/orders/{order}/payment', [BillingController::class, 'initializePayment'])->whereNumber('order')->name('web.billing.payment.initialize');
        Route::get('/billing/payments/{payment}/manual', [BillingController::class, 'manualPayment'])->whereNumber('payment')->name('web.billing.manual');
        Route::post('/billing/payments/{payment}/proof', [BillingController::class, 'submitProof'])->whereNumber('payment')->name('web.billing.proof.submit');
        Route::get('/billing/payments/{payment}/proof', [BillingController::class, 'proof'])->whereNumber('payment')->name('web.billing.proof');
        Route::get('/billing/payments/manual-review', [BillingController::class, 'organizationQueue'])->name('web.billing.organization.queue');
        Route::post('/billing/payments/{payment}/review', [BillingController::class, 'review'])->whereNumber('payment')->name('web.billing.review');
        Route::post('/billing/payments/{payment}/confirm-refund', [BillingController::class, 'confirmManualRefund'])->whereNumber('payment')->name('web.billing.confirm-refund');
        Route::post('/billing/subscription/cancel', [BillingController::class, 'cancelSubscription'])->name('web.billing.subscription.cancel');
        Route::put('/billing/bank-accounts', [BillingController::class, 'updateBankAccounts'])->name('web.billing.bank-accounts.update');

        Route::middleware('subscription.web.access')->group(function (): void {

            Route::get('/members', [AccessController::class, 'members'])
                ->middleware('organization.web.permission:member.view')
                ->name('web.access.members');
            Route::post('/members', [AccessController::class, 'addMember'])
                ->middleware('organization.web.permission:member.manage')
                ->name('web.access.members.add');
            Route::put('/members/{user}/role', [AccessController::class, 'assignRole'])
                ->whereNumber('user')->middleware('organization.web.permission:member.manage')
                ->name('web.access.members.role');
            Route::delete('/members/{user}', [AccessController::class, 'removeMember'])
                ->whereNumber('user')->middleware('organization.web.permission:member.manage')
                ->name('web.access.members.remove');

            Route::get('/roles', [AccessController::class, 'roles'])
                ->middleware('organization.web.permission:role.view')
                ->name('web.access.roles');
            Route::post('/roles', [AccessController::class, 'storeRole'])
                ->middleware('organization.web.permission:role.manage')
                ->name('web.access.roles.store');
            Route::patch('/roles/{role}', [AccessController::class, 'updateRole'])
                ->whereNumber('role')->middleware('organization.web.permission:role.manage')
                ->name('web.access.roles.update');
            Route::delete('/roles/{role}', [AccessController::class, 'destroyRole'])
                ->whereNumber('role')->middleware('organization.web.permission:role.manage')
                ->name('web.access.roles.destroy');

            Route::get('/academic-years', [AcademicController::class, 'index'])
                ->middleware('organization.web.permission:academic_year.view')
                ->name('web.academic-years.index');
            Route::get('/academic-years/{year}', [AcademicController::class, 'show'])
                ->whereNumber('year')->middleware('organization.web.permission:academic_year.view')
                ->name('web.academic-years.show');
            Route::post('/academic-years', [AcademicController::class, 'storeYear'])
                ->middleware('organization.web.permission:academic_year.manage')
                ->name('web.academic-years.store');
            Route::patch('/academic-years/{year}', [AcademicController::class, 'updateYear'])
                ->whereNumber('year')->middleware('organization.web.permission:academic_year.manage')
                ->name('web.academic-years.update');
            Route::delete('/academic-years/{year}', [AcademicController::class, 'destroyYear'])
                ->whereNumber('year')->middleware('organization.web.permission:academic_year.manage')
                ->name('web.academic-years.destroy');
            Route::post('/academic-years/{year}/terms', [AcademicController::class, 'storeTerm'])
                ->whereNumber('year')->middleware('organization.web.permission:academic_year.manage')
                ->name('web.academic-years.terms.store');
            Route::patch('/academic-terms/{term}', [AcademicController::class, 'updateTerm'])
                ->whereNumber('term')->middleware('organization.web.permission:academic_year.manage')
                ->name('web.academic-terms.update');
            Route::delete('/academic-terms/{term}', [AcademicController::class, 'destroyTerm'])
                ->whereNumber('term')->middleware('organization.web.permission:academic_year.manage')
                ->name('web.academic-terms.destroy');


            foreach ([
                'teacher-assignments' => 'teacher_assignment',
                'student-enrollments' => 'student_enrollment',
                'student-guardians' => 'student_guardian',
            ] as $resource => $permission) {
                Route::controller(SchoolRosterController::class)->group(function () use ($resource, $permission): void {
                    Route::get('/school-roster/' . $resource, 'index')
                        ->defaults('resource', $resource)
                        ->middleware('organization.web.permission:' . $permission . '.view')
                        ->name('web.school-roster.' . $resource . '.index');
                    Route::post('/school-roster/' . $resource, 'store')
                        ->defaults('resource', $resource)
                        ->middleware('organization.web.permission:' . $permission . '.manage')
                        ->name('web.school-roster.' . $resource . '.store');
                    Route::patch('/school-roster/' . $resource . '/{id}', 'update')
                        ->defaults('resource', $resource)->whereNumber('id')
                        ->middleware('organization.web.permission:' . $permission . '.manage')
                        ->name('web.school-roster.' . $resource . '.update');
                    Route::delete('/school-roster/' . $resource . '/{id}', 'destroy')
                        ->defaults('resource', $resource)->whereNumber('id')
                        ->middleware('organization.web.permission:' . $permission . '.manage')
                        ->name('web.school-roster.' . $resource . '.destroy');
                });
            }

            Route::get('/school-structure/{resource}', [SchoolStructureController::class, 'index'])
                ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
                ->middleware('organization.web.permission:school_structure.view')
                ->name('web.school-structure.index');
            Route::post('/school-structure/{resource}', [SchoolStructureController::class, 'store'])
                ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
                ->middleware('organization.web.permission:school_structure.manage')
                ->name('web.school-structure.store');
            Route::patch('/school-structure/{resource}/{id}', [SchoolStructureController::class, 'update'])
                ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])->whereNumber('id')
                ->middleware('organization.web.permission:school_structure.manage')
                ->name('web.school-structure.update');
            Route::delete('/school-structure/{resource}/{id}', [SchoolStructureController::class, 'destroy'])
                ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])->whereNumber('id')
                ->middleware('organization.web.permission:school_structure.manage')
                ->name('web.school-structure.destroy');
        });

        // Billing remains available when an organization's subscription expires.
        Route::middleware('subscription.web.access')->group(function (): void {

            Route::post('/courses/{course}/lessons', [LessonController::class, 'store'])
                ->whereNumber('course')->middleware('organization.web.permission:lesson.manage')
                ->name('web.lessons.store');
            Route::patch('/courses/{course}/lessons/{lesson}', [LessonController::class, 'update'])
                ->whereNumber('course')->whereNumber('lesson')->middleware('organization.web.permission:lesson.manage')
                ->name('web.lessons.update');
            Route::delete('/courses/{course}/lessons/{lesson}', [LessonController::class, 'destroy'])
                ->whereNumber('course')->whereNumber('lesson')->middleware('organization.web.permission:lesson.manage')
                ->name('web.lessons.destroy');


            // Like and unlike learning content.
            Route::post('/reactions/{type}/{id}', [ContentReactionController::class, 'store'])->whereNumber('id')->where('type', 'lessons|discussions|replies')->middleware('throttle:60,1')->name('web.student-learning.reactions.store');
            Route::delete('/reactions/{type}/{id}', [ContentReactionController::class, 'destroy'])->whereNumber('id')->where('type', 'lessons|discussions|replies')->middleware('throttle:60,1')->name('web.student-learning.reactions.destroy');

            // Teacher and organization responses to course reviews.
            Route::put('/courses/{course}/reviews/{review}/response', [CourseReviewController::class, 'respond'])->whereNumber('course')->whereNumber('review')->middleware('throttle:10,1')->name('web.courses.reviews.respond');

            // Student course reviews and teacher responses.
            Route::post('/my-courses/{course}/reviews', [CourseReviewController::class, 'store'])->whereNumber('course')->middleware('throttle:10,1')->name('web.student-learning.reviews.store');
            Route::patch('/my-courses/{course}/reviews/{review}', [CourseReviewController::class, 'update'])->whereNumber('course')->whereNumber('review')->middleware('throttle:10,1')->name('web.student-learning.reviews.update');
            Route::delete('/my-courses/{course}/reviews/{review}', [CourseReviewController::class, 'destroy'])->whereNumber('course')->whereNumber('review')->middleware('throttle:10,1')->name('web.student-learning.reviews.destroy');
            Route::put('/my-courses/{course}/reviews/{review}/response', [CourseReviewController::class, 'respond'])->whereNumber('course')->whereNumber('review')->middleware('throttle:10,1')->name('web.student-learning.reviews.respond');

            // Student learning catalog, enrollments, bookmarks, discussions, and lesson progress.
            Route::get('/my-courses/{course}/discussions', [CourseDiscussionController::class, 'index'])->whereNumber('course')->name('web.student-learning.discussions');
            Route::post('/my-courses/{course}/discussions', [CourseDiscussionController::class, 'store'])->whereNumber('course')->name('web.student-learning.discussions.store');
            Route::post('/my-courses/{course}/discussions/{discussion}/replies', [CourseDiscussionController::class, 'reply'])->whereNumber('course')->whereNumber('discussion')->name('web.student-learning.discussions.reply');
            Route::patch('/my-courses/{course}/discussions/{discussion}/moderation', [CourseDiscussionController::class, 'moderate'])->whereNumber('course')->whereNumber('discussion')->middleware('throttle:30,1')->name('web.student-learning.discussions.moderate');
            Route::delete('/my-courses/{course}/discussions/{discussion}/replies/{reply}', [CourseDiscussionController::class, 'destroyReply'])->whereNumber('course')->whereNumber('discussion')->whereNumber('reply')->middleware('throttle:30,1')->name('web.student-learning.discussions.replies.destroy');
            Route::patch('/my-courses/{course}/discussions/{discussion}', [CourseDiscussionController::class, 'update'])->whereNumber('course')->whereNumber('discussion')->middleware('throttle:20,1')->name('web.student-learning.discussions.update');
            Route::patch('/my-courses/{course}/discussions/{discussion}/replies/{reply}', [CourseDiscussionController::class, 'updateReply'])->whereNumber('course')->whereNumber('discussion')->whereNumber('reply')->middleware('throttle:20,1')->name('web.student-learning.discussions.replies.update');
            Route::post('/my-courses/{course}/discussions/{discussion}/reports', [CourseDiscussionReportController::class, 'store'])->whereNumber('course')->whereNumber('discussion')->middleware('throttle:5,1')->name('web.student-learning.discussions.reports.store');
            Route::get('/my-courses/{course}/discussion-reports', [CourseDiscussionReportController::class, 'index'])->whereNumber('course')->name('web.student-learning.discussions.reports.index');
            Route::patch('/my-courses/{course}/discussion-reports/{report}', [CourseDiscussionReportController::class, 'review'])->whereNumber('course')->whereNumber('report')->middleware('throttle:30,1')->name('web.student-learning.discussions.reports.review');
            Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('web.student-learning.bookmarks');
            Route::post('/bookmarks/courses/{course}', [BookmarkController::class, 'storeCourse'])->whereNumber('course')->name('web.student-learning.bookmarks.course.store');
            Route::delete('/bookmarks/courses/{course}', [BookmarkController::class, 'destroyCourse'])->whereNumber('course')->name('web.student-learning.bookmarks.course.destroy');
            Route::post('/bookmarks/courses/{course}/lessons/{lesson}', [BookmarkController::class, 'storeLesson'])->whereNumber('course')->whereNumber('lesson')->name('web.student-learning.bookmarks.lesson.store');
            Route::delete('/bookmarks/courses/{course}/lessons/{lesson}', [BookmarkController::class, 'destroyLesson'])->whereNumber('course')->whereNumber('lesson')->name('web.student-learning.bookmarks.lesson.destroy');
            Route::get('/course-catalog', [StudentLearningController::class, 'catalog'])->name('web.student-learning.catalog');
            Route::post('/course-catalog/{course}/enroll', [StudentLearningController::class, 'enroll'])->whereNumber('course')->name('web.student-learning.enroll');
            Route::get('/my-courses', [StudentLearningController::class, 'courses'])->name('web.student-learning.courses');
            Route::get('/my-courses/{course}', [StudentLearningController::class, 'show'])->whereNumber('course')->name('web.student-learning.show');
            Route::put('/my-courses/{course}/lessons/{lesson}/progress', [StudentLearningController::class, 'progress'])->whereNumber('course')->whereNumber('lesson')->name('web.student-learning.progress');

            // Parent access is limited to actively linked children.
            Route::get('/my-children', [ParentLearningController::class, 'children'])->name('web.parent-learning.children');
            Route::get('/my-children/{student}/attendance', [ParentLearningController::class, 'attendance'])->whereNumber('student')->name('web.parent-learning.attendance');
            Route::get('/my-children/{student}/learning', [ParentLearningController::class, 'learning'])->whereNumber('student')->name('web.parent-learning.learning');


            // Lesson attachments and owned video playback.
            Route::post('/courses/{course}/lessons/{lesson}/attachments', [CourseAssetController::class, 'storeLessonAttachment'])
                ->whereNumber('course')->whereNumber('lesson')->middleware('organization.web.permission:lesson.manage')
                ->name('web.course-assets.lessons.attachments.store');
            Route::post('/assignments/{assignment}/submissions/{submission}/attachments', [CourseAssetController::class, 'storeSubmissionAttachment'])
                ->whereNumber('assignment')->whereNumber('submission')->name('web.course-assets.submissions.attachments.store');
            Route::get('/attachments/{attachment}', [CourseAssetController::class, 'download'])
                ->whereNumber('attachment')->name('web.course-assets.attachments.download');
            Route::delete('/attachments/{attachment}', [CourseAssetController::class, 'destroyAttachment'])
                ->whereNumber('attachment')->name('web.course-assets.attachments.destroy');
            Route::post('/courses/{course}/lessons/{lesson}/video', [CourseAssetController::class, 'uploadVideo'])
                ->whereNumber('course')->whereNumber('lesson')->middleware(['organization.web.permission:lesson.manage', 'subscription.web.feature:video_streaming'])
                ->name('web.course-assets.video.upload');
            Route::delete('/courses/{course}/lessons/{lesson}/video', [CourseAssetController::class, 'destroyVideo'])
                ->whereNumber('course')->whereNumber('lesson')->middleware(['organization.web.permission:lesson.manage', 'subscription.web.feature:video_streaming'])
                ->name('web.course-assets.video.destroy');
            Route::get('/courses/{course}/lessons/{lesson}/video', [CourseAssetController::class, 'playback'])
                ->whereNumber('course')->whereNumber('lesson')->middleware('subscription.web.feature:video_streaming')->name('web.course-assets.video.playback');

            // Student certificates.
            Route::get('/my-certificates', [CertificateController::class, 'mine'])->middleware('subscription.web.feature:certificates')->name('web.certificates.index');
            Route::post('/my-courses/{course}/certificate', [CertificateController::class, 'issue'])
                ->whereNumber('course')->middleware('subscription.web.feature:certificates')->name('web.certificates.issue');
            Route::get('/my-certificates/{certificate}/download', [CertificateController::class, 'download'])
                ->whereNumber('certificate')->middleware('subscription.web.feature:certificates')->name('web.certificates.download');

            // Assessments: authoring, learner attempts, and manual grading.
            Route::get('/available-assessments', [AssessmentController::class, 'available'])->middleware('subscription.web.feature:assessments')->name('web.assessments.available');
            Route::post('/assessments/{assessment}/start', [AssessmentController::class, 'start'])->whereNumber('assessment')->middleware('subscription.web.feature:assessments')->name('web.assessments.start');
            Route::post('/assessments/{assessment}/attempts/{attempt}/submit', [AssessmentController::class, 'submit'])->whereNumber('assessment')->whereNumber('attempt')->middleware('subscription.web.feature:assessments')->name('web.assessments.submit');
            Route::get('/assessments/{assessment}/attempts/{attempt}/result', [AssessmentController::class, 'result'])->whereNumber('assessment')->whereNumber('attempt')->middleware('subscription.web.feature:assessments')->name('web.assessments.result');

            Route::get('/courses/{course}/assessments', [AssessmentController::class, 'index'])->whereNumber('course')->middleware(['organization.web.permission:assessment.view', 'subscription.web.feature:assessments'])->name('web.assessments.index');
            Route::post('/courses/{course}/assessments', [AssessmentController::class, 'store'])->whereNumber('course')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.store');
            Route::patch('/courses/{course}/assessments/{assessment}', [AssessmentController::class, 'update'])->whereNumber('course')->whereNumber('assessment')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.update');
            Route::delete('/courses/{course}/assessments/{assessment}', [AssessmentController::class, 'destroy'])->whereNumber('course')->whereNumber('assessment')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.destroy');
            Route::get('/courses/{course}/assessments/{assessment}/questions', [AssessmentController::class, 'questions'])->whereNumber('course')->whereNumber('assessment')->middleware(['organization.web.permission:assessment.view', 'subscription.web.feature:assessments'])->name('web.assessments.questions');
            Route::post('/courses/{course}/assessments/{assessment}/questions', [AssessmentController::class, 'storeQuestion'])->whereNumber('course')->whereNumber('assessment')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.questions.store');
            Route::patch('/courses/{course}/assessments/{assessment}/questions/{question}', [AssessmentController::class, 'updateQuestion'])->whereNumber('course')->whereNumber('assessment')->whereNumber('question')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.questions.update');
            Route::delete('/courses/{course}/assessments/{assessment}/questions/{question}', [AssessmentController::class, 'destroyQuestion'])->whereNumber('course')->whereNumber('assessment')->whereNumber('question')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.questions.destroy');
            Route::get('/courses/{course}/assessments/{assessment}/attempts', [AssessmentController::class, 'attempts'])->whereNumber('course')->whereNumber('assessment')->middleware(['organization.web.permission:assessment.view', 'subscription.web.feature:assessments'])->name('web.assessments.attempts');
            Route::patch('/courses/{course}/assessments/{assessment}/attempts/{attempt}/grade', [AssessmentController::class, 'grade'])->whereNumber('course')->whereNumber('assessment')->whereNumber('attempt')->middleware(['organization.web.permission:assessment.manage', 'subscription.web.feature:assessments'])->name('web.assessments.grade');

            // Assignments: authoring, learner submissions, and grading.
            Route::get('/available-assignments', [AssignmentController::class, 'available'])->name('web.assignments.available');
            Route::post('/assignments/{assignment}/submit', [AssignmentController::class, 'submit'])->whereNumber('assignment')->name('web.assignments.submit');
            Route::get('/courses/{course}/assignments', [AssignmentController::class, 'index'])->whereNumber('course')->middleware('organization.web.permission:assignment.view')->name('web.assignments.index');
            Route::post('/courses/{course}/assignments', [AssignmentController::class, 'store'])->whereNumber('course')->middleware('organization.web.permission:assignment.manage')->name('web.assignments.store');
            Route::patch('/courses/{course}/assignments/{assignment}', [AssignmentController::class, 'update'])->whereNumber('course')->whereNumber('assignment')->middleware('organization.web.permission:assignment.manage')->name('web.assignments.update');
            Route::delete('/courses/{course}/assignments/{assignment}', [AssignmentController::class, 'destroy'])->whereNumber('course')->whereNumber('assignment')->middleware('organization.web.permission:assignment.manage')->name('web.assignments.destroy');
            Route::get('/courses/{course}/assignments/{assignment}/submissions', [AssignmentController::class, 'submissions'])->whereNumber('course')->whereNumber('assignment')->middleware('organization.web.permission:assignment.view')->name('web.assignments.submissions');
            Route::patch('/courses/{course}/assignments/{assignment}/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->whereNumber('course')->whereNumber('assignment')->whereNumber('submission')->middleware('organization.web.permission:assignment.manage')->name('web.assignments.grade');

            // Attendance and learner attendance history.
            Route::get('/attendance', [AttendanceController::class, 'index'])->middleware(['organization.web.permission:attendance.view', 'subscription.web.feature:attendance'])->name('web.attendance.index');
            Route::post('/attendance', [AttendanceController::class, 'store'])->middleware(['organization.web.permission:attendance.manage', 'subscription.web.feature:attendance'])->name('web.attendance.store');
            Route::patch('/attendance/{id}', [AttendanceController::class, 'update'])->whereNumber('id')->middleware(['organization.web.permission:attendance.manage', 'subscription.web.feature:attendance'])->name('web.attendance.update');
            Route::delete('/attendance/{id}', [AttendanceController::class, 'destroy'])->whereNumber('id')->middleware(['organization.web.permission:attendance.manage', 'subscription.web.feature:attendance'])->name('web.attendance.destroy');
            Route::get('/attendance/{id}', [AttendanceController::class, 'show'])->whereNumber('id')->middleware(['organization.web.permission:attendance.view', 'subscription.web.feature:attendance'])->name('web.attendance.show');
            Route::put('/attendance/{id}/records', [AttendanceController::class, 'mark'])->whereNumber('id')->middleware(['organization.web.permission:attendance.manage', 'subscription.web.feature:attendance'])->name('web.attendance.mark');
            Route::get('/my-attendance', [AttendanceController::class, 'mine'])->middleware('subscription.web.feature:attendance')->name('web.attendance.mine');

            // Announcements and personal announcement inbox.
            Route::get('/announcements', [AnnouncementController::class, 'index'])->middleware(['organization.web.permission:announcement.view', 'subscription.web.feature:announcements'])->name('web.announcements.index');
            Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware(['organization.web.permission:announcement.manage', 'subscription.web.feature:announcements'])->name('web.announcements.store');
            Route::patch('/announcements/{id}', [AnnouncementController::class, 'update'])->whereNumber('id')->middleware(['organization.web.permission:announcement.manage', 'subscription.web.feature:announcements'])->name('web.announcements.update');
            Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy'])->whereNumber('id')->middleware(['organization.web.permission:announcement.manage', 'subscription.web.feature:announcements'])->name('web.announcements.destroy');
            Route::get('/my-announcements', [AnnouncementController::class, 'mine'])->middleware('subscription.web.feature:announcements')->name('web.announcements.mine');
            Route::post('/announcements/{id}/read', [AnnouncementController::class, 'read'])->whereNumber('id')->middleware('subscription.web.feature:announcements')->name('web.announcements.read');

            // Organization reporting and audit trail.
            Route::get('/reports', [ReportController::class, 'overview'])->middleware(['organization.web.permission:report.view', 'subscription.web.feature:reports'])->name('web.reports.overview');
            Route::get('/reports/courses', [ReportController::class, 'courses'])->middleware(['organization.web.permission:report.view', 'subscription.web.feature:reports'])->name('web.reports.courses');
            Route::get('/reports/attendance', [ReportController::class, 'attendance'])->middleware(['organization.web.permission:report.view', 'subscription.web.feature:reports'])->name('web.reports.attendance');
            Route::get('/reports/students/{studentId}', [ReportController::class, 'student'])->whereNumber('studentId')->middleware(['organization.web.permission:report.view', 'subscription.web.feature:reports'])->name('web.reports.student');
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('organization.web.permission:activity.view')->name('web.activity-logs.index');

            Route::get('/courses', [CourseController::class, 'index'])
                ->middleware('organization.web.permission:course.view')
                ->name('web.courses.index');

            Route::get('/courses/create', [CourseController::class, 'create'])
                ->middleware('organization.web.permission:course.manage')
                ->name('web.courses.create');

            Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])
                ->whereNumber('course')->middleware('organization.web.permission:course.manage')
                ->name('web.courses.edit');

            Route::patch('/courses/{course}', [CourseController::class, 'update'])
                ->whereNumber('course')->middleware('organization.web.permission:course.manage')
                ->name('web.courses.update');

            Route::post('/courses', [CourseController::class, 'store'])
                ->middleware('organization.web.permission:course.manage')
                ->name('web.courses.store');

            Route::get('/courses/{course}', [CourseController::class, 'show'])
                ->middleware('organization.web.permission:course.view')
                ->whereNumber('course')
                ->name('web.courses.show');

            Route::delete('/courses/{course}', [CourseController::class, 'destroy'])
                ->middleware('organization.web.permission:course.manage')
                ->whereNumber('course')
                ->name('web.courses.destroy');
        });
    });
});
