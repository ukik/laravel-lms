<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\OrganizationSubscription;
use App\Models\VideoAsset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VideoController extends Controller
{
    public function upload(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)->findOrFail($courseId);
        $lesson = Lesson::where('course_id', $course->id)->findOrFail($lessonId);
        $this->authorize('update', $course);

        $data = $request->validate([
            'video' => ['required', 'file', 'max:1048576', 'mimes:mp4,webm'],
            'duration_seconds' => ['sometimes', 'integer', 'min:0'],
        ]);

        $file = $data['video'];
        $extension = strtolower($file->getClientOriginalExtension());
        $name = Str::uuid()->toString() . '.' . $extension;
        $path = $file->storeAs(
            'organizations/' . $organization->id . '/videos',
            $name,
            'local'
        );

        $oldAsset = $lesson->videoAsset;
        $asset = VideoAsset::updateOrCreate(
            ['lesson_id' => $lesson->id],
            [
                'organization_id' => $organization->id,
                'uploaded_by' => $request->user()->id,
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]
        );

        $lesson->update([
            'video_provider' => 'OWN',
            'video_id' => null,
            'type' => 'VIDEO',
            'duration_seconds' => $data['duration_seconds'] ?? $lesson->duration_seconds,
        ]);

        if ($oldAsset && $oldAsset->path !== $path) {
            Storage::disk($oldAsset->disk)->delete($oldAsset->path);
        }

        return response()->json([
            'success' => true,
            'message' => 'Video uploaded successfully.',
            'data' => [
                'id' => $asset->id,
                'lesson_id' => $lesson->id,
                'original_name' => $asset->original_name,
                'mime_type' => $asset->mime_type,
                'size' => $asset->size,
                'playback_endpoint' => url('/api/organization/courses/' . $course->id . '/lessons/' . $lesson->id . '/video'),
            ],
        ], 201);
    }

    public function stream(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)
            ->where('status', 'PUBLISHED')
            ->findOrFail($courseId);
        $lesson = Lesson::where('course_id', $course->id)
            ->where('status', 'PUBLISHED')
            ->findOrFail($lessonId);

        $manager = $request->user()->hasOrganizationPermission($organization->id, 'course.view')
            && ($request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN'])
            || ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])
                && Gate::allows('view', $course)));

        $enrolled = CourseEnrollment::where('organization_id', $organization->id)
            ->where('course_id', $course->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['ACTIVE', 'COMPLETED'])
            ->exists();

        if (! $manager && ! $enrolled && ! $lesson->is_preview) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $asset = VideoAsset::where('organization_id', $organization->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();

        $expiresAt = now()->addMinutes(30);

        return response()->json([
            'success' => true,
            'data' => [
                'stream_url' => URL::temporarySignedRoute(
                    'videos.stream',
                    $expiresAt,
                    ['videoAsset' => $asset->id, 'userId' => $request->user()->id]
                ),
                'expires_at' => $expiresAt->toISOString(),
            ],
        ]);
    }

    public function streamSigned(Request $request, int $videoAsset, int $userId): BinaryFileResponse|JsonResponse
    {
        $asset = VideoAsset::with('lesson')->findOrFail($videoAsset);
        $lesson = $asset->lesson;
        $course = Course::where('organization_id', $asset->organization_id)
            ->where('status', 'PUBLISHED')
            ->whereKey($lesson->course_id)
            ->first();

        if (! $course || $lesson->status !== 'PUBLISHED') {
            return response()->json(['success' => false, 'message' => 'Video access is no longer available.'], 403);
        }

        $membership = DB::table('organization_user')
            ->where('organization_id', $asset->organization_id)
            ->where('user_id', $userId)
            ->where('status', 'ACTIVE')
            ->first();

        if (! $membership) {
            return response()->json(['success' => false, 'message' => 'Organization membership is no longer active.'], 403);
        }

        $subscription = OrganizationSubscription::where('organization_id', $asset->organization_id)
            ->whereIn('status', ['ACTIVE', 'CANCELLED'])
            ->with(['plan', 'scheduledPlan'])
            ->latest('id')
            ->first();

        if (! $subscription || ! $subscription->hasAccess()) {
            return response()->json(['success' => false, 'message' => 'An active organization subscription is required.'], 403);
        }

        $plan = $subscription->scheduled_plan_id !== null
            && $subscription->change_effective_at !== null
            && $subscription->change_effective_at->lte(now())
                ? $subscription->scheduledPlan
                : $subscription->plan;

        $features = $plan?->features ?? [];
        $videoEnabled = is_array($features)
            && (($features['video_streaming'] ?? false) === true
                || in_array('video_streaming', $features, true));

        if (! $videoEnabled) {
            return response()->json(['success' => false, 'message' => 'Video streaming is not included in the active plan.'], 403);
        }

        $hasCourseViewPermission = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $membership->role_id)
            ->where('permissions.name', 'course.view')
            ->exists();

        $manager = $hasCourseViewPermission && (
            in_array($membership->role, ['OWNER', 'ADMIN'], true)
            || ($membership->role === 'TEACHER'
                && $lesson->course->teacher_assignment_id !== null
                && \App\Models\TeacherAssignment::whereKey($lesson->course->teacher_assignment_id)
                    ->where('organization_id', $asset->organization_id)
                    ->where('teacher_id', $userId)
                    ->where('status', 'ACTIVE')
                    ->exists())
        );
        $enrolled = CourseEnrollment::where('organization_id', $asset->organization_id)
            ->where('course_id', $course->id)
            ->where('user_id', $userId)
            ->whereIn('status', ['ACTIVE', 'COMPLETED'])
            ->exists();

        if (! $manager && ! $enrolled && ! $lesson->is_preview) {
            return response()->json(['success' => false, 'message' => 'Course enrollment is required.'], 403);
        }

        $disk = Storage::disk($asset->disk);

        if (! $disk->exists($asset->path)) {
            return response()->json(['success' => false, 'message' => 'Video file not found.'], 404);
        }

        return response()->file($disk->path($asset->path), [
            'Content-Type' => $asset->mime_type,
            'Content-Disposition' => 'inline; filename="' . addslashes($asset->original_name) . '"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
