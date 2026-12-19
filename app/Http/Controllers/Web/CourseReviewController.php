<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseReview;
use App\Notifications\LearningActivityNotification;
use Illuminate\Http\Request;

class CourseReviewController extends Controller
{
    public function store(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $courseModel = $this->course($organization->id, $course);
        abort_unless($this->canReview($request, $organization->id, $courseModel->id), 403, 'Selesaikan minimal satu materi sebelum memberikan review.');
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['required', 'string', 'min:5', 'max:5000'],
        ]);
        CourseReview::updateOrCreate([
            'organization_id' => $organization->id, 'course_id' => $courseModel->id, 'user_id' => $request->user()->id,
        ], [
            ...$data,
            'teacher_response' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);

        return back()->with('success', 'Review berhasil disimpan.');
    }

    public function update(Request $request, int $course, int $review)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = CourseReview::where('organization_id', $organization->id)->where('course_id', $course)
            ->where('user_id', $request->user()->id)->findOrFail($review);
        abort_unless($this->canReview($request, $organization->id, $course), 403);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['required', 'string', 'min:5', 'max:5000'],
        ]);
        $model->update([
            ...$data,
            'teacher_response' => null,
            'responded_by' => null,
            'responded_at' => null,
        ]);

        return back()->with('success', 'Review berhasil diperbarui.');
    }

    public function destroy(Request $request, int $course, int $review)
    {
        $organization = $request->attributes->get('activeOrganization');
        CourseReview::where('organization_id', $organization->id)->where('course_id', $course)
            ->where('user_id', $request->user()->id)->findOrFail($review)->delete();

        return back()->with('success', 'Review berhasil dihapus.');
    }

    public function respond(Request $request, int $course, int $review)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = CourseReview::where('organization_id', $organization->id)->where('course_id', $course)->findOrFail($review);
        abort_unless($this->canRespond($request, $organization->id, $course), 403);
        $data = $request->validate(['teacher_response' => ['required', 'string', 'min:2', 'max:3000']]);
        $model->update(['teacher_response' => $data['teacher_response'], 'responded_by' => $request->user()->id, 'responded_at' => now()]);
        if ($model->user_id !== $request->user()->id) {
            $model->user->notify(new LearningActivityNotification(
                $organization->id, 'course_review_response', 'Review kursus mendapat tanggapan',
                $request->user()->name.' menanggapi review kursus Anda.',
                route('web.student-learning.show', $course).'#course-reviews',
                ['course_id' => $course, 'review_id' => $model->id]
            ));
        }

        return back()->with('success', 'Tanggapan berhasil dikirim.');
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
}
