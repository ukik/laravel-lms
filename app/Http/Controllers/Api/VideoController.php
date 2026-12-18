<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\VideoAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $manager = $request->user()->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->wherePivotIn('role', ['OWNER', 'ADMIN', 'TEACHER'])
            ->exists();

        $enrolled = CourseEnrollment::where('organization_id', $organization->id)
            ->where('course_id', $course->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['ACTIVE', 'COMPLETED'])
            ->exists();

        if (!$manager && !$enrolled && !$lesson->is_preview) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $asset = VideoAsset::where('organization_id', $organization->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();

        $expiresAt = now()->addHours(2);
        return response()->json([
            'success' => true,
            'data' => [
                'stream_url' => URL::temporarySignedRoute(
                    'videos.stream',
                    $expiresAt,
                    ['videoAsset' => $asset->id]
                ),
                'expires_at' => $expiresAt->toISOString(),
            ],
        ]);
    }
    public function streamSigned(int $videoAsset): BinaryFileResponse|JsonResponse
    {
        $asset = VideoAsset::findOrFail($videoAsset);
        $disk = Storage::disk($asset->disk);

        if (!$disk->exists($asset->path)) {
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
