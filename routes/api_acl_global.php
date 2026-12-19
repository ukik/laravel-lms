<?php

use App\Modules\ACL\Http\Controllers\Api\GlobalAccessController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/acl')->middleware('global.permission:platform.role.view')->controller(GlobalAccessController::class)->group(function (): void {
    Route::get('/roles', 'index');
    Route::get('/users', 'users')->middleware('global.permission:platform.role.manage');
    Route::post('/roles', 'store')->middleware('global.permission:platform.role.manage');
    Route::patch('/roles/{role}', 'update')->whereNumber('role')->middleware('global.permission:platform.role.manage');
    Route::delete('/roles/{role}', 'destroy')->whereNumber('role')->middleware('global.permission:platform.role.manage');
    Route::post('/assignments', 'assign')->middleware('global.permission:platform.role.manage');
    Route::delete('/assignments/{user}/{role}', 'revoke')->whereNumber('user')->whereNumber('role')->middleware('global.permission:platform.role.manage');
});
