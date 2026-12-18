<?php

namespace App\Providers;

use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Policies\AssessmentPolicy;
use App\Policies\AssignmentPolicy;
use App\Policies\AttendanceSessionPolicy;
use App\Policies\CoursePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(Assignment::class, AssignmentPolicy::class);
        Gate::policy(AttendanceSession::class, AttendanceSessionPolicy::class);
    }
}
