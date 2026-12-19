<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Organization;
use App\Models\TeacherAssignment;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');

        $courses = Course::where('organization_id', $organization->id)
            ->when($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), fn ($query) => $query
                ->whereHas('teacherAssignment', fn ($assignment) => $assignment
                    ->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE')))
            ->withCount('lessons')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('lms.courses.index', compact('courses', 'organization'));
    }

    public function create(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $isManager = ! $request->user()->hasOrganizationRole($organization->id, ['TEACHER']);
        $assignments = TeacherAssignment::where('organization_id', $organization->id)
            ->where('status', 'ACTIVE')
            ->when(! $isManager, fn ($query) => $query->where('teacher_id', $request->user()->id))
            ->with(['teacher:id,name', 'classroom:id,name,code', 'subject:id,name,code', 'academicYear:id,name', 'academicTerm:id,name'])
            ->latest('id')->get();

        return view('lms.courses.create', compact('assignments', 'isManager'));
    }

    public function store(Request $request, SubscriptionLimitService $limits)
    {
        $organization = $request->attributes->get('activeOrganization');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', 'alpha_dash', Rule::unique('courses', 'slug')->where('organization_id', $organization->id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'visibility' => ['required', Rule::in(['PUBLIC', 'PRIVATE'])],
            'status' => ['required', Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED'])],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'teacher_assignment_id' => ['nullable', 'integer', Rule::exists('teacher_assignments', 'id')->where('organization_id', $organization->id)->where('status', 'ACTIVE')],
        ]);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if((float) ($data['price'] ?? 0) > 0 || isset($data['currency']), 403, 'Only OWNER and ADMIN can configure course pricing.');
        }

        $assignment = isset($data['teacher_assignment_id'])
            ? TeacherAssignment::where('organization_id', $organization->id)->findOrFail($data['teacher_assignment_id'])
            : null;

        $this->authorize('create', [Course::class, (int) $organization->id, $assignment]);

        $course = DB::transaction(function () use ($organization, $data, $request, $limits) {
            $lockedOrganization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $limits->ensureCanCreateCourse($lockedOrganization);

            $slug = $data['slug'] ?? Str::slug($data['title']);
            abort_if(Course::where('organization_id', $organization->id)->where('slug', $slug)->exists(), 422, 'Course slug is already in use.');

            return Course::create([
                ...$data,
                'slug' => $slug,
                'organization_id' => $organization->id,
                'created_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('web.courses.index')->with('success', 'Course created successfully.');
    }

    public function show(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)
            ->with(['lessons' => fn ($query) => $query->orderBy('position')])
            ->withCount('lessons')
            ->findOrFail($course);

        $this->authorize('view', $course);
        $reviews = CourseReview::where('organization_id', $organization->id)->where('course_id', $course->id)
            ->with(['user:id,name', 'responder:id,name'])->latest('id')->paginate(20);
        $averageRating = round((float) CourseReview::where('organization_id', $organization->id)->where('course_id', $course->id)->avg('rating'), 2);
        $reviewsCount = CourseReview::where('organization_id', $organization->id)->where('course_id', $course->id)->count();
        $canRespondToReviews = $request->user()->hasOrganizationRole($organization->id, ['OWNER', 'ADMIN'])
            || ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])
                && $course->teacherAssignment()->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE')->exists());

        return view('lms.courses.show', compact('course', 'reviews', 'averageRating', 'reviewsCount', 'canRespondToReviews'));
    }

    public function edit(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = Course::where('organization_id', $organization->id)->findOrFail($course);
        $this->authorize('update', $model);

        $isManager = ! $request->user()->hasOrganizationRole($organization->id, ['TEACHER']);
        $assignments = TeacherAssignment::where('organization_id', $organization->id)
            ->where(function ($query) use ($model, $isManager) {
                $query->where('status', 'ACTIVE');
                if ($isManager && $model->teacher_assignment_id) {
                    $query->orWhere('id', $model->teacher_assignment_id);
                }
            })
            ->when(! $isManager, fn ($query) => $query->where('teacher_id', $request->user()->id))
            ->with(['teacher:id,name', 'classroom:id,name,code', 'subject:id,name,code', 'academicYear:id,name', 'academicTerm:id,name'])
            ->latest('id')->get();

        return view('lms.courses.edit', compact('model', 'assignments', 'isManager') + ['course' => $model]);
    }

    public function update(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = Course::where('organization_id', $organization->id)->findOrFail($course);
        $this->authorize('update', $model);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'slug' => ['sometimes', 'required', 'string', 'max:190', 'alpha_dash', Rule::unique('courses', 'slug')->where('organization_id', $organization->id)->ignore($model->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'visibility' => ['sometimes', Rule::in(['PUBLIC', 'PRIVATE'])],
            'status' => ['sometimes', Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED'])],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'teacher_assignment_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('teacher_assignments', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organization->id)
                    ->where(fn ($scope) => $scope->where('status', 'ACTIVE')
                        ->orWhere('id', $model->teacher_assignment_id))),
            ],
        ]);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if(array_key_exists('price', $data) || array_key_exists('currency', $data), 403, 'Only OWNER and ADMIN can configure course pricing.');
        }

        if (isset($data['teacher_assignment_id'])) {
            $assignment = TeacherAssignment::where('organization_id', $organization->id)->findOrFail($data['teacher_assignment_id']);
            $this->authorize('create', [Course::class, (int) $organization->id, $assignment]);
        }

        $model->update($data);

        return redirect()->route('web.courses.show', $model->id)->with('success', 'Course updated successfully.');
    }

    public function destroy(Request $request, int $course)
    {
        $organization = $request->attributes->get('activeOrganization');
        $course = Course::where('organization_id', $organization->id)->findOrFail($course);

        $this->authorize('delete', $course);

        abort_if(
            $course->enrollments()->exists() || $course->lessons()->exists()
                || $course->assessments()->exists() || $course->assignments()->exists(),
            422,
            'Course cannot be deleted while it has learning records. Archive the course instead.'
        );

        $course->delete();

        return redirect()->route('web.courses.index')->with('success', 'Course deleted successfully.');
    }
}
