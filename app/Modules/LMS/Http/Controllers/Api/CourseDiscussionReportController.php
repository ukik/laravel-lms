<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\CourseDiscussionReport;
use App\Models\CourseEnrollment;
use App\Support\DiscussionReportNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseDiscussionReportController extends Controller
{
    public function index(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($courseId);
        abort_unless($this->canModerate($request, $organization->id, $course->id), 403);
        $reports = CourseDiscussionReport::where('organization_id', $organization->id)
            ->whereHas('discussion', fn ($query) => $query->where('course_id', $course->id))
            ->with(['discussion:id,title,course_id', 'reply:id,discussion_id,body', 'reporter:id,name', 'reviewer:id,name'])
            ->latest()->paginate(20);

        return response()->json(['success' => true, 'data' => $reports]);
    }

    public function store(Request $request, int $courseId, int $discussionId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($courseId);
        abort_unless($this->isStudentEnrolled($request, $organization->id, $course->id), 403);
        $thread = CourseDiscussion::where('organization_id', $organization->id)->where('course_id', $course->id)->findOrFail($discussionId);
        $data = $request->validate([
            'reply_id' => ['nullable', 'integer'],
            'reason' => ['required', 'in:SPAM,HARASSMENT,INAPPROPRIATE,MISINFORMATION,OTHER'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);
        $reply = null;
        if (! empty($data['reply_id'])) {
            $reply = CourseDiscussionReply::where('discussion_id', $thread->id)->findOrFail($data['reply_id']);
            abort_if($reply->user_id === $request->user()->id, 422, 'You cannot report your own content.');
        } else {
            abort_if($thread->user_id === $request->user()->id, 422, 'You cannot report your own content.');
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
        abort_unless($report->wasRecentlyCreated, 422, 'An open report already exists for this content.');
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReport::class, 'subject_id' => (string) $report->id,
            'event' => 'CREATE', 'description' => 'Reported discussion content: '.$thread->title,
            'old_values' => null, 'new_values' => [
                'discussion_id' => $thread->id, 'target_type' => $targetType,
                'target_id' => $targetId, 'reason' => $data['reason'], 'details' => $data['details'] ?? null,
            ],
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        DiscussionReportNotifier::notifyModerators($organization->id, $courseModel->id, $report->id, $request->user()->id, $courseModel->title);

        return response()->json(['success' => true, 'message' => 'Report submitted.', 'data' => $report->only(['id', 'status', 'reason', 'target_type', 'created_at'])], 201);
    }

    public function review(Request $request, int $courseId, int $reportId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($courseId);
        abort_unless($this->canModerate($request, $organization->id, $course->id), 403);
        $report = CourseDiscussionReport::where('organization_id', $organization->id)
            ->whereHas('discussion', fn ($query) => $query->where('course_id', $course->id))->findOrFail($reportId);
        $data = $request->validate([
            'status' => ['required', 'in:REVIEWED,RESOLVED,REJECTED'],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $oldValues = $report->only(['status', 'resolution_note', 'reviewer_id', 'reviewed_at']);
        $report->update([...$data, 'reviewer_id' => $request->user()->id, 'reviewed_at' => now(), 'open_report_key' => null]);
        ActivityLog::create([
            'organization_id' => $organization->id, 'actor_id' => $request->user()->id,
            'subject_type' => CourseDiscussionReport::class, 'subject_id' => (string) $report->id,
            'event' => 'UPDATE', 'description' => 'Reviewed discussion report #'.$report->id,
            'old_values' => $oldValues, 'new_values' => $report->only(['status', 'resolution_note', 'reviewer_id', 'reviewed_at']),
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'url' => $request->fullUrl(),
        ]);

        return response()->json(['success' => true, 'message' => 'Report reviewed.', 'data' => $report->fresh()]);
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