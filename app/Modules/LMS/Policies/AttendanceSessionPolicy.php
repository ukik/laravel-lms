<?php

namespace App\Modules\LMS\Policies;

use App\Models\AttendanceSession;
use App\Models\TeacherAssignment;
use App\Models\User;

class AttendanceSessionPolicy
{
    public function viewAny(User $user, int $organizationId): bool
    {
        return $user->hasOrganizationPermission($organizationId, 'attendance.view');
    }

    public function view(User $user, AttendanceSession $session): bool
    {
        if (! $user->hasOrganizationPermission($session->organization_id, 'attendance.view')) {
            return false;
        }

        return ! $user->hasOrganizationRole($session->organization_id, ['TEACHER'])
            || $this->teachesClassroom($user, $session);
    }

    public function manage(User $user, AttendanceSession $session): bool
    {
        if (! $user->hasOrganizationPermission($session->organization_id, 'attendance.manage')) {
            return false;
        }

        return ! $user->hasOrganizationRole($session->organization_id, ['TEACHER'])
            || $this->teachesClassroom($user, $session);
    }

    public function create(User $user, int $organizationId, int $classroomId, ?int $academicYearId): bool
    {
        if (! $user->hasOrganizationPermission($organizationId, 'attendance.manage')) {
            return false;
        }

        if (! $user->hasOrganizationRole($organizationId, ['TEACHER'])) {
            return true;
        }

        return $academicYearId !== null && TeacherAssignment::where('organization_id', $organizationId)
            ->where('teacher_id', $user->id)
            ->where('classroom_id', $classroomId)
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'ACTIVE')
            ->exists();
    }

    private function teachesClassroom(User $user, AttendanceSession $session): bool
    {
        return $session->academic_year_id !== null
            && TeacherAssignment::where('organization_id', $session->organization_id)
                ->where('teacher_id', $user->id)
                ->where('classroom_id', $session->classroom_id)
                ->where('academic_year_id', $session->academic_year_id)
                ->where('status', 'ACTIVE')
                ->exists();
    }
}
