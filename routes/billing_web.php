<?php

use App\Modules\Billing\Http\Controllers\Web\PlatformPlanController;
use Illuminate\Support\Facades\Route;

// Platform subscription plans and entitlement administration.
Route::get('/platform/plans', [PlatformPlanController::class, 'index'])->name('web.platform.plans.index');
Route::post('/platform/plans', [PlatformPlanController::class, 'store'])->name('web.platform.plans.store');
Route::patch('/platform/plans/{plan}', [PlatformPlanController::class, 'update'])->whereNumber('plan')->name('web.platform.plans.update');
Route::patch('/platform/subscriptions/{subscription}/overrides', [PlatformPlanController::class, 'override'])->whereNumber('subscription')->name('web.platform.plans.override');
