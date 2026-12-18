<?php

use App\Http\Controllers\Api\AcademicTermController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseLearningController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SchoolRosterController;
use App\Http\Controllers\Api\SchoolStructureController;
use App\Http\Controllers\Api\VideoController;
use Illuminate\Support\Facades\Route;

// Public endpoints
Route::get('/videos/{videoAsset}/stream', [VideoController::class, 'streamSigned'])
    ->middleware('signed')
    ->name('videos.stream');

Route::get('/certificates/verify/{verificationCode}', [CertificateController::class, 'verify'])
    ->name('certificates.verify');

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'LMS API is running.',
    'data' => ['application' => config('app.name'), 'version' => '1.0.0'],
]));

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated endpoints
Route::middleware('auth:sanctum')->group(function (): void {

          Route::get('/me', [AuthController::class, 'me']);
          Route::post('/logout', [AuthController::class, 'logout']);
          Route::apiResource('organizations', OrganizationController::class)->only(['index', 'store', 'show']);

          // Organization-scoped endpoints
          Route::middleware(['active.organization', 'subscription.access'])
              ->prefix('organization')
              ->group(function (): void {
        Route::get('/members',[OrganizationController::class,'members'])->middleware('organization.permission:member.view');
        Route::get('/subscription-plans',[BillingController::class,'plans']);
        Route::get('/subscription',[BillingController::class,'subscription']);
        Route::get('/orders',[BillingController::class,'orders']);
        Route::get('/invoices',[BillingController::class,'invoices']);
        Route::post('/checkout',[BillingController::class,'checkout']);
        Route::post('/subscription/cancel',[BillingController::class,'cancelSubscription']);
        Route::get('/academic-years',[AcademicYearController::class,'index'])->middleware('organization.permission:academic_year.view');
        Route::post('/academic-years',[AcademicYearController::class,'store'])->middleware('organization.permission:academic_year.manage');
        Route::get('/academic-years/{academicYear}',[AcademicYearController::class,'show'])->middleware('organization.permission:academic_year.view');
        Route::patch('/academic-years/{academicYear}',[AcademicYearController::class,'update'])->middleware('organization.permission:academic_year.manage');
        Route::delete('/academic-years/{academicYear}',[AcademicYearController::class,'destroy'])->middleware('organization.permission:academic_year.manage');
        Route::get('/academic-years/{academicYear}/terms',[AcademicYearController::class,'terms'])->middleware('organization.permission:academic_year.view');
        Route::post('/academic-years/{academicYear}/terms',[AcademicYearController::class,'storeTerm'])->middleware('organization.permission:academic_year.manage');
        Route::patch('/academic-terms/{academicTerm}',[AcademicTermController::class,'update'])->middleware('organization.permission:academic_year.manage');
        Route::delete('/academic-terms/{academicTerm}',[AcademicTermController::class,'destroy'])->middleware('organization.permission:academic_year.manage');
        Route::get('/{resource}',[SchoolStructureController::class,'index'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->middleware('organization.permission:school_structure.view');
        Route::post('/{resource}',[SchoolStructureController::class,'store'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->middleware('organization.permission:school_structure.manage');
        Route::patch('/{resource}/{id}',[SchoolStructureController::class,'update'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->whereNumber('id')->middleware('organization.permission:school_structure.manage');
        Route::delete('/{resource}/{id}',[SchoolStructureController::class,'destroy'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->whereNumber('id')->middleware('organization.permission:school_structure.manage');
        foreach(['teacher-assignments'=>'teacher_assignment','student-enrollments'=>'student_enrollment','student-guardians'=>'student_guardian'] as $resource=>$permission) {
         Route::get('/'.$resource,[SchoolRosterController::class,'index'])->defaults('resource',$resource)->middleware('organization.permission:'.$permission.'.view');
         Route::post('/'.$resource,[SchoolRosterController::class,'store'])->defaults('resource',$resource)->middleware('organization.permission:'.$permission.'.manage');
         Route::patch('/'.$resource.'/{id}',[SchoolRosterController::class,'update'])->defaults('resource',$resource)->whereNumber('id')->middleware('organization.permission:'.$permission.'.manage');
         Route::delete('/'.$resource.'/{id}',[SchoolRosterController::class,'destroy'])->defaults('resource',$resource)->whereNumber('id')->middleware('organization.permission:'.$permission.'.manage');
        }
        Route::get('/roles',[RoleController::class,'index'])->middleware('organization.permission:role.view');
        Route::post('/roles',[RoleController::class,'store'])->middleware('organization.permission:role.manage');
        Route::patch('/roles/{role}',[RoleController::class,'update'])->middleware('organization.permission:role.manage');
        Route::put('/members/{user}/role',[RoleController::class,'assign'])->middleware('organization.permission:member.manage');
        Route::get('/courses',[CourseController::class,'index'])->middleware('organization.permission:course.view');
        Route::post('/courses',[CourseController::class,'store'])->middleware('organization.permission:course.manage');
        Route::get('/courses/{id}',[CourseController::class,'show'])->whereNumber('id')->middleware('organization.permission:course.view');
        Route::patch('/courses/{id}',[CourseController::class,'update'])->whereNumber('id')->middleware('organization.permission:course.manage');
        Route::delete('/courses/{id}',[CourseController::class,'destroy'])->whereNumber('id')->middleware('organization.permission:course.manage');
        Route::get('/courses/{courseId}/lessons',[CourseController::class,'lessons'])->whereNumber('courseId')->middleware('organization.permission:course.view');
        Route::post('/courses/{courseId}/lessons',[CourseController::class,'storeLesson'])->whereNumber('courseId')->middleware('organization.permission:lesson.manage');
        Route::patch('/courses/{courseId}/lessons/{lessonId}',[CourseController::class,'updateLesson'])->whereNumber('courseId')->whereNumber('lessonId')->middleware('organization.permission:lesson.manage');
        Route::delete('/courses/{courseId}/lessons/{lessonId}',[CourseController::class,'destroyLesson'])->whereNumber('courseId')->whereNumber('lessonId')->middleware('organization.permission:lesson.manage');
        Route::get('/courses/{courseId}/assessments',[AssessmentController::class,'index'])->whereNumber('courseId')->middleware('organization.permission:course.view');
        Route::post('/courses/{courseId}/assessments',[AssessmentController::class,'store'])->whereNumber('courseId')->middleware('organization.permission:assessment.manage');
        Route::patch('/courses/{courseId}/assessments/{assessmentId}',[AssessmentController::class,'update'])->whereNumber('courseId')->whereNumber('assessmentId')->middleware('organization.permission:assessment.manage');
        Route::delete('/courses/{courseId}/assessments/{assessmentId}',[AssessmentController::class,'destroy'])->whereNumber('courseId')->whereNumber('assessmentId')->middleware('organization.permission:assessment.manage');
        Route::get('/courses/{courseId}/assessments/{assessmentId}/questions',[AssessmentController::class,'questions'])->whereNumber('courseId')->whereNumber('assessmentId')->middleware('organization.permission:assessment.manage');
        Route::post('/courses/{courseId}/assessments/{assessmentId}/questions',[AssessmentController::class,'storeQuestion'])->whereNumber('courseId')->whereNumber('assessmentId')->middleware('organization.permission:assessment.manage');
        Route::patch('/courses/{courseId}/assessments/{assessmentId}/questions/{questionId}',[AssessmentController::class,'updateQuestion'])->whereNumber('courseId')->whereNumber('assessmentId')->whereNumber('questionId')->middleware('organization.permission:assessment.manage');
        Route::delete('/courses/{courseId}/assessments/{assessmentId}/questions/{questionId}',[AssessmentController::class,'destroyQuestion'])->whereNumber('courseId')->whereNumber('assessmentId')->whereNumber('questionId')->middleware('organization.permission:assessment.manage');
        Route::get('/available-assessments',[AssessmentController::class,'available']);
        Route::post('/assessments/{assessmentId}/attempts',[AssessmentController::class,'start'])->whereNumber('assessmentId');
        Route::post('/assessments/{assessmentId}/attempts/{attemptId}/submit',[AssessmentController::class,'submit'])->whereNumber('assessmentId')->whereNumber('attemptId');
        Route::get('/assessments/{assessmentId}/attempts/{attemptId}/result',[AssessmentController::class,'result'])->whereNumber('assessmentId')->whereNumber('attemptId');
        Route::get('/courses/{courseId}/assignments',[AssignmentController::class,'index'])->whereNumber('courseId')->middleware('organization.permission:course.view');
        Route::post('/courses/{courseId}/assignments',[AssignmentController::class,'store'])->whereNumber('courseId')->middleware('organization.permission:assessment.manage');
        Route::patch('/courses/{courseId}/assignments/{assignmentId}',[AssignmentController::class,'update'])->whereNumber('courseId')->whereNumber('assignmentId')->middleware('organization.permission:assessment.manage');
        Route::delete('/courses/{courseId}/assignments/{assignmentId}',[AssignmentController::class,'destroy'])->whereNumber('courseId')->whereNumber('assignmentId')->middleware('organization.permission:assessment.manage');
        Route::get('/available-assignments',[AssignmentController::class,'available']);
        Route::post('/assignments/{assignmentId}/submit',[AssignmentController::class,'submit'])->whereNumber('assignmentId');
        Route::get('/courses/{courseId}/assignments/{assignmentId}/submissions',[AssignmentController::class,'submissions'])->whereNumber('courseId')->whereNumber('assignmentId')->middleware('organization.permission:assessment.manage');
        Route::patch('/courses/{courseId}/assignments/{assignmentId}/submissions/{submissionId}/grade',[AssignmentController::class,'grade'])->whereNumber('courseId')->whereNumber('assignmentId')->whereNumber('submissionId')->middleware('organization.permission:assessment.manage');
        Route::get('/attendance',[AttendanceController::class,'index'])->middleware('organization.permission:attendance.view');
        Route::post('/attendance',[AttendanceController::class,'store'])->middleware('organization.permission:attendance.manage');
        Route::get('/attendance/{id}',[AttendanceController::class,'show'])->whereNumber('id')->middleware('organization.permission:attendance.view');
        Route::put('/attendance/{id}/records',[AttendanceController::class,'mark'])->whereNumber('id')->middleware('organization.permission:attendance.manage');
        Route::get('/my-attendance',[AttendanceController::class,'mine']);
        Route::get('/reports/overview',[ReportController::class,'overview'])->middleware('organization.permission:report.view');
        Route::get('/reports/courses',[ReportController::class,'courses'])->middleware('organization.permission:report.view');
        Route::get('/reports/attendance',[ReportController::class,'attendance'])->middleware('organization.permission:report.view');
        Route::get('/reports/students/{studentId}',[ReportController::class,'student'])->whereNumber('studentId')->middleware('organization.permission:report.view');
        Route::post('/courses/{courseId}/lessons/{lessonId}/video',[VideoController::class,'upload'])->whereNumber('courseId')->whereNumber('lessonId')->middleware('organization.permission:lesson.manage');
        Route::get('/courses/{courseId}/lessons/{lessonId}/video',[VideoController::class,'stream'])->whereNumber('courseId')->whereNumber('lessonId');
        Route::post('/courses/{courseId}/lessons/{lessonId}/attachments',[AttachmentController::class,'storeLesson'])->whereNumber('courseId')->whereNumber('lessonId')->middleware('organization.permission:lesson.manage');
        Route::post('/assignments/{assignmentId}/submissions/{submissionId}/attachments',[AttachmentController::class,'storeSubmission'])->whereNumber('assignmentId')->whereNumber('submissionId');
        Route::get('/attachments/{attachmentId}',[AttachmentController::class,'download'])->whereNumber('attachmentId');
        Route::delete('/attachments/{attachmentId}',[AttachmentController::class,'destroy'])->whereNumber('attachmentId');
        Route::get('/announcements',[AnnouncementController::class,'index'])->middleware('organization.permission:announcement.view');
        Route::post('/announcements',[AnnouncementController::class,'store'])->middleware('organization.permission:announcement.manage');
        Route::patch('/announcements/{id}',[AnnouncementController::class,'update'])->whereNumber('id')->middleware('organization.permission:announcement.manage');
        Route::delete('/announcements/{id}',[AnnouncementController::class,'destroy'])->whereNumber('id')->middleware('organization.permission:announcement.manage');
        Route::get('/my-announcements',[AnnouncementController::class,'mine']);
        Route::post('/announcements/{id}/read',[AnnouncementController::class,'read'])->whereNumber('id');
        Route::get('/course-catalog',[CourseLearningController::class,'catalog']);
        Route::post('/courses/{courseId}/enroll',[CourseLearningController::class,'enroll'])->whereNumber('courseId');
        Route::get('/my-courses',[CourseLearningController::class,'myCourses']);
        Route::post('/my-courses/{courseId}/certificate',[CertificateController::class,'issue'])->whereNumber('courseId');
        Route::get('/my-certificates',[CertificateController::class,'mine']);
        Route::get('/my-courses/{courseId}',[CourseLearningController::class,'myCourse'])->whereNumber('courseId');
        Route::put('/courses/{courseId}/lessons/{lessonId}/progress',[CourseLearningController::class,'progress'])->whereNumber('courseId')->whereNumber('lessonId');
        });
});
