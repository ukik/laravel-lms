<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AssessmentAttempt;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\CourseEnrollment;
use App\Models\StudentGuardian;
use Illuminate\Http\Request;

class ParentLearningController extends Controller
{
    private function organization(Request $request)
    {
        return $request->attributes->get('activeOrganization');
    }

    private function findChild(Request $request, int $studentId): void
    {
        $organization = $this->organization($request);
        abort_unless($request->user()->hasOrganizationRole($organization->id, ['PARENT']), 403);

        StudentGuardian::where('organization_id', $organization->id)
            ->where('guardian_id', $request->user()->id)
            ->where('student_id', $studentId)
            ->where('status', 'ACTIVE')
            ->firstOrFail();
    }

    public function children(Request $request)
    {
        $organization = $this->organization($request);
        abort_unless($request->user()->hasOrganizationRole($organization->id, ['PARENT']), 403);

        $children = StudentGuardian::where('organization_id', $organization->id)
            ->where('guardian_id', $request->user()->id)
            ->where('status', 'ACTIVE')
            ->with('student:id,name,email')->orderByDesc('is_primary')->latest('id')->paginate(15);

        return view('lms.parent-learning.children', compact('children'));
    }

    public function attendance(Request $request, int $student)
    {
        $this->findChild($request, $student);
        $organization = $this->organization($request);
        $records = AttendanceRecord::where('student_id', $student)
            ->whereHas('session', fn ($query) => $query->where('organization_id', $organization->id))
            ->with('session.classroom:id,name,code')->latest('id')->paginate(25);

        return view('lms.parent-learning.attendance', compact('records', 'student'));
    }

    public function learning(Request $request, int $student)
    {
        $this->findChild($request, $student);
        $organization = $this->organization($request);

        $courses = CourseEnrollment::where('organization_id', $organization->id)->where('user_id', $student)
            ->with([
                'course' => fn ($query) => $query->withCount(['lessons as published_lessons_count' => fn ($lessonQuery) => $lessonQuery->where('status', 'PUBLISHED')]),
                'lessonProgress.lesson:id,title,position,status',
            ])
            ->latest('id')->paginate(15, ['*'], 'courses_page')->withQueryString();
        $assessmentAttempts = AssessmentAttempt::where('organization_id', $organization->id)->where('user_id', $student)
            ->with('assessment:id,course_id,title,type')->latest('id')->paginate(15, ['*'], 'assessments_page')->withQueryString();
        $assignmentSubmissions = AssignmentSubmission::where('organization_id', $organization->id)->where('user_id', $student)
            ->with('assignment:id,course_id,title,due_at,max_score')->latest('id')->paginate(15, ['*'], 'assignments_page')->withQueryString();

        return view('lms.parent-learning.learning', compact('student', 'courses', 'assessmentAttempts', 'assignmentSubmissions'));
    }
}
