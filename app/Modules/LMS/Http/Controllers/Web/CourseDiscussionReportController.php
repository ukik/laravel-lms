<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseDiscussionReport;
use App\Models\CourseEnrollment;
use App\Support\DiscussionReportNotifier;
use Illuminate\Http\Request;

class CourseDiscussionReportController extends Controller
{
    public function index(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($course);
        abort_unless($this->canModerate($request, $organization->id, $courseModel->id), 403);

        $reports = CourseDiscussionReport::where('organization_id', $organization->id)
            ->whereHas('discussion', fn ($query) => $query->where('course_id', $courseModel->id))
            ->with(['discussion:id,title,course_id', 'reply:id,discussion_id,body', 'reporter:id,name', 'reviewer:id,name'])
            ->latest()->paginate(20);

        return view('lms.student-learning.discussion-reports', compact('courseModel', 'reports'));
    }

    public function store(Request $request, int $course, int $discussion)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($course);
        abort_unless($this->isStudentEnrolled($request, $organization->id, $courseModel->id), 403);
        $thread = CourseDiscussion::where('organization_id', $organization->id)->where('course_id', $courseModel->id)->findOrFail($discussion);
        $data = $request->validate([
            'reply_id' => ['nullable', 'integer'],
            'reason' => ['required', 'in:SPAM,HARASSMENT,INAPPROPRIATE,MISINFORMATION,OTHER'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);
        $reply = null;
        if (! empty($data['reply_id'])) {
            $reply = CourseDiscussionReply::where('discussion_id', $thread->id)->findOrFail($data['reply_id']);
            abort_if($reply->user_id === $request->user()->id, 422, 'Anda tidak dapat melaporkan konten sendiri.');
        } else {
            abort_if($thread->user_id === $request->user()->id, 422, 'Anda tidak dapat melaporkan konten sendiri.');
        }
        $targetType = $reply ? 'REPLY' : 'DISCUSSION';
        $targetId = $reply?->id ?? $thread->id;
        $report = CourseDiscussionReport::firstOrCreate([
            'organization_id' => $organization->id,
            'reporter_id' => $request->user()->id,
            'open_report_key' => $targetType.':'.$targetId,
        ], [
            'discussion_id' => $thread->id,
            'reply_id' => $reply?->id,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_content' => $reply ? $reply->body : $thread->title."\n\n".$thread->body,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);
        abort_unless($report->wasRecentlyCreated, 422, 'Laporan untuk konten ini masih dalam proses.');
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReport::class, 'subject_id' => (string) $report->id,
            'event' => 'CREATE', 'description' => 'Melaporkan konten diskusi: '.$thread->title,
            'old_values' => null, 'new_values' => [
                'discussion_id' => $thread->id, 'target_type' => $targetType,
                'target_id' => $targetId, 'reason' => $data['reason'], 'details' => $data['details'] ?? null,
            ],
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        DiscussionReportNotifier::notifyModerators($organization->id, $courseModel->id, $report->id, $request->user()->id, $courseModel->title);

        return back()->with('success', 'Laporan berhasil dikirim untuk ditinjau.');
    }

    public function review(Request $request, int $course, int $report)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($course);
        abort_unless($this->canModerate($request, $organization->id, $courseModel->id), 403);
        $reportModel = CourseDiscussionReport::where('organization_id', $organization->id)
            ->whereHas('discussion', fn ($query) => $query->where('course_id', $courseModel->id))
            ->findOrFail($report);
        $data = $request->validate([
            'status' => ['required', 'in:REVIEWED,RESOLVED,REJECTED'],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $oldValues = $reportModel->only(['status', 'resolution_note', 'reviewer_id', 'reviewed_at']);
        $reportModel->update([
            ...$data, 'reviewer_id' => $request->user()->id, 'reviewed_at' => now(), 'open_report_key' => null,
        ]);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReport::class, 'subject_id' => (string) $reportModel->id,
            'event' => 'UPDATE', 'description' => 'Meninjau laporan diskusi #'.$reportModel->id,
            'old_values' => $oldValues, 'new_values' => $reportModel->only(['status', 'resolution_note', 'reviewer_id', 'reviewed_at']),
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    private function canModerate(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['OWNER', 'ADMIN'])
            || ($request->user()->hasOrganizationRole($organizationId, ['TEACHER'])
                && Course::whereKey($courseId)->where('organization_id', $organizationId)
                    ->whereHas('teacherAssignment', fn ($query) => $query->where('teacher_id', $request->user()->id)
                        ->where('organization_id', $organizationId)->where('status', 'ACTIVE'))->exists());
    }

    private function isStudentEnrolled(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['STUDENT'])
            && CourseEnrollment::where('organization_id', $organizationId)->where('course_id', $courseId)
                ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
    }
}