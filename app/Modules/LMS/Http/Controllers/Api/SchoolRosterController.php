<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Modules\ACL\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            if ($resource === 'teacher-assignments') {
                $query->where('teacher_id', $request->user()->id);
            } elseif ($resource === 'student-enrollments') {
                $assignments = TeacherAssignment::where('organization_id', $organization->id)
                    ->where('teacher_id', $request->user()->id)
                    ->where('status', 'ACTIVE')
                    ->get(['classroom_id', 'academic_year_id']);

                if ($assignments->isEmpty()) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(function ($scope) use ($assignments): void {
                        foreach ($assignments as $assignment) {
                            $scope->orWhere(fn ($item) => $item
                                ->where('classroom_id', $assignment->classroom_id)
                                ->where('academic_year_id', $assignment->academic_year_id));
                        }
                    });
                }
            } else {
                abort(403, 'This roster resource is restricted to OWNER and ADMIN.');
            }
        }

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

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403, 'This roster resource is restricted to OWNER and ADMIN.');
            $this->assertTeacherEnrollmentScope($request, $organization->id, $data['classroom_id'], $data['academic_year_id']);
        }

        if ($resource === 'student-guardians') {
            $record = DB::transaction(function () use ($data, $organization) {
                if ($data['is_primary'] ?? false) {
                    User::whereKey($data['student_id'])->lockForUpdate()->firstOrFail();

                    StudentGuardian::where('organization_id', $organization->id)
                        ->where('student_id', $data['student_id'])
                        ->update(['is_primary' => false]);
                }

                return StudentGuardian::create([
                    ...$data,
                    'organization_id' => $organization->id,
                ]);
            });
        } else {
            $record = $model::create([
                ...$data,
                'organization_id' => $organization->id,
            ]);
        }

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

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403, 'This roster resource is restricted to OWNER and ADMIN.');
            $this->assertTeacherEnrollmentScope($request, $organization->id, $record->classroom_id, $record->academic_year_id);
        }

        // Validate the existing term against a newly selected academic year as well.
        if ($resource === 'teacher-assignments') {
            $request->merge([
                'academic_year_id' => $request->input('academic_year_id', $record->academic_year_id),
                'academic_term_id' => $request->input('academic_term_id', $record->academic_term_id),
                'teacher_id' => $request->input('teacher_id', $record->teacher_id),
                'subject_id' => $request->input('subject_id', $record->subject_id),
                'classroom_id' => $request->input('classroom_id', $record->classroom_id),
            ]);
        }

        if ($resource === 'student-enrollments') {
            $request->merge([
                'academic_year_id' => $request->input('academic_year_id', $record->academic_year_id),
                'student_id' => $request->input('student_id', $record->student_id),
                'classroom_id' => $request->input('classroom_id', $record->classroom_id),
            ]);
        }

        if ($resource === 'student-guardians') {
            $request->merge([
                'student_id' => $request->input('student_id', $record->student_id),
                'guardian_id' => $request->input('guardian_id', $record->guardian_id),
            ]);
        }

        $data = $request->validate($this->rules($request, $resource, $organization->id, $record));

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            $this->assertTeacherEnrollmentScope(
                $request,
                $organization->id,
                $data['classroom_id'] ?? $record->classroom_id,
                $data['academic_year_id'] ?? $record->academic_year_id
            );
        }

        if ($resource === 'student-guardians') {
            $record = DB::transaction(function () use ($data, $organization, $record) {
                $studentId = $data['student_id'] ?? $record->student_id;
                $isPrimary = $data['is_primary'] ?? $record->is_primary;

                if ($isPrimary) {
                    User::whereKey($studentId)->lockForUpdate()->firstOrFail();

                    StudentGuardian::where('organization_id', $organization->id)
                        ->where('student_id', $studentId)
                        ->where('id', '!=', $record->id)
                        ->update(['is_primary' => false]);
                }

                $record->update($data);

                return $record->fresh();
            });
        } else {
            $record->update($data);
            $record = $record->fresh();
        }

        return response()->json([
            'success' => true,
            'message' => 'Data updated successfully.',
            'data' => $record,
        ]);
    }

    public function destroy(Request $request, string $resource, int $id): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403, 'This roster resource is restricted to OWNER and ADMIN.');
            $this->assertTeacherEnrollmentScope($request, $organization->id, $record->classroom_id, $record->academic_year_id);
        }

        $record->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data deleted successfully.',
        ]);
    }

    private function assertTeacherEnrollmentScope(Request $request, int $organizationId, int $classroomId, int $academicYearId): void
    {
        abort_unless(
            TeacherAssignment::where('organization_id', $organizationId)
                ->where('teacher_id', $request->user()->id)
                ->where('classroom_id', $classroomId)
                ->where('academic_year_id', $academicYearId)
                ->where('status', 'ACTIVE')
                ->exists(),
            403,
            'Teachers can only manage student enrollments in their assigned classrooms and academic years.'
        );
    }

    private function rules(
        Request $request,
        string $resource,
        int $organizationId,
        ?Model $record = null
    ): array {
        $required = $record ? 'sometimes|required' : 'required';
        $activeMember = fn (string $role, ?int $existingUserId = null) => Rule::exists('organization_user', 'user_id')
            ->where(fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->whereIn('role_id', Role::query()
                    ->select('id')
                    ->where('scope', Role::SCOPE_ORGANIZATION)
                    ->where('organization_id', $organizationId)
                    ->where('name', $role))
                ->where(fn ($scope) => $scope->where('status', 'ACTIVE')
                    ->when($existingUserId, fn ($current) => $current->orWhere('user_id', $existingUserId))));

        $rules = [
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ];

        if ($resource === 'teacher-assignments') {
            $academicYearId = $request->input('academic_year_id', $record?->academic_year_id);
            $academicTermId = $request->input('academic_term_id', $record?->academic_term_id);

            $assignmentUnique = Rule::unique('teacher_assignments', 'classroom_id')
                ->where('organization_id', $organizationId)
                ->where('academic_year_id', $academicYearId)
                ->where('academic_term_id', $academicTermId)
                ->where('teacher_id', $request->input('teacher_id', $record?->teacher_id))
                ->where('subject_id', $request->input('subject_id', $record?->subject_id));

            if ($record) {
                $assignmentUnique->ignore($record->id);
            }

            $rules += [
                'academic_year_id' => [
                    $required, 'integer',
                    Rule::exists('academic_years', 'id')->where('organization_id', $organizationId),
                ],
                'academic_term_id' => [
                    'nullable', 'integer',
                    Rule::exists('academic_terms', 'id')
                        ->where('academic_year_id', $academicYearId),
                ],
                'teacher_id' => [$required, 'integer', $activeMember('TEACHER', $record?->teacher_id)],
                'subject_id' => [
                    $required, 'integer',
                    Rule::exists('subjects', 'id')->where('organization_id', $organizationId),
                ],
                'classroom_id' => [
                    $required, 'integer',
                    Rule::exists('classrooms', 'id')->where('organization_id', $organizationId),
                    $assignmentUnique,
                ],
            ];
        }

        if ($resource === 'student-enrollments') {
            $academicYearId = $request->input('academic_year_id', $record?->academic_year_id);
            $studentUnique = Rule::unique('student_enrollments', 'student_id')
                ->where('organization_id', $organizationId)
                ->where('academic_year_id', $academicYearId);

            if ($record) {
                $studentUnique->ignore($record->id);
            }

            $rules += [
                'academic_year_id' => [
                    $required, 'integer',
                    Rule::exists('academic_years', 'id')->where('organization_id', $organizationId),
                ],
                'student_id' => [$required, 'integer', $activeMember('STUDENT', $record?->student_id), $studentUnique],
                'classroom_id' => [
                    $required, 'integer',
                    Rule::exists('classrooms', 'id')->where('organization_id', $organizationId),
                ],
                'enrolled_at' => ['sometimes', 'nullable', 'date'],
            ];
        }

        if ($resource === 'student-guardians') {
            $studentId = $request->input('student_id', $record?->student_id);
            $guardianUnique = Rule::unique('student_guardians', 'guardian_id')
                ->where('organization_id', $organizationId)
                ->where('student_id', $studentId);

            if ($record) {
                $guardianUnique->ignore($record->id);
            }

            $rules += [
                'student_id' => [$required, 'integer', $activeMember('STUDENT', $record?->student_id)],
                'guardian_id' => [
                    $required, 'integer', $activeMember('PARENT', $record?->guardian_id),
                    Rule::notIn([$studentId]),
                    $guardianUnique,
                ],
                'relationship' => ['sometimes', 'string', 'max:40'],
                'is_primary' => ['sometimes', 'boolean'],
            ];
        }

        return $rules;
    }
}
