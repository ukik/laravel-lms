<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\TeacherAssignment;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user, int $organizationId): bool
    {
        return $user->hasOrganizationPermission($organizationId, 'course.view');
    }

    public function view(User $user, Course $course): bool
    {
        if (! $user->hasOrganizationPermission($course->organization_id, 'course.view')) {
            return false;
        }

        return ! $user->hasOrganizationRole($course->organization_id, ['TEACHER'])
            || $this->ownsAssignment($user, $course->teacher_assignment_id);
    }

    public function create(User $user, int $organizationId, ?TeacherAssignment $assignment = null): bool
    {
        if (! $user->hasOrganizationPermission($organizationId, 'course.manage')) {
            return false;
        }

        if ($user->hasOrganizationRole(
            $organizationId,
            ['TEACHER']
        )) {
            return $assignment
                && (int) $assignment->teacher_id === (int) $user->id
                && $assignment->status === 'ACTIVE';
        }

        return ! $assignment
            || (int) $assignment->organization_id === $organizationId;
    }

    public function update(User $user, Course $course): bool
    {
        if (! $user->hasOrganizationPermission($course->organization_id, 'course.manage')) {
            return false;
        }

        return ! $user->hasOrganizationRole($course->organization_id, ['TEACHER'])
            || $this->ownsAssignment($user, $course->teacher_assignment_id);
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->update($user, $course);
    }

    private function ownsAssignment(User $user, ?int $assignmentId): bool
    {
        return $assignmentId !== null
            && TeacherAssignment::whereKey($assignmentId)
                ->whereHas('organization', fn ($query) => $query->whereKey((int) request()->header('X-Organization-Id')))
                ->where('teacher_id', $user->id)
                ->where('status', 'ACTIVE')
                ->exists();
    }
}
