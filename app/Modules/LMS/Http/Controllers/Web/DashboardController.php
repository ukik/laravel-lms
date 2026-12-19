<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\OrganizationSubscription;
use App\Models\StudentEnrollment;
use App\Models\TeacherAssignment;
use App\Models\Order;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AssessmentAttempt;
use App\Models\CourseEnrollment;
use App\Models\StudentGuardian;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $user = $request->user();

        $isPlatform = (bool) $user->is_superadmin;
        $isManager = $user->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN']);
        $isTeacher = $user->hasOrganizationRole($organization->id, ['TEACHER']);

        $subscription = OrganizationSubscription::where('organization_id', $organization->id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED', 'SUSPENDED', 'EXPIRED'])
            ->with(['plan', 'scheduledPlan'])
            ->latest('id')
            ->first();

        $courses = Course::where('organization_id', $organization->id)
            ->when($isTeacher, fn ($query) => $query->whereHas('teacherAssignment', fn ($assignment) => $assignment
                ->where('teacher_id', $user->id)->where('status', 'ACTIVE')))
            ->count();

        $membership = $user->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->first();
        $role = strtoupper((string) $membership?->pivot?->role);
        $audience = match ($role) {
            'STUDENT' => 'STUDENTS',
            'TEACHER' => 'TEACHERS',
            'PARENT' => 'PARENTS',
            default => $role,
        };

        $announcementQuery = Announcement::where('organization_id', $organization->id)
            ->where('status', 'PUBLISHED')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->whereIn('audience', ['ALL', $audience]);

        if ($isTeacher) {
            $classroomIds = TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $user->id)->where('status', 'ACTIVE')->select('classroom_id');

            $announcementQuery->where(fn ($query) => $query->whereNull('classroom_id')->orWhereIn('classroom_id', $classroomIds));
        } elseif ($role === 'STUDENT') {
            $classroomIds = StudentEnrollment::where('organization_id', $organization->id)
                ->where('student_id', $user->id)->where('status', 'ACTIVE')->select('classroom_id');

            $announcementQuery->where(fn ($query) => $query->whereNull('classroom_id')->orWhereIn('classroom_id', $classroomIds));
        } elseif ($role === 'PARENT') {
            $classroomIds = StudentEnrollment::where('student_enrollments.organization_id', $organization->id)
                ->join('student_guardians', 'student_guardians.student_id', '=', 'student_enrollments.student_id')
                ->where('student_guardians.organization_id', $organization->id)
                ->where('student_guardians.guardian_id', $user->id)
                ->where('student_guardians.status', 'ACTIVE')
                ->where('student_enrollments.status', 'ACTIVE')
                ->select('student_enrollments.classroom_id');

            $announcementQuery->where(fn ($query) => $query->whereNull('classroom_id')->orWhereIn('classroom_id', $classroomIds));
        }

        $dashboardStats = [];

        if ($isManager) {
            $dashboardStats = [
                'students' => StudentEnrollment::where('organization_id', $organization->id)->where('status', 'ACTIVE')->distinct('student_id')->count('student_id'),
                'teachers' => TeacherAssignment::where('organization_id', $organization->id)->where('status', 'ACTIVE')->distinct('teacher_id')->count('teacher_id'),
                'active_enrollments' => StudentEnrollment::where('organization_id', $organization->id)->where('status', 'ACTIVE')->count(),
            ];
        } elseif ($isTeacher) {
            $dashboardStats = [
                'classes' => TeacherAssignment::where('organization_id', $organization->id)->where('teacher_id', $user->id)->where('status', 'ACTIVE')->distinct('classroom_id')->count('classroom_id'),
                'assignments_to_review' => AssignmentSubmission::where('organization_id', $organization->id)->whereNull('graded_at')
                    ->whereHas('assignment', fn ($query) => $query->where('created_by', $user->id))->count(),
            ];
        } elseif ($role === 'STUDENT') {
            $courseIds = CourseEnrollment::where('organization_id', $organization->id)->where('user_id', $user->id)
                ->whereIn('status', ['ACTIVE', 'COMPLETED'])->select('course_id');

            $dashboardStats = [
                'enrolled_courses' => CourseEnrollment::where('organization_id', $organization->id)->where('user_id', $user->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->count(),
                'open_assignments' => Assignment::where('organization_id', $organization->id)->whereIn('course_id', $courseIds)
                    ->where('status', 'PUBLISHED')->where(fn ($query) => $query->whereNull('due_at')->orWhere('due_at', '>=', now()))
                    ->whereDoesntHave('submissions', fn ($query) => $query->where('user_id', $user->id))->count(),
                'assessment_attempts' => AssessmentAttempt::where('organization_id', $organization->id)->where('user_id', $user->id)->count(),
            ];
        } elseif ($role === 'PARENT') {
            $childIds = StudentGuardian::where('organization_id', $organization->id)->where('guardian_id', $user->id)
                ->where('status', 'ACTIVE')->select('student_id');

            $dashboardStats = [
                'children' => StudentGuardian::where('organization_id', $organization->id)->where('guardian_id', $user->id)->where('status', 'ACTIVE')->count(),
                'children_courses' => CourseEnrollment::where('organization_id', $organization->id)->whereIn('user_id', $childIds)
                    ->whereIn('status', ['ACTIVE', 'COMPLETED'])->count(),
            ];
        }

        $trendStart = now()->subDays(6)->startOfDay();
        $enrollmentTrendQuery = StudentEnrollment::where('organization_id', $organization->id)
            ->where('created_at', '>=', $trendStart);

        if ($isTeacher) {
            $enrollmentTrendQuery->whereIn('classroom_id', TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $user->id)->where('status', 'ACTIVE')->select('classroom_id'));
        }

        $enrollmentTrendTotals = $enrollmentTrendQuery
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $enrollmentTrend = collect(range(0, 6))->map(function ($offset) use ($trendStart, $enrollmentTrendTotals) {
            $date = $trendStart->copy()->addDays($offset);

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->format('d M'),
                'total' => (int) ($enrollmentTrendTotals[$date->toDateString()] ?? 0),
            ];
        });
        $maxEnrollmentTrend = max(1, (int) $enrollmentTrend->max('total'));

        $announcements = $announcementQuery->latest('published_at')->limit(5)->get();

        $orders = Order::where('organization_id', $organization->id)
            ->where('user_id', $user->id)->latest('id')->limit(5)->get();

        return view('lms.dashboard.index', compact(
            'organization',
            'subscription',
            'courses',
            'announcements',
            'orders',
            'isManager',
            'isPlatform',
            'isTeacher',
            'role',
            'dashboardStats',
            'enrollmentTrend',
            'maxEnrollmentTrend'
        ));
    }
}
