<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\Organization;
use App\Modules\Billing\Services\OrganizationSubscriptionResolver;
use App\Modules\Billing\Services\SubscriptionEntitlementService;
use App\Services\SubscriptionLimitService;
use App\Models\VideoAsset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VideoController extends Controller
{
    public function upload(Request $request, SubscriptionLimitService $limits, int $courseId, int $lessonId): JsonResponse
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
        $oldAsset = null;
        $asset = null;
        $path = $file->storeAs('organizations/' . $organization->id . '/videos', $name, 'local');
        if (! $path) {
            throw new \RuntimeException('Unable to store the uploaded video.');
        }

        try {
            DB::transaction(function () use ($organization, $lesson, $request, $file, $path, $data, $limits, &$asset, &$oldAsset): void {
                $lockedOrganization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
                $oldAsset = VideoAsset::where('organization_id', $organization->id)
                    ->where('lesson_id', $lesson->id)->lockForUpdate()->first();
                $limits->ensureCanUploadVideo($lockedOrganization, (int) $file->getSize(), $oldAsset);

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
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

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
            && (! $request->user()->hasOrganizationRole($organization->id, ['TEACHER'])
                || Gate::allows('view', $course));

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

        $organization = Organization::whereKey($asset->organization_id)
            ->where('status', 'ACTIVE')
            ->first();

        if (! $organization) {
            return response()->json(['success' => false, 'message' => 'Organization is no longer active.'], 403);
        }

        $subscription = app(OrganizationSubscriptionResolver::class)->current($organization);

        if (! $subscription || ! $subscription->hasAccess()
            || ! app(SubscriptionEntitlementService::class)->featureEnabled($subscription, 'video_streaming')) {
            return response()->json(['success' => false, 'message' => 'Video streaming is not included in the active subscription.'], 403);
        }

        $role = \App\Modules\ACL\Models\Role::query()
            ->whereKey($membership->role_id)
            ->where('organization_id', $asset->organization_id)
            ->where('scope', \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION)
            ->first();

        $hasCourseViewPermission = $role && DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $role->id)
            ->where('permissions.name', 'course.view')
            ->exists();

        $manager = $hasCourseViewPermission && (
            $role->name !== 'TEACHER'
            || ($lesson->course->teacher_assignment_id !== null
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
