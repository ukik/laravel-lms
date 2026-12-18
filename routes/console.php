<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('lms:about', function () {
    $this->info('Laravel LMS API foundation');
})->purpose('Display LMS application information');\nSchedule::command('subscriptions:process')->hourly();\n