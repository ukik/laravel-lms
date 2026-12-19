<?php

use App\Modules\ACL\Http\Controllers\Web\GlobalAccessController;
use Illuminate\Support\Facades\Route;

Route::prefix('platform/access')->middleware('global.permission:platform.role.view')->controller(GlobalAccessController::class)->group(function (): void {
    Route::get('/', 'index')->name('web.acl.global');
    Route::post('/roles', 'storeRole')->middleware('global.permission:platform.role.manage')->name('web.acl.global.roles.store');
    Route::patch('/roles/{role}', 'updateRole')->whereNumber('role')->middleware('global.permission:platform.role.manage')->name('web.acl.global.roles.update');
    Route::delete('/roles/{role}', 'destroyRole')->whereNumber('role')->middleware('global.permission:platform.role.manage')->name('web.acl.global.roles.destroy');
    Route::post('/assignments', 'assign')->middleware('global.permission:platform.role.manage')->name('web.acl.global.assignments.store');
    Route::delete('/assignments/{user}/{role}', 'revoke')->whereNumber('user')->whereNumber('role')->middleware('global.permission:platform.role.manage')->name('web.acl.global.assignments.destroy');
});
