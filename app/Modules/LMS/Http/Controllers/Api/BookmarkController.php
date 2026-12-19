<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        $bookmarks = Bookmark::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->with(['course:id,title,slug,description,status,visibility', 'lesson:id,course_id,title,slug,type,status', 'lesson.course:id,title,slug'])
            ->latest('id')->paginate(20);

        return response()->json(['success' => true, 'data' => $bookmarks]);
    }

    public function storeCourse(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);

        $course = Course::where('organization_id', $organization->id)
            ->where('status', 'PUBLISHED')->findOrFail($courseId);

        abort_unless($course->visibility === 'PUBLIC' || $this->isEnrolled($request, $organization->id, $course->id), 403);

        $bookmark = Bookmark::firstOrCreate([
            'organization_id' => $organization->id,
            'user_id' => $request->user()->id,
            'course_id' => $course->id,
        ]);

        return response()->json(['success' => true, 'message' => 'Course bookmarked.', 'data' => $bookmark], $bookmark->wasRecentlyCreated ? 201 : 200);
    }

    public function destroyCourse(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        Bookmark::where('organization_id', $organization->id)->where('user_id', $request->user()->id)
            ->where('course_id', $courseId)->delete();

        return response()->json(['success' => true, 'message' => 'Course bookmark removed.']);
    }

    public function storeLesson(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);

        $course = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($courseId);
        $lesson = Lesson::where('course_id', $course->id)->where('status', 'PUBLISHED')->findOrFail($lessonId);
        $allowed = $lesson->is_preview && $course->visibility === 'PUBLIC'
            || $this->isEnrolled($request, $organization->id, $course->id);
        abort_unless($allowed, 403);

        $bookmark = Bookmark::firstOrCreate([
            'organization_id' => $organization->id,
            'user_id' => $request->user()->id,
            'lesson_id' => $lesson->id,
        ]);

        return response()->json(['success' => true, 'message' => 'Lesson bookmarked.', 'data' => $bookmark], $bookmark->wasRecentlyCreated ? 201 : 200);
    }

    public function destroyLesson(Request $request, int $courseId, int $lessonId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        $lesson = Lesson::whereHas('course', fn ($query) => $query->where('organization_id', $organization->id))
            ->where('course_id', $courseId)->findOrFail($lessonId);

        Bookmark::where('organization_id', $organization->id)->where('user_id', $request->user()->id)
            ->where('lesson_id', $lesson->id)->delete();

        return response()->json(['success' => true, 'message' => 'Lesson bookmark removed.']);
    }

    private function ensureStudent(Request $request, int $organizationId): void
    {
        abort_unless($request->user()->hasOrganizationRole($organizationId, ['STUDENT']), 403);
    }

    private function isEnrolled(Request $request, int $organizationId, int $courseId): bool
    {
        return CourseEnrollment::where('organization_id', $organizationId)->where('course_id', $courseId)
            ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists();
    }
}
