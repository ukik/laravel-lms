<?php

use App\Modules\Core\Http\Controllers\Web\AuthController;
use App\Modules\Core\Http\Controllers\Web\LocationController;
use App\Modules\Core\Http\Controllers\Web\OrganizationController;
use App\Modules\Core\Http\Controllers\Web\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authenticated Core Web Routes
|--------------------------------------------------------------------------
*/

Route::post('/logout', [AuthController::class, 'destroy'])->name('web.logout');

Route::get('/notifications', [NotificationController::class, 'index'])->name('web.notifications.index');
Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('web.notifications.read');
Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('web.notifications.read-all');

Route::get('/organizations', [OrganizationController::class, 'index'])->name('web.organizations.index');
Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->whereNumber('organization')->name('web.organizations.show');
Route::post('/organizations', [OrganizationController::class, 'store'])->name('web.organizations.store');
Route::patch('/organizations/{organization}', [OrganizationController::class, 'update'])->whereNumber('organization')->name('web.organizations.update');
Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])->whereNumber('organization')->name('web.organizations.destroy');
Route::post('/organizations/{organization}/switch', [OrganizationController::class, 'switch'])->name('web.organizations.switch');

Route::post('/organizations/{organization}/locations/{location}/switch', [LocationController::class, 'switchActive'])->whereNumber('organization')->whereNumber('location')->name('web.locations.switch');\nRoute::post('/organizations/{organization}/locations', [LocationController::class, 'store'])->whereNumber('organization')->name('web.locations.store');
Route::patch('/organizations/{organization}/locations/{location}', [LocationController::class, 'update'])->whereNumber('organization')->whereNumber('location')->name('web.locations.update');
Route::post('/organizations/{organization}/locations/{location}/members', [LocationController::class, 'assignMember'])->whereNumber('organization')->whereNumber('location')->name('web.locations.members.assign');
Route::delete('/organizations/{organization}/locations/{location}/members/{user}', [LocationController::class, 'removeMember'])->whereNumber('organization')->whereNumber('location')->whereNumber('user')->name('web.locations.members.remove');
