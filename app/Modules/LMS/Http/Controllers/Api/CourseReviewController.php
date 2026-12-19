<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseReview;
use App\Support\LearningActivityLogger;
use App\Notifications\LearningActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseReviewController extends Controller
{
    public function index(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        $this->authorizeView($request, $organization->id, $course->id);

        $reviews = CourseReview::where('organization_id', $organization->id)
            ->where('course_id', $course->id)->with(['user:id,name', 'responder:id,name'])
            ->latest('id')->paginate(20);

        return response()->json(['success' => true, 'data' => [
            'average_rating' => round((float) CourseReview::where('organization_id', $organization->id)->where('course_id', $course->id)->avg('rating'), 2),
            'reviews_count' => CourseReview::where('organization_id', $organization->id)->where('course_id', $course->id)->count(),
            'reviews' => $reviews,
        ]]);
    }

    public function store(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = $this->course($organization->id, $courseId);
        abort_unless($this->canReview($request, $organization->id, $course->id), 403, 'Selesaikan minimal satu materi sebelum memberikan review.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        $review = CourseReview::updateOrCreate([
            'organization_id' => $organization->id, 'course_id' => $course->id, 'user_id' => $request->user()->id,
        ], [
            ...$data,
            'teacher_response' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);
        LearningActivityLogger::record($request, $organization->id, $review, $review->wasRecentlyCreated ? 'CREATE' : 'UPDATE', 'Saved course review #'.$course->id, null, $review->only(['course_id', 'rating', 'review']));

        return response()->json(['success' => true, 'message' => 'Review berhasil disimpan.', 'data' => $review->load('user:id,name')], $review->wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request, int $reviewId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $review = CourseReview::where('organization_id', $organization->id)->where('user_id', $request->user()->id)->findOrFail($reviewId);
        abort_unless($this->canReview($request, $organization->id, $review->course_id), 403);
        $data = $request->validate([
            'rating' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'review' => ['sometimes', 'required', 'string', 'min:5', 'max:5000'],
        ]);
        $oldValues = $review->only(['rating', 'review']);
        $review->update([
            ...$data,
            'teacher_response' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);
        LearningActivityLogger::record($request, $organization->id, $review, 'UPDATE', 'Updated course review #'.$review->id, $oldValues, $review->only(['rating', 'review']));

        return response()->json(['success' => true, 'message' => 'Review berhasil diperbarui.', 'data' => $review->fresh()]);
    }

    public function destroy(Request $request, int $reviewId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $review = CourseReview::where('organization_id', $organization->id)->where('user_id', $request->user()->id)->findOrFail($reviewId);
        LearningActivityLogger::record($request, $organization->id, $review, 'DELETE', 'Deleted course review #'.$review->id, $review->only(['course_id', 'rating', 'review']), null);
        $review->delete();

        return response()->json(['success' => true, 'message' => 'Review berhasil dihapus.']);
    }

    public function respond(Request $request, int $reviewId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $review = CourseReview::where('organization_id', $organization->id)->findOrFail($reviewId);
        abort_unless($this->canRespond($request, $organization->id, $review->course_id), 403);
        $data = $request->validate(['teacher_response' => ['required', 'string', 'min:2', 'max:3000']]);
        $oldValues = $review->only(['teacher_response', 'responded_by', 'responded_at']);
        $review->update(['teacher_response' => $data['teacher_response'], 'responded_by' => $request->user()->id, 'responded_at' => now()]);
        LearningActivityLogger::record($request, $organization->id, $review, 'UPDATE', 'Responded to course review #'.$review->id, $oldValues, $review->only(['teacher_response', 'responded_by', 'responded_at']));
        if ($review->user_id !== $request->user()->id) {
            $review->user->notify(new LearningActivityNotification(
                $organization->id, 'course_review_response', 'Your course review received a response',
                $request->user()->name.' responded to your course review.',
                '/my-courses/'.$review->course_id.'#course-reviews',
                ['course_id' => $review->course_id, 'review_id' => $review->id]
            ));
        }

        return response()->json(['success' => true, 'message' => 'Tanggapan berhasil dikirim.', 'data' => $review->fresh()->load('responder:id,name')]);
    }

    private function course(int $organizationId, int $courseId): Course
    {
        return Course::where('organization_id', $organizationId)->where('status', 'PUBLISHED')->findOrFail($courseId);
    }

    private function canReview(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['STUDENT'])
            && CourseEnrollment::where('organization_id', $organizationId)->where('course_id', $courseId)
                ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])
                ->whereHas('lessonProgress', fn ($query) => $query->whereNotNull('completed_at')
                    ->whereHas('lesson', fn ($lesson) => $lesson->where('course_id', $courseId)->where('status', 'PUBLISHED')))
                ->exists();
    }

    private function canRespond(Request $request, int $organizationId, int $courseId): bool
    {
        return $request->user()->hasOrganizationRole($organizationId, ['OWNER', 'ADMIN'])
            || ($request->user()->hasOrganizationRole($organizationId, ['TEACHER'])
                && Course::where('organization_id', $organizationId)->whereKey($courseId)
                    ->whereHas('teacherAssignment', fn ($query) => $query->where('teacher_id', $request->user()->id)
                        ->where('organization_id', $organizationId)->where('status', 'ACTIVE'))->exists());
    }

    private function authorizeView(Request $request, int $organizationId, int $courseId): void
    {
        abort_unless($this->canReview($request, $organizationId, $courseId)
            || $this->canRespond($request, $organizationId, $courseId)
            || CourseEnrollment::where('organization_id', $organizationId)->where('course_id', $courseId)
                ->where('user_id', $request->user()->id)->whereIn('status', ['ACTIVE', 'COMPLETED'])->exists(), 403);
    }
}
