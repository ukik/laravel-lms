<?php

use App\Modules\Core\Http\Controllers\Web\AuthController;
use App\Modules\Core\Http\Controllers\Web\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authenticated Core Web Routes
|--------------------------------------------------------------------------
|
| Required from the auth middleware group in web.php. Notifications are
| account-wide and can include organization-independent social events.
|
*/

Route::post('/logout', [AuthController::class, 'destroy'])->name('web.logout');

    // Notifications include account-wide social events and organization-scoped learning events.
        Route::get('/notifications', [NotificationController::class, 'index'])->name('web.notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('web.notifications.read');
        Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('web.notifications.read-all');
