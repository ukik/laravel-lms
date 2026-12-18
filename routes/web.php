<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BillingController;
use App\Http\Controllers\Web\CourseController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('web.login');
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
