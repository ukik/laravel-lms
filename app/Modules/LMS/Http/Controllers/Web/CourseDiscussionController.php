<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Support\LearningActivityLogger;
use App\Notifications\LearningActivityNotification;
use Illuminate\Http\Request;

class CourseDiscussionController extends Controller
{
    public function index(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        $this->authorizeView($request, $organization->id, $courseModel->id);
        $lessons = Lesson::where('course_id', $courseModel->id)->where('status', 'PUBLISHED')->orderBy('position')->get(['id', 'title']);
        $canModerate = $this->canModerate($request, $organization->id, $courseModel->id);
        $discussions = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)
            ->when(! $canModerate, fn ($query) => $query->where('status', '!=', 'HIDDEN'))
            ->with(['user:id,name', 'lesson:id,title', 'replies' => function ($query) use ($organization, $request): void {
                $query->withCount(['reactions' => fn ($reactions) => $reactions->where('organization_id', $organization->id)])->withExists(['reactions as reacted_by_me' => fn ($reactions) => $reactions->where('organization_id', $organization->id)->where('user_id', $request->user()->id)]);
            }])
            ->withCount(['replies', 'reactions' => fn ($query) => $query->where('organization_id', $organization->id)])
            ->withExists(['reactions as reacted_by_me' => fn ($query) => $query->where('organization_id', $organization->id)->where('user_id', $request->user()->id)])
            ->orderByDesc('is_pinned')->latest('id')->paginate(20);

        return view('lms.student-learning.discussions', compact('courseModel', 'discussions', 'lessons', 'canModerate'));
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

        $discussion = CourseDiscussion::create([
            'organization_id' => $organization->id, 'course_id' => $courseModel->id,
            'lesson_id' => $data['lesson_id'] ?? null, 'user_id' => $request->user()->id,
            'title' => $data['title'], 'body' => $data['body'],
        ]);
        LearningActivityLogger::record($request, $organization->id, $discussion, 'CREATE', 'Membuat pertanyaan diskusi: '.$discussion->title, null, $discussion->only(['course_id', 'lesson_id', 'title', 'body']));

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

        $replyModel = CourseDiscussionReply::create(['discussion_id' => $thread->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);
        LearningActivityLogger::record($request, $organization->id, $replyModel, 'CREATE', 'Membuat balasan diskusi: '.$thread->title, null, ['discussion_id' => $thread->id, 'body' => $replyModel->body]);
        if ($thread->user_id !== $request->user()->id) {
            $thread->user->notify(new LearningActivityNotification(
                $organization->id, 'discussion_reply', 'Pertanyaan mendapat balasan',
                $request->user()->name.' membalas: '.$thread->title,
                route('web.student-learning.discussions', $courseModel->id),
                ['course_id' => $courseModel->id, 'discussion_id' => $thread->id]
            ));
        }

        return back()->with('success', 'Balasan berhasil dikirim.');
    }


    public function update(Request $request, int $course, int $discussion)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        $this->authorizeView($request, $organization->id, $courseModel->id);
        $thread = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)->findOrFail($discussion);
        abort_unless($thread->user_id === $request->user()->id && $thread->status === 'OPEN', 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
        ]);
        $oldValues = $thread->only(['title', 'body']);
        $thread->update($data);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussion::class, 'subject_id' => (string) $thread->id,
            'event' => 'UPDATE', 'description' => 'Mengubah pertanyaan diskusi: '.$thread->title,
            'old_values' => $oldValues, 'new_values' => $data,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return back()->with('success', 'Pertanyaan berhasil diperbarui.');
    }

    public function updateReply(Request $request, int $course, int $discussion, int $reply)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        $this->authorizeView($request, $organization->id, $courseModel->id);
        $thread = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)->findOrFail($discussion);
        abort_unless($thread->status === 'OPEN', 422, 'Diskusi sudah ditutup.');
        $replyModel = CourseDiscussionReply::where('discussion_id', $thread->id)->findOrFail($reply);
        abort_unless($replyModel->user_id === $request->user()->id, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $oldValues = $replyModel->only(['body']);
        $replyModel->update($data);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReply::class, 'subject_id' => (string) $replyModel->id,
            'event' => 'UPDATE', 'description' => 'Mengubah balasan diskusi: '.$thread->title,
            'old_values' => $oldValues, 'new_values' => $data,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return back()->with('success', 'Balasan berhasil diperbarui.');
    }

    public function moderate(Request $request, int $course, int $discussion)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        abort_unless($this->canModerate($request, $organization->id, $courseModel->id), 403);
        $thread = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)->findOrFail($discussion);
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'in:OPEN,CLOSED,HIDDEN'],
            'is_pinned' => ['sometimes', 'required', 'boolean'],
        ]);
        abort_if(empty($data), 422, 'Tidak ada perubahan moderasi.');
        $oldValues = $thread->only(array_keys($data));
        $thread->update($data);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussion::class, 'subject_id' => (string) $thread->id,
            'event' => 'UPDATE', 'description' => 'Memoderasi diskusi: '.$thread->title,
            'old_values' => $oldValues, 'new_values' => $data,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return back()->with('success', 'Moderasi diskusi berhasil diperbarui.');
    }

    public function destroyReply(Request $request, int $course, int $discussion, int $reply)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        abort_unless($this->canModerate($request, $organization->id, $courseModel->id), 403);
        $thread = CourseDiscussion::where('organization_id', $organization->id)
            ->where('course_id', $courseModel->id)->findOrFail($discussion);
        $replyModel = CourseDiscussionReply::where('discussion_id', $thread->id)->findOrFail($reply);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReply::class, 'subject_id' => (string) $replyModel->id,
            'event' => 'DELETE', 'description' => 'Menghapus balasan pada diskusi: '.$thread->title,
            'old_values' => ['discussion_id' => $thread->id, 'user_id' => $replyModel->user_id, 'body' => $replyModel->body],
            'new_values' => null, 'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);
        $replyModel->reactions()->delete();
        $replyModel->delete();

        return back()->with('success', 'Balasan bermasalah berhasil dihapus.');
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
