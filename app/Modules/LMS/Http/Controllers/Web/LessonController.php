<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LessonController extends Controller
{
    private function findCourse(Request $request, int $courseId): Course
    {
        $organization = $request->attributes->get('activeOrganization');

        return Course::where('organization_id', $organization->id)->findOrFail($courseId);
    }

    public function store(Request $request, int $courseId)
    {
        $course = $this->findCourse($request, $courseId);
        $this->authorize('update', $course);
        $data = $request->validate($this->rules($course));

        $course->lessons()->create($data);

        return redirect()->route('web.courses.show', $course->id)->with('success', 'Materi berhasil ditambahkan.');
    }

    public function update(Request $request, int $courseId, int $lessonId)
    {
        $course = $this->findCourse($request, $courseId);
        $this->authorize('update', $course);
        $lesson = $course->lessons()->findOrFail($lessonId);
        $lesson->update($request->validate($this->rules($course, $lesson)));

        return redirect()->route('web.courses.show', $course->id)->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroy(Request $request, int $courseId, int $lessonId)
    {
        $course = $this->findCourse($request, $courseId);
        $this->authorize('update', $course);
        $lesson = $course->lessons()->findOrFail($lessonId);

        abort_if($lesson->progress()->exists() || $lesson->attachments()->exists() || $lesson->videoAsset()->exists(),
            422, 'Materi tidak dapat dihapus karena sudah memiliki progres belajar atau file.');

        $lesson->delete();

        return redirect()->route('web.courses.show', $course->id)->with('success', 'Materi berhasil dihapus.');
    }

    private function rules(Course $course, ?Lesson $lesson = null): array
    {
        $slug = Rule::unique('lessons', 'slug')->where('course_id', $course->id);
        if ($lesson) {
            $slug->ignore($lesson->id);
        }

        return [
            'title' => [$lesson ? 'sometimes' : 'required', 'string', 'max:180'],
            'slug' => [$lesson ? 'sometimes' : 'required', 'string', 'max:190', 'alpha_dash', $slug],
            'type' => ['required', Rule::in(['VIDEO', 'ARTICLE', 'FILE', 'LIVE'])],
            'content' => ['sometimes', 'nullable', 'array'],
            'video_provider' => ['sometimes', 'nullable', Rule::in(['YOUTUBE', 'VIMEO', 'OWN'])],
            'video_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'duration_seconds' => ['sometimes', 'integer', 'min:0'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'is_preview' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['DRAFT', 'PUBLISHED'])],
        ];
    }
}
