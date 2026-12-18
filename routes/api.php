<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AcademicTermController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SchoolStructureController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'LMS API is running.',
    'data' => [
        'application' => config('app.name'),
        'version' => '1.0.0',
    ],
]));

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('organizations', OrganizationController::class)
        ->only(['index', 'store', 'show']);

    Route::middleware(['active.organization'])->group(function (): void {
        Route::get('/organization/members', [OrganizationController::class, 'members'])
            ->middleware('organization.permission:member.view');

        Route::get('/organization/academic-years', [AcademicYearController::class, 'index'])
            ->middleware('organization.permission:academic_year.view');
        Route::post('/organization/academic-years', [AcademicYearController::class, 'store'])
            ->middleware('organization.permission:academic_year.manage');
        Route::get('/organization/academic-years/{academicYear}', [AcademicYearController::class, 'show'])
            ->middleware('organization.permission:academic_year.view');
        Route::patch('/organization/academic-years/{academicYear}', [AcademicYearController::class, 'update'])
            ->middleware('organization.permission:academic_year.manage');
        Route::delete('/organization/academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])
            ->middleware('organization.permission:academic_year.manage');
        Route::get('/organization/academic-years/{academicYear}/terms', [AcademicYearController::class, 'terms'])
            ->middleware('organization.permission:academic_year.view');
        Route::post('/organization/academic-years/{academicYear}/terms', [AcademicYearController::class, 'storeTerm'])
            ->middleware('organization.permission:academic_year.manage');
        Route::patch('/organization/academic-terms/{academicTerm}', [AcademicTermController::class, 'update'])
            ->middleware('organization.permission:academic_year.manage');
        Route::delete('/organization/academic-terms/{academicTerm}', [AcademicTermController::class, 'destroy'])
            ->middleware('organization.permission:academic_year.manage');

        Route::get('/organization/{resource}', [SchoolStructureController::class, 'index'])
            ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
            ->middleware('organization.permission:school_structure.view');
        Route::post('/organization/{resource}', [SchoolStructureController::class, 'store'])
            ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
            ->middleware('organization.permission:school_structure.manage');
        Route::patch('/organization/{resource}/{id}', [SchoolStructureController::class, 'update'])
            ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
            ->whereNumber('id')
            ->middleware('organization.permission:school_structure.manage');
        Route::delete('/organization/{resource}/{id}', [SchoolStructureController::class, 'destroy'])
            ->whereIn('resource', ['departments', 'grade-levels', 'classrooms', 'subjects'])
            ->whereNumber('id')
            ->middleware('organization.permission:school_structure.manage');

        Route::get('/organization/roles', [RoleController::class, 'index'])
            ->middleware('organization.permission:role.view');

        Route::post('/organization/roles', [RoleController::class, 'store'])
            ->middleware('organization.permission:role.manage');

        Route::patch('/organization/roles/{role}', [RoleController::class, 'update'])
            ->middleware('organization.permission:role.manage');

        Route::put('/organization/members/{user}/role', [RoleController::class, 'assign'])
            ->middleware('organization.permission:member.manage');
    });
});