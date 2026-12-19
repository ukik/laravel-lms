<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    private function course(Request $request, int $id): Course
    {
        return Course::where('organization_id', $request->attributes->get('activeOrganization')->id)->findOrFail($id);
    }

    private function assignment(Request $request, int $course, int $id): Assignment
    {
        return Assignment::where('course_id', $this->course($request, $course)->id)->findOrFail($id);
    }

    public function index(Request $request, int $course)
    {
        $model = $this->course($request, $course);
        $this->authorize('view', $model);
        $assignments = $model->assignments()->withCount('submissions')->latest('id')->paginate(25)->withQueryString();
        return view('lms.assignments.index', compact('model', 'assignments'));
    }

    public function store(Request $request, int $course)
    {
        $model = $this->course($request, $course);
        $this->authorize('update', $model);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'instructions' => ['nullable', 'string', 'max:50000'],
            'due_at' => ['nullable', 'date'], 'max_score' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'status' => ['required', Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED'])],
        ]);
        $model->assignments()->create([...$data, 'organization_id' => $model->organization_id, 'created_by' => $request->user()->id]);
        return back()->with('success', 'Assignment created.');
    }

    public function update(Request $request, int $course, int $assignment)
    {
        $model = $this->assignment($request, $course, $assignment);
        $this->authorize('manage', $model);
        $model->update($request->validate([
            'title' => ['required', 'string', 'max:180'], 'instructions' => ['nullable', 'string', 'max:50000'],
            'due_at' => ['nullable', 'date'], 'max_score' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'status' => ['required', Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED'])],
        ]));
        return back()->with('success', 'Assignment updated.');
    }

    public function destroy(Request $request, int $course, int $assignment)
    {
        $model = $this->assignment($request, $course, $assignment);
        $this->authorize('manage', $model);
        abort_if($model->submissions()->exists(), 422, 'Assignment has submissions and cannot be deleted. Archive it instead.');
        $model->delete();
        return back()->with('success', 'Assignment deleted.');
    }

    public function available(Request $request)
    {
        $orgId = $request->attributes->get('activeOrganization')->id;
        $courseIds = CourseEnrollment::where('organization_id', $orgId)->where('user_id', $request->user()->id)->where('status', 'ACTIVE')->pluck('course_id');
        $assignments = Assignment::where('organization_id', $orgId)->whereIn('course_id', $courseIds)->where('status', 'PUBLISHED')
            ->with('course:id,title')->with(['submissions' => fn ($q) => $q->where('user_id', $request->user()->id)->with('attachments')])->latest('id')->paginate(15)->withQueryString();
        return view('lms.assignments.available', compact('assignments'));
    }

    public function submit(Request $request, int $assignment)
    {
        $orgId = $request->attributes->get('activeOrganization')->id;
        $model = Assignment::where('organization_id', $orgId)->where('status', 'PUBLISHED')->findOrFail($assignment);
        $enrolled = CourseEnrollment::where('organization_id', $orgId)->where('course_id', $model->course_id)
            ->where('user_id', $request->user()->id)->where('status', 'ACTIVE')->exists();
        abort_unless($enrolled, 403);
        abort_if($model->due_at && now()->gt($model->due_at), 422, 'Assignment deadline has passed.');
        $existing = AssignmentSubmission::where('assignment_id', $model->id)->where('user_id', $request->user()->id)->first();
        abort_if($existing?->status === 'GRADED', 422, 'A graded submission cannot be changed.');
        $data = $request->validate(['content' => ['required', 'string', 'max:50000']]);
        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $model->id, 'user_id' => $request->user()->id],
            ['organization_id' => $orgId, 'content' => $data['content'], 'status' => 'SUBMITTED', 'submitted_at' => now(), 'score' => null, 'feedback' => null, 'graded_by' => null, 'graded_at' => null]
        );
        return back()->with('success', 'Assignment submitted.');
    }

    public function submissions(Request $request, int $course, int $assignment)
    {
        $model = $this->assignment($request, $course, $assignment);
        $this->authorize('view', $model);
        $submissions = $model->submissions()->with('student:id,name,email', 'grader:id,name')->latest('submitted_at')->paginate(20);
        return view('lms.assignments.submissions', compact('model', 'submissions', 'course'));
    }

    public function grade(Request $request, int $course, int $assignment, int $submission)
    {
        $model = $this->assignment($request, $course, $assignment);
        $this->authorize('manage', $model);
        $item = $model->submissions()->findOrFail($submission);
        $data = $request->validate(['score' => ['required', 'numeric', 'min:0', 'max:'.$model->max_score], 'feedback' => ['nullable', 'string', 'max:10000']]);
        $item->update([...$data, 'status' => 'GRADED', 'graded_by' => $request->user()->id, 'graded_at' => now()]);
        return back()->with('success', 'Submission graded.');
    }
}
