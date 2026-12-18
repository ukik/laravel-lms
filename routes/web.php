<?php

use App\Http\Controllers\Web\AcademicController;\nuse App\Http\Controllers\Web\SchoolStructureController;\nuse App\Http\Controllers\Web\SchoolRosterController;\nuse App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BillingController;
use App\Http\Controllers\Web\CourseController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('web.login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('web.logout');

    Route::get('/', fn () => redirect()->route('web.dashboard'))->name('web.home');

    Route::get('/organizations', [OrganizationController::class, 'index'])->name('web.organizations.index');
    Route::post('/organizations', [OrganizationController::class, 'store'])->name('web.organizations.store');
    Route::post('/organizations/{organization}/switch', [OrganizationController::class, 'switch'])->name('web.organizations.switch');

    Route::middleware('active.web.organization')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('web.dashboard');
        Route::get('/billing', [BillingController::class, 'index'])->name('web.billing.index');

        Route::middleware('subscription.web.access')->group(function (): void {
            Route::get('/academic-years', [AcademicController::class, 'index'])
                ->middleware('organization.web.permission:academic_year.view')
                ->name('web.academic-years.index');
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


            Route::get('/school-roster/{resource}', [SchoolRosterController::class, 'index'])
                ->whereIn('resource', ['teacher-assignments', 'student-enrollments', 'student-guardians'])
                ->middleware('organization.web.permission:teacher_assignment.view')
                ->name('web.school-roster.index');
            Route::post('/school-roster/{resource}', [SchoolRosterController::class, 'store'])
                ->whereIn('resource', ['teacher-assignments', 'student-enrollments', 'student-guardians'])
                ->middleware('organization.web.permission:teacher_assignment.manage')
                ->name('web.school-roster.store');
            Route::patch('/school-roster/{resource}/{id}', [SchoolRosterController::class, 'update'])
                ->whereIn('resource', ['teacher-assignments', 'student-enrollments', 'student-guardians'])->whereNumber('id')
                ->middleware('organization.web.permission:teacher_assignment.manage')
                ->name('web.school-roster.update');
            Route::delete('/school-roster/{resource}/{id}', [SchoolRosterController::class, 'destroy'])
                ->whereIn('resource', ['teacher-assignments', 'student-enrollments', 'student-guardians'])->whereNumber('id')
                ->middleware('organization.web.permission:teacher_assignment.manage')
                ->name('web.school-roster.destroy');
\n            Route::get('/school-structure/{resource}', [SchoolStructureController::class, 'index'])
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
            Route::get('/courses', [CourseController::class, 'index'])
                ->middleware('organization.web.permission:course.view')
                ->name('web.courses.index');

            Route::get('/courses/create', [CourseController::class, 'create'])
                ->middleware('organization.web.permission:course.manage')
                ->name('web.courses.create');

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
