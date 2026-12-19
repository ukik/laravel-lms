<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attachment;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\Organization;
use App\Services\SubscriptionLimitService;
use App\Models\TeacherAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function storeLesson(Request $request, SubscriptionLimitService $limits, int $courseId, int $lessonId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)->findOrFail($courseId);
        $lesson = Lesson::where('course_id', $course->id)->findOrFail($lessonId);
        $this->authorize('update', $course);
        return $this->store($request, $lesson, $organization->id, $limits);
    }

    public function storeSubmission(Request $request, SubscriptionLimitService $limits, int $assignmentId, int $submissionId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $assignment = Assignment::where('organization_id', $organization->id)->findOrFail($assignmentId);
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->findOrFail($submissionId);

        if ((int) $submission->user_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'You can only attach files to your own submission.'], 403);
        }

        if ($assignment->status !== 'PUBLISHED' || ($assignment->due_at && now()->gt($assignment->due_at)) || $submission->status === 'GRADED') {
            return response()->json(['success' => false, 'message' => 'This submission is no longer accepting attachment changes.'], 422);
        }

        return $this->store($request, $submission, $organization->id, $limits);
    }

    private function store(Request $request, $parent, int $organizationId, SubscriptionLimitService $limits): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,jpg,jpeg,png,webp'],
        ]);

        $file = $data['file'];
        $name = Str::uuid()->toString() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('organizations/' . $organizationId . '/attachments', $name, 'local');
        if (! $path) {
            throw new \RuntimeException('Unable to store the uploaded attachment.');
        }

        try {
            $attachment = DB::transaction(function () use ($parent, $organizationId, $request, $file, $path, $limits) {
                $organization = Organization::whereKey($organizationId)->lockForUpdate()->firstOrFail();
                $limits->ensureCanUploadAttachment($organization, (int) $file->getSize());

                return $parent->attachments()->create([
                    'organization_id' => $organizationId,
                    'uploaded_by' => $request->user()->id,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json(['success' => true, 'data' => $attachment], 201);
    }

    public function download(Request $request, int $attachmentId): StreamedResponse|JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $attachment = Attachment::where('organization_id', $organization->id)->findOrFail($attachmentId);
        $parent = $attachment->attachable;

        if ($parent instanceof Lesson) {
            $course = $parent->course;
            $enrolled = CourseEnrollment::where('organization_id', $organization->id)
                ->where('course_id', $course->id)
                ->where('user_id', $request->user()->id)
                ->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
            $manager = $this->isCourseManager($request, $organization->id, $course);
            $publishedForLearners = $course->status === 'PUBLISHED' && $parent->status === 'PUBLISHED';
            if (!$manager && !(($enrolled || $parent->is_preview) && $publishedForLearners)) {
                return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
            }
        } elseif ($parent instanceof AssignmentSubmission) {
            $manager = $this->isCourseManager($request, $organization->id, $parent->assignment->course);
            if (!$manager && (int) $parent->user_id !== (int) $request->user()->id) {
                return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Unsupported attachment resource.'], 404);
        }

        if (!Storage::disk($attachment->disk)->exists($attachment->path)) {
            return response()->json(['success' => false, 'message' => 'File not found.'], 404);
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, int $attachmentId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $attachment = Attachment::where('organization_id', $organization->id)->findOrFail($attachmentId);
        $parent = $attachment->attachable;
        $manager = $this->isCourseManager($request, $organization->id, $parent instanceof Lesson ? $parent->course : ($parent instanceof AssignmentSubmission ? $parent->assignment->course : null), 'course.manage');
        $ownerCanDelete = $parent instanceof AssignmentSubmission
            && (int) $parent->user_id === (int) $request->user()->id;

        if ($ownerCanDelete) {
            $assignment = $parent->assignment;
            abort_if($assignment->status !== 'PUBLISHED' || ($assignment->due_at && now()->gt($assignment->due_at)) || $parent->status === 'GRADED',
                422, 'This submission is no longer accepting attachment changes.');
        }

        if (!$manager && !$ownerCanDelete) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $disk = $attachment->disk;
        $path = $attachment->path;

        DB::transaction(function () use ($attachment): void {
            $attachment->delete();
        });

        // Remove the physical file only after the metadata deletion commits.
        Storage::disk($disk)->delete($path);

        return response()->json(['success' => true, 'message' => 'Attachment deleted.']);
    }

    private function isCourseManager(Request $request, int $organizationId, ?Course $course = null, string $permission = 'course.view'): bool
    {
        if (! $request->user()->hasOrganizationPermission($organizationId, $permission)) {
            return false;
        }

        if ($request->user()->hasOrganizationRole($organizationId, ['TEACHER'])) {
            return $course !== null
                && $course->teacher_assignment_id !== null
                && TeacherAssignment::whereKey($course->teacher_assignment_id)
                    ->where('organization_id', $organizationId)
                    ->where('teacher_id', $request->user()->id)
                    ->where('status', 'ACTIVE')
                    ->exists();
        }

        return true;
}
}
