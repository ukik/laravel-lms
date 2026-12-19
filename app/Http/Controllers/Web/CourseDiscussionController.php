<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use Illuminate\Http\Request;

class CourseDiscussionController extends Controller
{
    public function index(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        $this->authorizeView($request, $organization->id, $courseModel->id);
        $lessons = Lesson::where('course_id', $courseModel->id)->where('status', 'PUBLISHED')->orderBy('position')->get(['id', 'title']);
        $discussions = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)
            ->with(['user:id,name', 'lesson:id,title', 'replies' => function ($query) use ($organization, $request): void {
                $query->withCount(['reactions' => fn ($reactions) => $reactions->where('organization_id', $organization->id)])->withExists(['reactions as reacted_by_me' => fn ($reactions) => $reactions->where('organization_id', $organization->id)->where('user_id', $request->user()->id)]);
            }])
            ->withCount(['replies', 'reactions' => fn ($query) => $query->where('organization_id', $organization->id)])
            ->withExists(['reactions as reacted_by_me' => fn ($query) => $query->where('organization_id', $organization->id)->where('user_id', $request->user()->id)])
            ->orderByDesc('is_pinned')->latest('id')->paginate(20);

        return view('student-learning.discussions', compact('courseModel', 'discussions', 'lessons'));
    }

    public function store(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        abort_unless($this->isStudentEnrolled($request, $organization->id, $courseModel->id), 403);
        $data = $request->validate([
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
        ]);
        if (! empty($data['lesson_id'])) {
            Lesson::where('course_id', $courseModel->id)->where('status', 'PUBLISHED')->findOrFail($data['lesson_id']);
        }

        CourseDiscussion::create([
            'organization_id' => $organization->id, 'course_id' => $courseModel->id,
            'lesson_id' => $data['lesson_id'] ?? null, 'user_id' => $request->user()->id,
            'title' => $data['title'], 'body' => $data['body'],
        ]);

        return back()->with('success', 'Pertanyaan berhasil dikirim.');
    }

    public function reply(Request $request, int $course, int $discussion)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        $this->authorizeView($request, $organization->id, $courseModel->id);
        $thread = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)->findOrFail($discussion);
        abort_unless($thread->status === 'OPEN', 422, 'Diskusi sudah ditutup.');
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        CourseDiscussionReply::create(['discussion_id' => $thread->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);

        return back()->with('success', 'Balasan berhasil dikirim.');
    }

    private function course(int $organizationId, int $courseId): Course
    {
        return Course::where('organization_id', $organizationId)->where('status', 'PUBLISHED')->findOrFail($courseId);
    }

    private function authorizeView(Request $request, int $organizationId, int $courseId): void
    {
        abort_unless($this->isStudentEnrolled($request, $organizationId, $courseId)
            || $this->isTeacherAssigned($request, $organizationId, $courseId)
            || $request->user()->hasOrganizationRole($organizationId, ['OWNER', 'ADMIN']), 403);
    }

    private function isStudentEnrolled(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['STUDENT'])
            && CourseEnrollment::where('organization_id', $organizationId)->where('course_id', $courseId)
                ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
    }

    private function isTeacherAssigned(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['TEACHER'])
            && Course::whereKey($courseId)->where('organization_id', $organizationId)
                ->whereHas('teacherAssignment', fn ($query) => $query->where('teacher_id', $request->user()->id)
                    ->where('organization_id', $organizationId)->where('status', 'ACTIVE'))->exists();
    }
}
