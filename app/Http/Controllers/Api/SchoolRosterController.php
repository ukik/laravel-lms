<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\TeacherAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolRosterController extends Controller
{
    private function model(string $resource): string
    {
        return match ($resource) {
            'teacher-assignments' => TeacherAssignment::class,
            'student-enrollments' => StudentEnrollment::class,
            'student-guardians' => StudentGuardian::class,
        };
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $query = $model::where('organization_id', $organization->id);

        $relations = match ($resource) {
            'teacher-assignments' => [
                'academicYear:id,name',
                'academicTerm:id,name',
                'teacher:id,name,email',
                'subject:id,name,code',
                'classroom:id,name,code',
            ],
            'student-enrollments' => [
                'academicYear:id,name',
                'student:id,name,email',
                'classroom:id,name,code',
            ],
            'student-guardians' => [
                'student:id,name,email',
                'guardian:id,name,email',
            ],
        };

        return response()->json([
            'success' => true,
            'data' => $query->with($relations)->latest('id')->get(),
        ]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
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
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);
        $record->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data deleted successfully.',
        ]);
    }

    private function rules(
        Request $request,
        string $resource,
        int $organizationId,
        ?Model $record = null
    ): array {
        $required = $record ? 'sometimes|required' : 'required';
        $activeMember = fn (string $role) => Rule::exists('organization_user', 'user_id')
            ->where('organization_id', $organizationId)
            ->where('role', $role)
            ->where('status', 'ACTIVE');

        $rules = [
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ];

        if ($resource === 'teacher-assignments') {
            $rules += [
                'academic_year_id' => [
                    $required, 'integer',
                    Rule::exists('academic_years', 'id')->where('organization_id', $organizationId),
                ],
                'academic_term_id' => [
                    'sometimes', 'nullable', 'integer',
                    Rule::exists('academic_terms', 'id')
                        ->where('academic_year_id', $request->input('academic_year_id', $record?->academic_year_id)),
                ],
                'teacher_id' => [$required, 'integer', $activeMember('TEACHER')],
                'subject_id' => [
                    $required, 'integer',
                    Rule::exists('subjects', 'id')->where('organization_id', $organizationId),
                ],
                'classroom_id' => [
                    $required, 'integer',
                    Rule::exists('classrooms', 'id')->where('organization_id', $organizationId),
                ],
            ];
        }

        if ($resource === 'student-enrollments') {
            $rules += [
                'academic_year_id' => [
                    $required, 'integer',
                    Rule::exists('academic_years', 'id')->where('organization_id', $organizationId),
                ],
                'student_id' => [$required, 'integer', $activeMember('STUDENT')],
                'classroom_id' => [
                    $required, 'integer',
                    Rule::exists('classrooms', 'id')->where('organization_id', $organizationId),
                ],
                'enrolled_at' => ['sometimes', 'nullable', 'date'],
            ];
        }

        if ($resource === 'student-guardians') {
            $rules += [
                'student_id' => [$required, 'integer', $activeMember('STUDENT')],
                'guardian_id' => [
                    $required, 'integer', $activeMember('PARENT'),
                    Rule::notIn([$request->input('student_id', $record?->student_id)]),
                ],
                'relationship' => [$record ? 'sometimes' : 'sometimes', 'string', 'max:40'],
                'is_primary' => ['sometimes', 'boolean'],
            ];
        }

        return $rules;
    }
}
