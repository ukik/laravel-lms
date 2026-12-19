<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);

        $bookmarks = Bookmark::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->with(['course:id,title,slug,description,status,visibility', 'lesson:id,course_id,title,slug,type,status', 'lesson.course:id,title,slug'])
            ->latest('id')->paginate(20);

        return view('lms.student-learning.bookmarks', compact('bookmarks'));
    }

    public function storeCourse(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        $courseModel = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($course);
        abort_unless($courseModel->visibility === 'PUBLIC' || $this->isEnrolled($request, $organization->id, $courseModel->id), 403);

        Bookmark::firstOrCreate([
            'organization_id' => $organization->id,
            'user_id' => $request->user()->id,
            'course_id' => $courseModel->id,
        ]);

        return back()->with('success', 'Kursus berhasil disimpan ke bookmark.');
    }

    public function destroyCourse(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        Bookmark::where('organization_id', $organization->id)->where('user_id', $request->user()->id)
            ->where('course_id', $course)->delete();

        return back()->with('success', 'Bookmark kursus berhasil dihapus.');
    }

    public function storeLesson(Request $request, int $course, int $lesson)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        $courseModel = Course::where('organization_id', $organization->id)->where('status', 'PUBLISHED')->findOrFail($course);
        $lessonModel = Lesson::where('course_id', $courseModel->id)->where('status', 'PUBLISHED')->findOrFail($lesson);
        abort_unless(($lessonModel->is_preview && $courseModel->visibility === 'PUBLIC')
            || $this->isEnrolled($request, $organization->id, $courseModel->id), 403);

        Bookmark::firstOrCreate([
            'organization_id' => $organization->id,
            'user_id' => $request->user()->id,
            'lesson_id' => $lessonModel->id,
        ]);

        return back()->with('success', 'Materi berhasil disimpan ke bookmark.');
    }

    public function destroyLesson(Request $request, int $course, int $lesson)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureStudent($request, (int) $organization->id);
        $lessonModel = Lesson::whereHas('course', fn ($query) => $query->where('organization_id', $organization->id))
            ->where('course_id', $course)->findOrFail($lesson);

        Bookmark::where('organization_id', $organization->id)->where('user_id', $request->user()->id)
            ->where('lesson_id', $lessonModel->id)->delete();

        return back()->with('success', 'Bookmark materi berhasil dihapus.');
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
