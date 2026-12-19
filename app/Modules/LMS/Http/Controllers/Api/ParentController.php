<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssessmentAttempt;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\CourseEnrollment;
use App\Models\StudentGuardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

class ParentController extends Controller
{
    public function children(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($organization->id, ['PARENT']), 403, 'Only active parents can access linked student records.');

        $children = StudentGuardian::where('organization_id', $organization->id)
            ->where('guardian_id', $request->user()->id)
            ->where('status', 'ACTIVE')
            ->with('student:id,name,email')
            ->orderByDesc('is_primary')
            ->latest('id')
            ->get()
            ->map(fn (StudentGuardian $link) => [
                'relationship_id' => $link->id,
                'relationship' => $link->relationship,
                'is_primary' => $link->is_primary,
                'student' => $link->student,
            ]);

        return response()->json(['success' => true, 'data' => $children]);
    }

    public function attendance(Request $request, int $studentId): JsonResponse
    {
        $this->findChild($request, $studentId);
        $organization = $request->attributes->get('activeOrganization');

        $records = AttendanceRecord::where('student_id', $studentId)
            ->whereHas('session', fn ($query) => $query->where('organization_id', $organization->id))
            ->with('session.classroom:id,name,code')
            ->latest('id')
            ->paginate(25);

        return response()->json(['success' => true, 'data' => $records]);
    }

    public function learning(Request $request, int $studentId): JsonResponse
    {
        $this->findChild($request, $studentId);
        $organization = $request->attributes->get('activeOrganization');

        return response()->json([
            'success' => true,
            'data' => [
                'courses' => CourseEnrollment::where('organization_id', $organization->id)
                    ->where('user_id', $studentId)
                    ->with([
                        'course:id,title,slug,status',
                        'lessonProgress.lesson:id,title,position,status',
                    ])
                    ->latest('id')
                    ->get(),
                'assessment_attempts' => AssessmentAttempt::where('organization_id', $organization->id)
                    ->where('user_id', $studentId)
                    ->with('assessment:id,course_id,title,type')
                    ->latest('id')
                    ->get(),
                'assignment_submissions' => AssignmentSubmission::where('organization_id', $organization->id)
                    ->where('user_id', $studentId)
                    ->with('assignment:id,course_id,title,due_at,max_score')
                    ->latest('id')
                    ->get(),
            ],
        ]);
    }

    private function findChild(Request $request, int $studentId): User
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless($request->user()->hasOrganizationRole($organization->id, ['PARENT']), 403, 'Only active parents can access linked student records.');

        return StudentGuardian::where('organization_id', $organization->id)
            ->where('guardian_id', $request->user()->id)
            ->where('student_id', $studentId)
            ->where('status', 'ACTIVE')
            ->with('student')
            ->firstOrFail()
            ->student;
    }
}
