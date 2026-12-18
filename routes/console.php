<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lms:about', function () {
    $this->info('Laravel LMS API foundation');
})->purpose('Display LMS application information');

Schedule::command('subscriptions:process')->everyMinute()->withoutOverlapping();
