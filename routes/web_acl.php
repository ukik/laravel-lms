<?php

use App\Modules\ACL\Http\Controllers\Web\AccessController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ACL Web Routes
|--------------------------------------------------------------------------
|
| Required inside the authenticated, active-organization, subscription
| access route group. Existing permission middleware is preserved.
|
*/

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
