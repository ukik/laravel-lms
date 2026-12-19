<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseReview;
use App\Models\Bookmark;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;

class StudentLearningController extends Controller
{
    private function organization(Request $request)
    {
        return $request->attributes->get('activeOrganization');
    }

    public function catalog(Request $request)
    {
        $organization = $this->organization($request);
        $courses = Course::where('organization_id', $organization->id)
            ->where('status', 'PUBLISHED')
            ->where('visibility', 'PUBLIC')
            ->withCount(['lessons' => fn ($query) => $query->where('status', 'PUBLISHED'), 'reviews' => fn ($query) => $query->where('organization_id', $organization->id)])
            ->withAvg(['reviews' => fn ($query) => $query->where('organization_id', $organization->id)], 'rating')
            ->latest('id')->paginate(15);

        $enrolledIds = CourseEnrollment::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['ACTIVE', 'COMPLETED'])
            ->pluck('course_id')->all();

        $bookmarkIds = Bookmark::where('organization_id', $organization->id)->where('user_id', $request->user()->id)->whereNotNull('course_id')->pluck('course_id')->all();
        $isStudent = $request->user()->hasOrganizationRole($organization->id, ['STUDENT']);

        return view('lms.student-learning.catalog', compact('courses', 'enrolledIds', 'bookmarkIds', 'isStudent'));
    }

    public function enroll(Request $request, int $course)
    {
        $organization = $this->organization($request);
        $course = Course::where('organization_id', $organization->id)
            ->where('status', 'PUBLISHED')->where('visibility', 'PUBLIC')->findOrFail($course);

        abort_unless($request->user()->hasOrganizationRole($organization->id, ['STUDENT']), 403);
        abort_if((float) $course->price > 0, 402, 'Kursus berbayar harus melalui proses pembayaran.');

        CourseEnrollment::firstOrCreate(
            ['course_id' => $course->id, 'user_id' => $request->user()->id],
            ['organization_id' => $organization->id, 'status' => 'ACTIVE', 'enrolled_at' => now()]
        );

        return redirect()->route('web.student-learning.courses')->with('success', 'Pendaftaran kursus berhasil.');
    }

    public function courses(Request $request)
    {
        $organization = $this->organization($request);
        $enrollments = CourseEnrollment::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['ACTIVE', 'COMPLETED'])
            ->with(['course' => fn ($query) => $query->withCount('lessons')])
            ->latest('id')->paginate(15);

        return view('lms.student-learning.courses', compact('enrollments'));
    }

    public function show(Request $request, int $course)
    {
        $organization = $this->organization($request);
        $enrollment = CourseEnrollment::where('organization_id', $organization->id)
            ->where('course_id', $course)->where('user_id', $request->user()->id)
            ->whereIn('status', ['ACTIVE', 'COMPLETED'])->with('course')->firstOrFail();

        $lessons = Lesson::where('course_id', $course)->where('status', 'PUBLISHED')->with(['videoAsset', 'attachments'])
            ->withCount(['reactions' => fn ($query) => $query->where('organization_id', $organization->id)])
            ->withExists(['reactions as reacted_by_me' => fn ($query) => $query->where('organization_id', $organization->id)->where('user_id', $request->user()->id)])
            ->orderBy('position')->get();
        $progress = LessonProgress::where('course_enrollment_id', $enrollment->id)->get()->keyBy('lesson_id');
        $bookmarkIds = Bookmark::where('organization_id', $organization->id)->where('user_id', $request->user()->id)->whereNotNull('lesson_id')->pluck('lesson_id')->all();

        $reviews = CourseReview::where('organization_id', $organization->id)->where('course_id', $course)
            ->with(['user:id,name', 'responder:id,name'])->latest('id')->paginate(10);
        $ownReview = CourseReview::where('organization_id', $organization->id)->where('course_id', $course)
            ->where('user_id', $request->user()->id)->first();
        $canReview = $request->user()->hasOrganizationRole($organization->id, ['STUDENT'])
            && $enrollment->lessonProgress()->whereNotNull('completed_at')
                ->whereHas('lesson', fn ($query) => $query->where('course_id', $course)->where('status', 'PUBLISHED'))->exists();
        $canRespond = $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN'])
            || ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])
                && Course::where('organization_id', $organization->id)->whereKey($course)
                    ->whereHas('teacherAssignment', fn ($query) => $query->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE'))->exists());
        $averageRating = round((float) CourseReview::where('organization_id', $organization->id)->where('course_id', $course)->avg('rating'), 2);
        $reviewsCount = CourseReview::where('organization_id', $organization->id)->where('course_id', $course)->count();

        return view('lms.student-learning.show', compact('enrollment', 'lessons', 'progress', 'bookmarkIds', 'reviews', 'ownReview', 'canReview', 'canRespond', 'averageRating', 'reviewsCount'));
    }

    public function progress(Request $request, int $course, int $lesson)
    {
        $organization = $this->organization($request);
        $enrollment = CourseEnrollment::where('organization_id', $organization->id)
            ->where('course_id', $course)->where('user_id', $request->user()->id)
            ->where('status', 'ACTIVE')->firstOrFail();

        $lesson = Lesson::where('course_id', $course)->where('status', 'PUBLISHED')->findOrFail($lesson);
        $data = $request->validate([
            'last_position_seconds' => array_filter(['sometimes', 'integer', 'min:0', $lesson->duration_seconds !== null ? 'max:'.$lesson->duration_seconds : null]),
            'completed' => ['sometimes', 'boolean'],
        ]);

        $progress = LessonProgress::firstOrNew(['course_enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id]);
        if (array_key_exists('last_position_seconds', $data)) $progress->last_position_seconds = $data['last_position_seconds'];
        if (filter_var($data['completed'] ?? false, FILTER_VALIDATE_BOOLEAN)) $progress->completed_at = now();
        $progress->save();

        $total = Lesson::where('course_id', $course)->where('status', 'PUBLISHED')->count();
        $done = LessonProgress::where('course_enrollment_id', $enrollment->id)->whereNotNull('completed_at')
            ->whereHas('lesson', fn ($query) => $query->where('status', 'PUBLISHED'))->count();

        if ($total > 0 && $done >= $total) $enrollment->update(['status' => 'COMPLETED', 'completed_at' => now()]);

        return back()->with('success', 'Progres pembelajaran berhasil disimpan.');
    }
}
