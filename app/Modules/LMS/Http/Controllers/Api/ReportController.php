<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AssignmentSubmission;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\StudentEnrollment;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $organizationId = $organization->id;
        abort_unless($request->user()->hasOrganizationPermission($organizationId, 'report.view'), 403);
        abort_if($request->user()->hasOrganizationRole($organizationId, ['TEACHER']), 403, 'Organization-wide reports are restricted to OWNER and ADMIN.');

        $attendance = AttendanceRecord::query()
            ->whereHas('session', fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->whereDate('attendance_date', today()))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'success' => true,
            'data' => [
                'students' => StudentEnrollment::where('organization_id', $organizationId)
                    ->where('status', 'ACTIVE')->distinct()->count('student_id'),
                'teachers' => TeacherAssignment::where('organization_id', $organizationId)
                    ->where('status', 'ACTIVE')->distinct()->count('teacher_id'),
                'published_courses' => Course::where('organization_id', $organizationId)
                    ->where('status', 'PUBLISHED')->count(),
                'active_course_enrollments' => CourseEnrollment::where('organization_id', $organizationId)
                    ->where('status', 'ACTIVE')->count(),
                'completed_course_enrollments' => CourseEnrollment::where('organization_id', $organizationId)
                    ->where('status', 'COMPLETED')->count(),
                'attendance_today' => [
                    'present' => (int) ($attendance['PRESENT'] ?? 0),
                    'absent' => (int) ($attendance['ABSENT'] ?? 0),
                    'late' => (int) ($attendance['LATE'] ?? 0),
                    'excused' => (int) ($attendance['EXCUSED'] ?? 0),
                ],
                'published_announcements' => Announcement::where('organization_id', $organizationId)
                    ->where('status', 'PUBLISHED')
                    ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                    ->count(),
            ],
        ]);
    }

    public function courses(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationPermission($organization->id, 'report.view'), 403);
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Organization-wide reports are restricted to OWNER and ADMIN.');

        $data = Course::where('organization_id', $organization->id)
            ->withCount([
                'enrollments',
                'enrollments as active_enrollments_count' => fn ($query) => $query->where('status', 'ACTIVE'),
                'enrollments as completed_enrollments_count' => fn ($query) => $query->where('status', 'COMPLETED'),
                'lessons as published_lessons_count' => fn ($query) => $query->where('status', 'PUBLISHED'),
                'assessments',
            ])
            ->orderBy('title')
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function attendance(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'classroom_id' => ['nullable', 'integer'],
        ]);

        $organization = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationPermission($organization->id, 'report.view'), 403);
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Organization-wide reports are restricted to OWNER and ADMIN.');

        $query = AttendanceRecord::query()
            ->whereHas('session', fn ($session) => $session
                ->where('organization_id', $organization->id)
                ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('attendance_date', '>=', $date))
                ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('attendance_date', '<=', $date))
                ->when($filters['classroom_id'] ?? null, fn ($q, $id) => $q->where('classroom_id', $id)));

        $summary = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $sessions = AttendanceSession::where('organization_id', $organization->id)
            ->with('classroom:id,name,code')
            ->withCount('records')
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('attendance_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('attendance_date', '<=', $date))
            ->when($filters['classroom_id'] ?? null, fn ($q, $id) => $q->where('classroom_id', $id))
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(25);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'present' => (int) ($summary['PRESENT'] ?? 0),
                    'absent' => (int) ($summary['ABSENT'] ?? 0),
                    'late' => (int) ($summary['LATE'] ?? 0),
                    'excused' => (int) ($summary['EXCUSED'] ?? 0),
                ],
                'sessions' => $sessions,
            ],
        ]);
    }

    public function student(Request $request, int $studentId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $organizationId = $organization->id;
        abort_unless($request->user()->hasOrganizationPermission($organizationId, 'report.view'), 403);
        abort_if($request->user()->hasOrganizationRole($organizationId, ['TEACHER']), 403, 'Organization-wide reports are restricted to OWNER and ADMIN.');

        abort_unless(
            StudentEnrollment::where('organization_id', $organizationId)
                ->where('student_id', $studentId)->exists(),
            404,
            'Student not found in this organization.'
        );

        $courseEnrollments = CourseEnrollment::where('organization_id', $organizationId)
            ->where('user_id', $studentId)
            ->with([
                'course' => fn ($query) => $query->withCount([
                    'lessons as published_lessons_count' => fn ($lessons) => $lessons->where('status', 'PUBLISHED'),
                ]),
                'lessonProgress.lesson',
            ])
            ->latest('id')
            ->get()
            ->map(function ($enrollment) {
                $total = (int) ($enrollment->course->published_lessons_count ?? 0);
                $completed = $enrollment->lessonProgress->filter(fn ($progress) =>
                    $progress->completed_at !== null && $progress->lesson?->status === 'PUBLISHED'
                )->count();
                $enrollment->progress_percent = $total > 0 ? round(($completed / $total) * 100, 2) : 0;

                return $enrollment;
            });

        $attendance = AttendanceRecord::where('student_id', $studentId)
            ->whereHas('session', fn ($query) => $query->where('organization_id', $organizationId))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'success' => true,
            'data' => [
                'student' => User::select('id', 'name', 'email')->findOrFail($studentId),
                'courses' => $courseEnrollments,
                'attendance' => [
                    'present' => (int) ($attendance['PRESENT'] ?? 0),
                    'absent' => (int) ($attendance['ABSENT'] ?? 0),
                    'late' => (int) ($attendance['LATE'] ?? 0),
                    'excused' => (int) ($attendance['EXCUSED'] ?? 0),
                ],
                'assessment_attempts' => AssessmentAttempt::where('organization_id', $organizationId)
                    ->where('user_id', $studentId)->with('assessment:id,course_id,title,type')->latest('id')->get(),
                'assignment_submissions' => AssignmentSubmission::where('organization_id', $organizationId)
                    ->where('user_id', $studentId)->with('assignment:id,course_id,title,max_score')->latest('id')->get(),
            ],
        ]);
    }
}
