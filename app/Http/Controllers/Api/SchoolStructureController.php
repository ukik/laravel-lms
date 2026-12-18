<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolStructureController extends Controller
{
    private function model(string $resource): string
    {
        return match ($resource) {
            'departments' => Department::class,
            'grade-levels' => GradeLevel::class,
            'classrooms' => Classroom::class,
            'subjects' => Subject::class,
        };
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);

        $query = $model::where('organization_id', $organization->id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            $assignments = TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $request->user()->id)
                ->where('status', 'ACTIVE')
                ->get(['classroom_id', 'subject_id']);

            $classroomIds = $assignments->pluck('classroom_id')->unique();
            $subjectIds = $assignments->pluck('subject_id')->unique();

            match ($resource) {
                'classrooms' => $query->whereIn('id', $classroomIds),
                'subjects' => $query->whereIn('id', $subjectIds),
                'grade-levels' => $query->whereIn('id', Classroom::whereIn('id', $classroomIds)->select('grade_level_id')),
                'departments' => $query->whereIn('id', Subject::whereIn('id', $subjectIds)->whereNotNull('department_id')->select('department_id')),
            };
        }

        if ($resource === 'classrooms') {
            $query->with('gradeLevel:id,name,code');
        } elseif ($resource === 'subjects') {
            $query->with('department:id,name,code');
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'School structure management is restricted to OWNER and ADMIN.');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'School structure management is restricted to OWNER and ADMIN.');
        $model = $this->model($resource);

        $data = $request->validate($this->rules($request, $resource, $organization->id));

        $record = $model::create([
            ...$data,
            'organization_id' => $organization->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data created successfully.',
            'data' => $record,
        ], 201);
    }

    public function update(Request $request, string $resource, int $id): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'School structure management is restricted to OWNER and ADMIN.');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'School structure management is restricted to OWNER and ADMIN.');
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);

        $data = $request->validate($this->rules($request, $resource, $organization->id, $record));

        $record->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data updated successfully.',
            'data' => $record->fresh(),
        ]);
    }

    public function destroy(Request $request, string $resource, int $id): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'School structure management is restricted to OWNER and ADMIN.');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'School structure management is restricted to OWNER and ADMIN.');
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);

        if ($record instanceof GradeLevel && $record->classrooms()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Grade level cannot be deleted while it has classrooms.',
            ], 422);
        }

        if ($record instanceof Department && $record->subjects()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Department cannot be deleted while it has subjects.',
            ], 422);
        }

        if ($record instanceof Classroom && (
            $record->studentEnrollments()->exists()
            || $record->teacherAssignments()->exists()
            || $record->attendanceSessions()->exists()
            || $record->announcements()->exists()
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Classroom cannot be deleted while it is referenced by school records.',
            ], 422);
        }

        if ($record instanceof Subject && $record->teacherAssignments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Subject cannot be deleted while it has teacher assignments.',
            ], 422);
        }

        $record->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data deleted successfully.',
        ]);
    }

    private function rules(Request $request, string $resource, int $organizationId, ?Model $record = null): array
    {
        $required = $record ? 'sometimes|required' : 'required';
        $codeUnique = Rule::unique($this->table($resource), 'code')
            ->where('organization_id', $organizationId);

        if ($record) {
            $codeUnique->ignore($record->getKey());
        }

        $rules = [
            'name' => [$required, 'string', 'max:120'],
            'code' => [$required, 'string', 'max:40', $codeUnique],
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ];

        if ($resource === 'departments') {
            $rules['description'] = ['sometimes', 'nullable', 'string', 'max:2000'];
        }

        if ($resource === 'grade-levels') {
            $sequenceUnique = Rule::unique('grade_levels', 'sequence')
                ->where('organization_id', $organizationId);

            if ($record) {
                $sequenceUnique->ignore($record->getKey());
            }

            $rules['sequence'] = [$required, 'integer', 'min:1', $sequenceUnique];
        }

        if ($resource === 'classrooms') {
            $rules['grade_level_id'] = [
                $required,
                'integer',
                Rule::exists('grade_levels', 'id')->where('organization_id', $organizationId),
            ];
            $rules['capacity'] = ['sometimes', 'nullable', 'integer', 'min:1'];
        }

        if ($resource === 'subjects') {
            $rules['department_id'] = [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where('organization_id', $organizationId),
            ];
            $rules['description'] = ['sometimes', 'nullable', 'string', 'max:2000'];
        }

        return $rules;
    }

    private function table(string $resource): string
    {
        return match ($resource) {
            'departments' => 'departments',
            'grade-levels' => 'grade_levels',
            'classrooms' => 'classrooms',
            'subjects' => 'subjects',
        };
    }
}
