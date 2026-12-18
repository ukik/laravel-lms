<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AcademicTermController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseLearningController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SchoolStructureController;
use App\Http\Controllers\Api\SchoolRosterController;
use Illuminate\Support\Facades\Route;
Route::get('/health',fn()=>response()->json(['success'=>true,'message'=>'LMS API is running.','data'=>['application'=>config('app.name'),'version'=>'1.0.0']]));
Route::post('/register',[AuthController::class,'register']);
Route::post('/login',[AuthController::class,'login']);
Route::middleware('auth:sanctum')->group(function(): void {
 Route::get('/me',[AuthController::class,'me']); Route::post('/logout',[AuthController::class,'logout']);
 Route::apiResource('organizations',OrganizationController::class)->only(['index','store','show']);
 Route::middleware(['active.organization'])->group(function(): void {
  Route::get('/organization/members',[OrganizationController::class,'members'])->middleware('organization.permission:member.view');
  Route::get('/organization/academic-years',[AcademicYearController::class,'index'])->middleware('organization.permission:academic_year.view');
  Route::post('/organization/academic-years',[AcademicYearController::class,'store'])->middleware('organization.permission:academic_year.manage');
  Route::get('/organization/academic-years/{academicYear}',[AcademicYearController::class,'show'])->middleware('organization.permission:academic_year.view');
  Route::patch('/organization/academic-years/{academicYear}',[AcademicYearController::class,'update'])->middleware('organization.permission:academic_year.manage');
  Route::delete('/organization/academic-years/{academicYear}',[AcademicYearController::class,'destroy'])->middleware('organization.permission:academic_year.manage');
  Route::get('/organization/academic-years/{academicYear}/terms',[AcademicYearController::class,'terms'])->middleware('organization.permission:academic_year.view');
  Route::post('/organization/academic-years/{academicYear}/terms',[AcademicYearController::class,'storeTerm'])->middleware('organization.permission:academic_year.manage');
  Route::patch('/organization/academic-terms/{academicTerm}',[AcademicTermController::class,'update'])->middleware('organization.permission:academic_year.manage');
  Route::delete('/organization/academic-terms/{academicTerm}',[AcademicTermController::class,'destroy'])->middleware('organization.permission:academic_year.manage');
  Route::get('/organization/{resource}',[SchoolStructureController::class,'index'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->middleware('organization.permission:school_structure.view');
  Route::post('/organization/{resource}',[SchoolStructureController::class,'store'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->middleware('organization.permission:school_structure.manage');
  Route::patch('/organization/{resource}/{id}',[SchoolStructureController::class,'update'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->whereNumber('id')->middleware('organization.permission:school_structure.manage');
  Route::delete('/organization/{resource}/{id}',[SchoolStructureController::class,'destroy'])->whereIn('resource',['departments','grade-levels','classrooms','subjects'])->whereNumber('id')->middleware('organization.permission:school_structure.manage');
  foreach(['teacher-assignments'=>'teacher_assignment','student-enrollments'=>'student_enrollment','student-guardians'=>'student_guardian'] as $resource=>$permission) {
   Route::get('/organization/'.$resource,[SchoolRosterController::class,'index'])->defaults('resource',$resource)->middleware('organization.permission:'.$permission.'.view');
   Route::post('/organization/'.$resource,[SchoolRosterController::class,'store'])->defaults('resource',$resource)->middleware('organization.permission:'.$permission.'.manage');
   Route::patch('/organization/'.$resource.'/{id}',[SchoolRosterController::class,'update'])->defaults('resource',$resource)->whereNumber('id')->middleware('organization.permission:'.$permission.'.manage');
   Route::delete('/organization/'.$resource.'/{id}',[SchoolRosterController::class,'destroy'])->defaults('resource',$resource)->whereNumber('id')->middleware('organization.permission:'.$permission.'.manage');
  }
  Route::get('/organization/roles',[RoleController::class,'index'])->middleware('organization.permission:role.view');
  Route::post('/organization/roles',[RoleController::class,'store'])->middleware('organization.permission:role.manage');
  Route::patch('/organization/roles/{role}',[RoleController::class,'update'])->middleware('organization.permission:role.manage');
  Route::put('/organization/members/{user}/role',[RoleController::class,'assign'])->middleware('organization.permission:member.manage');
  Route::get('/organization/courses',[CourseController::class,'index'])->middleware('organization.permission:course.view');
  Route::post('/organization/courses',[CourseController::class,'store'])->middleware('organization.permission:course.manage');
  Route::get('/organization/courses/{id}',[CourseController::class,'show'])->whereNumber('id')->middleware('organization.permission:course.view');
  Route::patch('/organization/courses/{id}',[CourseController::class,'update'])->whereNumber('id')->middleware('organization.permission:course.manage');
  Route::delete('/organization/courses/{id}',[CourseController::class,'destroy'])->whereNumber('id')->middleware('organization.permission:course.manage');
  Route::get('/organization/courses/{courseId}/lessons',[CourseController::class,'lessons'])->whereNumber('courseId')->middleware('organization.permission:course.view');
  Route::post('/organization/courses/{courseId}/lessons',[CourseController::class,'storeLesson'])->whereNumber('courseId')->middleware('organization.permission:lesson.manage');
  Route::patch('/organization/courses/{courseId}/lessons/{lessonId}',[CourseController::class,'updateLesson'])->whereNumber('courseId')->whereNumber('lessonId')->middleware('organization.permission:lesson.manage');
  Route::delete('/organization/courses/{courseId}/lessons/{lessonId}',[CourseController::class,'destroyLesson'])->whereNumber('courseId')->whereNumber('lessonId')->middleware('organization.permission:lesson.manage');
  Route::get('/organization/course-catalog',[CourseLearningController::class,'catalog']);
  Route::post('/organization/courses/{courseId}/enroll',[CourseLearningController::class,'enroll'])->whereNumber('courseId');
  Route::get('/organization/my-courses',[CourseLearningController::class,'myCourses']);
  Route::get('/organization/my-courses/{courseId}',[CourseLearningController::class,'myCourse'])->whereNumber('courseId');
  Route::put('/organization/courses/{courseId}/lessons/{lessonId}/progress',[CourseLearningController::class,'progress'])->whereNumber('courseId')->whereNumber('lessonId');
 });
});