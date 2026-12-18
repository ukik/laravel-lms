<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\OrganizationSubscription;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\TeacherAssignment;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $user = $request->user();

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

            $announcementQuery->whereIn('classroom_id', $classroomIds);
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

        $announcements = $announcementQuery->latest('published_at')->limit(5)->get();

        $orders = Order::where('organization_id', $organization->id)
            ->where('user_id', $user->id)->latest('id')->limit(5)->get();

        return view('dashboard.index', compact(
            'organization',
            'subscription',
            'courses',
            'announcements',
            'orders',
            'isManager'
        ));
    }
}
