<?php

namespace App\Modules\LMS\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function view(User $user, Assignment $assignment): bool
    {
        return app(CoursePolicy::class)->view($user, $assignment->course);
    }

    public function manage(User $user, Assignment $assignment): bool
    {
        return app(CoursePolicy::class)->update($user, $assignment->course);
    }
}
