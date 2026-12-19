<?php

namespace App\Modules\LMS\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    public function view(User $user, Assessment $assessment): bool
    {
        return app(CoursePolicy::class)->view($user, $assessment->course);
    }

    public function manage(User $user, Assessment $assessment): bool
    {
        return app(CoursePolicy::class)->update($user, $assessment->course);
    }
}
