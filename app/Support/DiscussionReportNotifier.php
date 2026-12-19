<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\LearningActivityNotification;

class DiscussionReportNotifier
{
    public static function notifyModerators(int $organizationId, int $courseId, int $reportId, int $reporterId, string $courseTitle): void
    {
        $organization = Organization::findOrFail($organizationId);
        $moderators = $organization->members()
            ->wherePivot('status', 'ACTIVE')
            ->wherePivotIn('role', ['OWNER', 'ADMIN'])
            ->get();

        $course = Course::where('organization_id', $organizationId)
            ->whereKey($courseId)
            ->whereHas('teacherAssignment', fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('status', 'ACTIVE'))
            ->with('teacherAssignment.teacher')
            ->first();

        $teacher = $course?->teacherAssignment?->teacher;
        if ($teacher && $teacher->hasOrganizationRole($organizationId, ['TEACHER'])) {
            $moderators->push($teacher);
        }

        $moderators->unique('id')
            ->reject(fn (User $user) => $user->id === $reporterId)
            ->each(fn (User $user) => $user->notify(new LearningActivityNotification(
                $organizationId,
                'discussion_report',
                'Laporan diskusi baru',
                'Ada laporan baru pada kursus: '.$courseTitle,
                '/my-courses/'.$courseId.'/discussions',
                ['course_id' => $courseId, 'report_id' => $reportId]
            )));
    }
}
