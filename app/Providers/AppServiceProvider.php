<?php

namespace App\Providers;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\GradeLevel;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\Role;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\Assignment;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Observers\ActivityLogObserver;
use App\Modules\LMS\Policies\AssessmentPolicy;
use App\Modules\LMS\Policies\AssignmentPolicy;
use App\Modules\LMS\Policies\AttendanceSessionPolicy;
use App\Modules\LMS\Policies\CoursePolicy;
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

        foreach ([
            Organization::class,
            Role::class,
            AcademicTerm::class,
            AcademicYear::class,
            Department::class,
            GradeLevel::class,
            Classroom::class,
            Subject::class,
            TeacherAssignment::class,
            StudentEnrollment::class,
            StudentGuardian::class,
            Course::class,
            Lesson::class,
            Assessment::class,
            Assignment::class,
            AttendanceSession::class,
            Announcement::class,
        ] as $model) {
            $model::observe(ActivityLogObserver::class);
        }
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(Assignment::class, AssignmentPolicy::class);
        Gate::policy(AttendanceSession::class, AttendanceSessionPolicy::class);
    }
}
