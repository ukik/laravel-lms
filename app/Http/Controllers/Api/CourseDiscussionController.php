<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseDiscussionController extends Controller
{
    public function index(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        $this->authorizeView($request, $organization->id, $course->id);

        $discussions = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $course->id)
            ->with(['user:id,name', 'lesson:id,title', 'replies' => fn ($query) => $query->withCount(['reactions' => fn ($reactions) => $reactions->where('organization_id', $organization->id)])->withExists(['reactions as reacted_by_me' => fn ($reactions) => $reactions->where('organization_id', $organization->id)->where('user_id', $request->user()->id)])])
            ->withCount(['replies', 'reactions' => fn ($query) => $query->where('organization_id', $organization->id)])
            ->withExists(['reactions as reacted_by_me' => fn ($query) => $query->where('organization_id', $organization->id)->where('user_id', $request->user()->id)])
            ->orderByDesc('is_pinned')->latest('id')->paginate(20);

        return response()->json(['success' => true, 'data' => $discussions]);
    }

    public function store(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        abort_unless($this->isStudentEnrolled($request, $organization->id, $course->id), 403);

        $data = $request->validate([
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
        ]);
        if (! empty($data['lesson_id'])) {
            Lesson::where('course_id', $course->id)->where('status', 'PUBLISHED')->findOrFail($data['lesson_id']);
        }

        $discussion = CourseDiscussion::create([
            'organization_id' => $organization->id,
            'course_id' => $course->id,
            'lesson_id' => $data['lesson_id'] ?? null,
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'body' => $data['body'],
        ]);

        return response()->json(['success' => true, 'message' => 'Discussion created.', 'data' => $discussion->load('user:id,name')], 201);
    }

    public function reply(Request $request, int $courseId, int $discussionId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        $discussion = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $course->id)->findOrFail($discussionId);
        $this->authorizeView($request, $organization->id, $course->id);
        abort_unless($discussion->status === 'OPEN', 422, 'This discussion is closed.');

        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $reply = CourseDiscussionReply::create([
            'discussion_id' => $discussion->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return response()->json(['success' => true, 'message' => 'Reply added.', 'data' => $reply->load('user:id,name')], 201);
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
