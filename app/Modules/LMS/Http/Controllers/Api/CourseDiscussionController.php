<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Support\LearningActivityLogger;
use App\Notifications\LearningActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseDiscussionController extends Controller
{
    public function index(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        $this->authorizeView($request, $organization->id, $course->id);

        $canModerate = $this->canModerate($request, $organization->id, $course->id);
        $discussions = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $course->id)
            ->when(! $canModerate, fn ($query) => $query->where('status', '!=', 'HIDDEN'))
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
        LearningActivityLogger::record($request, $organization->id, $discussion, 'CREATE', 'Created discussion: '.$discussion->title, null, $discussion->only(['course_id', 'lesson_id', 'title', 'body']));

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
        LearningActivityLogger::record($request, $organization->id, $reply, 'CREATE', 'Created discussion reply: '.$discussion->title, null, ['discussion_id' => $discussion->id, 'body' => $reply->body]);

        if ($discussion->user_id !== $request->user()->id) {
            $discussion->user->notify(new LearningActivityNotification(
                $organization->id, 'discussion_reply', 'Your question received a reply',
                $request->user()->name.' replied to: '.$discussion->title,
                '/my-courses/'.$course->id.'/discussions',
                ['course_id' => $course->id, 'discussion_id' => $discussion->id]
            ));
        }

        return response()->json(['success' => true, 'message' => 'Reply added.', 'data' => $reply->load('user:id,name')], 201);
    }

    public function update(Request $request, int $courseId, int $discussionId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        $this->authorizeView($request, $organization->id, $course->id);
        $thread = CourseDiscussion::where('organization_id', $organization->id)->where('course_id', $course->id)->findOrFail($discussionId);
        abort_unless($thread->user_id === $request->user()->id && $thread->status === 'OPEN', 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'max:10000']]);
        $oldValues = $thread->only(['title', 'body']);
        $thread->update($data);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussion::class, 'subject_id' => (string) $thread->id,
            'event' => 'UPDATE', 'description' => 'Updated discussion: '.$thread->title,
            'old_values' => $oldValues, 'new_values' => $data,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return response()->json(['success' => true, 'message' => 'Discussion updated.', 'data' => $thread->fresh()]);
    }

    public function updateReply(Request $request, int $courseId, int $discussionId, int $replyId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        $this->authorizeView($request, $organization->id, $course->id);
        $thread = CourseDiscussion::where('organization_id', $organization->id)->where('course_id', $course->id)->findOrFail($discussionId);
        abort_unless($thread->status === 'OPEN', 422, 'This discussion is closed.');
        $reply = CourseDiscussionReply::where('discussion_id', $thread->id)->findOrFail($replyId);
        abort_unless($reply->user_id === $request->user()->id, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $oldValues = $reply->only(['body']);
        $reply->update($data);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReply::class, 'subject_id' => (string) $reply->id,
            'event' => 'UPDATE', 'description' => 'Updated discussion reply: '.$thread->title,
            'old_values' => $oldValues, 'new_values' => $data,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return response()->json(['success' => true, 'message' => 'Reply updated.', 'data' => $reply->fresh()]);
    }

    public function moderate(Request $request, int $courseId, int $discussionId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        abort_unless($this->canModerate($request, $organization->id, $course->id), 403);
        $discussion = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $course->id)->findOrFail($discussionId);
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'in:OPEN,CLOSED,HIDDEN'],
            'is_pinned' => ['sometimes', 'required', 'boolean'],
        ]);
        abort_if(empty($data), 422, 'No moderation changes provided.');
        $oldValues = $discussion->only(array_keys($data));
        $discussion->update($data);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussion::class, 'subject_id' => (string) $discussion->id,
            'event' => 'UPDATE', 'description' => 'Moderated discussion: '.$discussion->title,
            'old_values' => $oldValues, 'new_values' => $data,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return response()->json(['success' => true, 'message' => 'Discussion moderation updated.', 'data' => $discussion->fresh()]);
    }

    public function destroyReply(Request $request, int $courseId, int $discussionId, int $replyId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        abort_unless($this->canModerate($request, $organization->id, $course->id), 403);
        $thread = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $course->id)->findOrFail($discussionId);
        $reply = CourseDiscussionReply::where('discussion_id', $thread->id)->findOrFail($replyId);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReply::class, 'subject_id' => (string) $reply->id,
            'event' => 'DELETE', 'description' => 'Deleted reply from discussion: '.$thread->title,
            'old_values' => ['discussion_id' => $thread->id, 'user_id' => $reply->user_id, 'body' => $reply->body],
            'new_values' => null, 'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);
        $reply->reactions()->delete();
        $reply->delete();

        return response()->json(['success' => true, 'message' => 'Discussion reply deleted.']);
    }

    private function canModerate(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['OWNER', 'ADMIN'])
            || $this->isTeacherAssigned($request, $organizationId, $courseId);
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
