<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attachment;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\Organization;
use App\Services\SubscriptionLimitService;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
use App\Models\TeacherAssignment;
use App\Models\VideoAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CourseAssetController extends Controller
{
    private function organization(Request $request)
    {
        return $request->attributes->get('activeOrganization');
    }

    private function featureEnabled(Request $request, string $feature): bool
    {
        $subscription = $request->attributes->get('activeOrganizationSubscription');
        $subscription?->loadMissing(['plan', 'scheduledPlan']);

        if (!$subscription || !$subscription->hasAccess()) return false;

        return app(SubscriptionEntitlementService::class)->featureEnabled($subscription, $feature);
    }

    public function storeLessonAttachment(Request $request, SubscriptionLimitService $limits, int $course, int $lesson)
    {
        $org = $this->organization($request);
        $model = Course::where('organization_id', $org->id)->findOrFail($course);
        $this->authorize('update', $model);
        $lessonModel = Lesson::where('course_id', $model->id)->findOrFail($lesson);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,jpg,jpeg,png,webp']]);
        $file = $data['file'];
        $name = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs('organizations/'.$org->id.'/attachments', $name, 'local');
        if (! $path) {
            throw new \RuntimeException('Unable to store the uploaded attachment.');
        }
        try {
            DB::transaction(function () use ($lessonModel, $org, $request, $file, $path, $limits): void {
                $organization = Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
                $limits->ensureCanUploadAttachment($organization, (int) $file->getSize());
                $lessonModel->attachments()->create([
                    'organization_id' => $org->id, 'uploaded_by' => $request->user()->id,
                    'disk' => 'local', 'path' => $path, 'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(), 'size' => $file->getSize(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        return back()->with('success', 'Lampiran materi berhasil diunggah.');
    }

    public function storeSubmissionAttachment(Request $request, SubscriptionLimitService $limits, int $assignment, int $submission)
    {
        $org = $this->organization($request);
        $assignmentModel = Assignment::where('organization_id', $org->id)->findOrFail($assignment);
        $submissionModel = AssignmentSubmission::where('assignment_id', $assignmentModel->id)->findOrFail($submission);
        abort_unless((int) $submissionModel->user_id === (int) $request->user()->id, 403);
        abort_if($assignmentModel->status !== 'PUBLISHED', 422, 'Assignment is not accepting submissions.');
        abort_if($assignmentModel->due_at && now()->gt($assignmentModel->due_at), 422, 'Assignment deadline has passed.');
        abort_if($submissionModel->status === 'GRADED', 422, 'A graded submission cannot be changed.');

        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,jpg,jpeg,png,webp']]);
        $file = $data['file'];
        $path = $file->storeAs('organizations/'.$org->id.'/attachments', Str::uuid().'.'.$file->getClientOriginalExtension(), 'local');
        if (! $path) {
            throw new \RuntimeException('Unable to store the uploaded attachment.');
        }
        try {
            DB::transaction(function () use ($submissionModel, $org, $request, $file, $path, $limits): void {
                $organization = Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
                $limits->ensureCanUploadAttachment($organization, (int) $file->getSize());
                $submissionModel->attachments()->create([
                    'organization_id' => $org->id, 'uploaded_by' => $request->user()->id,
                    'disk' => 'local', 'path' => $path, 'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(), 'size' => $file->getSize(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        return back()->with('success', 'Lampiran tugas berhasil diunggah.');
    }

    public function download(Request $request, int $attachment)
    {
        $org = $this->organization($request);
        $item = Attachment::where('organization_id', $org->id)->findOrFail($attachment);
        $parent = $item->attachable;
        $manager = false;

        if ($parent instanceof Lesson) {
            $course = $parent->course;
            $enrolled = CourseEnrollment::where('organization_id', $org->id)->where('course_id', $course->id)
                ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
            $manager = $this->isCourseManager($request, $org->id, $course, 'course.view');
            $publishedForLearners = $course->status === 'PUBLISHED' && $parent->status === 'PUBLISHED';
            abort_unless($manager || (($enrolled || $parent->is_preview) && $publishedForLearners), 403);
        } elseif ($parent instanceof AssignmentSubmission) {
            $manager = $this->isCourseManager($request, $org->id, $parent->assignment->course, 'course.view');
            abort_unless($manager || (int) $parent->user_id === (int) $request->user()->id, 403);
        } else {
            abort(404);
        }

        abort_unless(Storage::disk($item->disk)->exists($item->path), 404);
        return Storage::disk($item->disk)->download($item->path, $item->original_name);
    }

    public function destroyAttachment(Request $request, int $attachment)
    {
        $org = $this->organization($request);
        $item = Attachment::where('organization_id', $org->id)->findOrFail($attachment);
        $parent = $item->attachable;
        $course = $parent instanceof Lesson ? $parent->course : ($parent instanceof AssignmentSubmission ? $parent->assignment->course : null);
        $manager = $course ? $this->isCourseManager($request, $org->id, $course, 'course.manage') : false;
        $owner = $parent instanceof AssignmentSubmission && (int) $parent->user_id === (int) $request->user()->id;
        if ($owner) {
            $assignment = $parent->assignment;
            abort_if($assignment->status !== 'PUBLISHED', 422, 'Assignment is not accepting changes.');
            abort_if($assignment->due_at && now()->gt($assignment->due_at), 422, 'Assignment deadline has passed.');
            abort_if($parent->status === 'GRADED', 422, 'A graded submission cannot be changed.');
        }
        abort_unless($manager || $owner, 403);
        $disk = $item->disk;
        $path = $item->path;

        DB::transaction(function () use ($item): void {
            $item->delete();
        });

        // Remove the physical file only after the metadata deletion commits.
        Storage::disk($disk)->delete($path);

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    public function uploadVideo(Request $request, SubscriptionLimitService $limits, int $course, int $lesson)
    {
        $org = $this->organization($request);
        abort_unless($this->featureEnabled($request, 'video_streaming'), 403, 'Video streaming tidak tersedia pada paket aktif.');
        $model = Course::where('organization_id', $org->id)->findOrFail($course);
        $this->authorize('update', $model);
        $lessonModel = Lesson::where('course_id', $model->id)->findOrFail($lesson);
        $data = $request->validate([
            'video' => ['required', 'file', 'max:1048576', 'mimes:mp4,webm'],
            'duration_seconds' => ['sometimes', 'integer', 'min:0'],
        ]);
        $file = $data['video'];
        $path = $file->storeAs('organizations/'.$org->id.'/videos', Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'local');
        if (! $path) {
            throw new \RuntimeException('Unable to store the uploaded video.');
        }
        $old = null;
        $asset = null;
        try {
            DB::transaction(function () use ($lessonModel, $org, $request, $file, $path, $data, $limits, &$asset, &$old): void {
                $organization = Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
                $old = VideoAsset::where('organization_id', $org->id)
                    ->where('lesson_id', $lessonModel->id)->lockForUpdate()->first();
                $limits->ensureCanUploadVideo($organization, (int) $file->getSize(), $old);
                $asset = VideoAsset::updateOrCreate(['lesson_id' => $lessonModel->id], [
                    'organization_id' => $org->id, 'uploaded_by' => $request->user()->id, 'disk' => 'local',
                    'path' => $path, 'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(), 'size' => $file->getSize(),
                ]);
                $lessonModel->update([
                    'video_provider' => 'OWN', 'video_id' => null, 'type' => 'VIDEO',
                    'duration_seconds' => $data['duration_seconds'] ?? $lessonModel->duration_seconds,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($old && $old->path !== $path) Storage::disk($old->disk)->delete($old->path);
        return back()->with('success', 'Video berhasil diunggah.');
    }

    public function destroyVideo(Request $request, int $course, int $lesson)
    {
        $org = $this->organization($request);
        $model = Course::where('organization_id', $org->id)->findOrFail($course);
        $this->authorize('update', $model);
        $lessonModel = Lesson::where('course_id', $model->id)->findOrFail($lesson);
        $asset = VideoAsset::where('organization_id', $org->id)->where('lesson_id', $lessonModel->id)->firstOrFail();

        $disk = $asset->disk;
        $path = $asset->path;

        DB::transaction(function () use ($asset, $lessonModel): void {
            $asset->delete();
            $lessonModel->update(['video_provider' => null, 'video_id' => null]);
        });

        // Remove the physical file only after both metadata updates commit.
        Storage::disk($disk)->delete($path);

        return back()->with('success', 'Video materi berhasil dihapus.');
    }

    public function playback(Request $request, int $course, int $lesson)
    {
        $org = $this->organization($request);
        abort_unless($this->featureEnabled($request, 'video_streaming'), 403, 'Video streaming tidak tersedia pada paket aktif.');
        $model = Course::where('organization_id', $org->id)->where('status', 'PUBLISHED')->findOrFail($course);
        $lessonModel = Lesson::where('course_id', $model->id)->where('status', 'PUBLISHED')->findOrFail($lesson);
        $manager = $this->isCourseManager($request, $org->id, $model, 'course.view');
        $enrolled = CourseEnrollment::where('organization_id', $org->id)->where('course_id', $model->id)
            ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
        abort_unless($manager || $enrolled || $lessonModel->is_preview, 403);
        $asset = VideoAsset::where('organization_id', $org->id)->where('lesson_id', $lessonModel->id)->firstOrFail();
        $url = URL::temporarySignedRoute('videos.stream', now()->addMinutes(30), [
            'videoAsset' => $asset->id, 'userId' => $request->user()->id,
        ]);
        return view('lms.student-learning.video', compact('model', 'lessonModel', 'asset', 'url'));
    }

    private function isCourseManager(Request $request, int $organizationId, Course $course, string $permission): bool
    {
        if (!$request->user()->hasOrganizationPermission($organizationId, $permission)) return false;
        if ($request->user()->hasOrganizationRole($organizationId, ['TEACHER'])) {
            return $course->teacher_assignment_id !== null
                && TeacherAssignment::whereKey($course->teacher_assignment_id)
                    ->where('organization_id', $organizationId)->where('teacher_id', $request->user()->id)
                    ->where('status', 'ACTIVE')->exists();
        }
        return true;
    }
}
