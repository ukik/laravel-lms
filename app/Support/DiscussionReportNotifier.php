<?php

namespace App\\Support;

use App\\Models\\Course;
use App\\Models\\Organization;
use App\\Models\\User;
use App\\Notifications\\LearningActivityNotification;

class DiscussionReportNotifier
{
    public static function notifyModerators(int $organizationId, int $courseId, int $reportId, int $reporterId, string $courseTitle): void
    {
        $organization = Organization::findOrFail($organizationId);
        $moderators = $organization->members()
            ->wherePivot('status', 'ACTIVE')
            ->wherePivotIn('role', ['OWNER', 'ADMIN'])
            ->get();

        $teacher = Course::where('organization_id', $organizationId)
            ->whereKey($courseId)
            ->with('teacherAssignment.teacher')
            ->first()
            ?->teacherAssignment
            ?->teacher;

        if ($teacher && $teacher->id !== $reporterId) {
            $moderators->push($teacher);
        }

        $moderators->unique('id')
            ->reject(fn (User $user) => $user->id === $reporterId)
            ->each(fn (User $user) => $user->notify(new LearningActivityNotification(
                $organizationId,
                'discussion_report',
                'Laporan diskusi baru',
                'Ada laporan baru pada kursus: '.$courseTitle,
                '/courses/'.$courseId.'/discussion-reports',
                ['course_id' => $courseId, 'report_id' => $reportId]
            )));
    }
}
