<?php

use App\Modules\Social\Http\Controllers\FriendController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Social Network Web Routes
|--------------------------------------------------------------------------
|
| Account-level routes. These routes intentionally do not require an
| active organization or LMS subscription.
|
*/

Route::middleware('auth')->group(function (): void {
    // Global social network: friendships belong to user accounts, not organizations.
    Route::get('/people', [FriendController::class, 'people'])->name('web.friends.people');
    Route::get('/people/{user}', [FriendController::class, 'profile'])->whereNumber('user')->name('web.friends.profile');
    Route::post('/people/{user}/block', [FriendController::class, 'block'])->whereNumber('user')->middleware('throttle:20,1')->name('web.friends.block');
    Route::delete('/people/{user}/block', [FriendController::class, 'unblock'])->whereNumber('user')->middleware('throttle:30,1')->name('web.friends.unblock');
    Route::get('/friends', [FriendController::class, 'friends'])->name('web.friends.index');
    Route::get('/friends/requests', [FriendController::class, 'requests'])->name('web.friends.requests');
    Route::post('/friends/{user}', [FriendController::class, 'send'])->whereNumber('user')->middleware('throttle:20,1')->name('web.friends.send');
    Route::delete('/friends/{user}', [FriendController::class, 'unfriend'])->whereNumber('user')->middleware('throttle:30,1')->name('web.friends.unfriend');
    Route::patch('/friend-requests/{friendship}/accept', [FriendController::class, 'accept'])->whereNumber('friendship')->middleware('throttle:30,1')->name('web.friends.accept');
    Route::patch('/friend-requests/{friendship}/reject', [FriendController::class, 'reject'])->whereNumber('friendship')->middleware('throttle:30,1')->name('web.friends.reject');
    Route::delete('/friend-requests/{friendship}', [FriendController::class, 'cancel'])->whereNumber('friendship')->middleware('throttle:30,1')->name('web.friends.cancel');
    Route::get('/social-settings', [FriendController::class, 'settings'])->name('web.friends.settings');
    Route::put('/social-settings', [FriendController::class, 'updateSettings'])->middleware('throttle:20,1')->name('web.friends.settings.update');
});
