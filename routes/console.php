<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lms:about', function () {
    $this->info('Laravel LMS API foundation');
})->purpose('Display LMS application information');


// Apply paid-plan expiry, scheduled changes, and permanent Free fallback.
Schedule::command('subscriptions:process')->everyMinute();
