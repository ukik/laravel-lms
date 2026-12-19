<?php

use App\Modules\Core\Http\Controllers\Api\OrganizationController;
use App\Modules\ACL\Http\Controllers\Api\RoleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ACL API Routes
|--------------------------------------------------------------------------
|
| Required inside the authenticated API route group with active.organization context. This ACL group is intentionally independent from LMS subscription middleware.
|
*/

// Organization members and roles
            Route::controller(OrganizationController::class)->group(function (): void {
                Route::get('/members', 'members')
                    ->middleware('organization.permission:member.view');

                Route::post('/members', 'addMember')
                    ->middleware('organization.permission:member.manage');

                Route::delete('/members/{user}', 'removeMember')
                    ->whereNumber('user')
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
