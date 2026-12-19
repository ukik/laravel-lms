<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Organization;
use App\Models\StudentEnrollment;
use App\Models\StudentGuardian;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Modules\ACL\Models\Role;
use Illuminate\Database\Eloquent\Model;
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
            default => abort(404),
        };
    }

    public function index(Request $request, string $resource)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $query = $model::where('organization_id', $organization->id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            if ($resource === 'teacher-assignments') {
                $query->where('teacher_id', $request->user()->id);
            } elseif ($resource === 'student-enrollments') {
                $assignments = TeacherAssignment::where('organization_id', $organization->id)
                    ->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE')
                    ->get(['classroom_id', 'academic_year_id']);
                $query->where(function ($scope) use ($assignments) {
                    foreach ($assignments as $assignment) {
                        $scope->orWhere(fn ($item) => $item->where('classroom_id', $assignment->classroom_id)
                            ->where('academic_year_id', $assignment->academic_year_id));
                    }
                    if ($assignments->isEmpty()) $scope->whereRaw('1 = 0');
                });
            } else {
                abort(403);
            }
        }

        $relations = match ($resource) {
            'teacher-assignments' => ['academicYear:id,name', 'academicTerm:id,name', 'teacher:id,name,email', 'subject:id,name,code', 'classroom:id,name,code'],
            'student-enrollments' => ['academicYear:id,name', 'student:id,name,email', 'classroom:id,name,code'],
            'student-guardians' => ['student:id,name,email', 'guardian:id,name,email'],
        };

        $records = $query->with($relations)->latest('id')->paginate(25)->withQueryString();
        $teacherAssignments = TeacherAssignment::where('organization_id', $organization->id)
            ->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE');
        $isTeacher = $request->user()->hasOrganizationRole($organization->id, ['TEACHER']);
        $teacherClassroomYears = $isTeacher && $resource === 'student-enrollments'
            ? (clone $teacherAssignments)->get(['classroom_id', 'academic_year_id'])
                ->groupBy('classroom_id')
                ->map(fn ($items) => $items->pluck('academic_year_id')->map(fn ($id) => (string) $id)->all())
            : collect();
        $academicYears = AcademicYear::where('organization_id', $organization->id)
            ->when($isTeacher && $resource === 'student-enrollments', fn ($query) => $query->whereIn('id', (clone $teacherAssignments)->select('academic_year_id')))
            ->with('terms')->orderByDesc('start_date')->get();
        $classrooms = Classroom::where('organization_id', $organization->id)->where('status', 'ACTIVE')
            ->when($isTeacher && $resource === 'student-enrollments', fn ($query) => $query->whereIn('id', (clone $teacherAssignments)->select('classroom_id')))
            ->orderBy('name')->get();
        $subjects = Subject::where('organization_id', $organization->id)->where('status', 'ACTIVE')->orderBy('name')->get();
        $teachers = $organization->members()->wherePivot('status', 'ACTIVE')->wherePivotIn('role_id', Role::query()->select('id')->where('scope', Role::SCOPE_ORGANIZATION)->where('organization_id', $organization->id)->where('name', 'TEACHER'))->orderBy('name')->get(['users.id', 'users.name', 'users.email']);
        $students = $organization->members()->wherePivot('status', 'ACTIVE')->wherePivotIn('role_id', Role::query()->select('id')->where('scope', Role::SCOPE_ORGANIZATION)->where('organization_id', $organization->id)->where('name', 'STUDENT'))->orderBy('name')->get(['users.id', 'users.name', 'users.email']);
        $guardians = $organization->members()->wherePivot('status', 'ACTIVE')->wherePivotIn('role_id', Role::query()->select('id')->where('scope', Role::SCOPE_ORGANIZATION)->where('organization_id', $organization->id)->where('name', 'PARENT'))->orderBy('name')->get(['users.id', 'users.name', 'users.email']);

        return view('lms.school-roster.index', compact('resource', 'records', 'academicYears', 'classrooms', 'subjects', 'teachers', 'students', 'guardians', 'isTeacher', 'teacherClassroomYears'));
    }

    public function store(Request $request, string $resource)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $data = $request->validate($this->rules($request, $resource, $organization->id));

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403);
            $this->assertTeacherScope($request, $organization->id, $data['classroom_id'], $data['academic_year_id']);
        }

        if ($resource === 'student-guardians') {
            $record = DB::transaction(function () use ($data, $organization) {
                if ($data['is_primary'] ?? false) {
                    User::whereKey($data['student_id'])->lockForUpdate()->firstOrFail();
                    StudentGuardian::where('organization_id', $organization->id)
                        ->where('student_id', $data['student_id'])->update(['is_primary' => false]);
                }
                return StudentGuardian::create([...$data, 'organization_id' => $organization->id]);
            });
        } else {
            $record = $model::create([...$data, 'organization_id' => $organization->id]);
        }

        return redirect()->route('web.school-roster.'.$resource.'.index')->with('success', 'Data roster berhasil ditambahkan.');
    }

    public function update(Request $request, string $resource, int $id)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403);
            $this->assertTeacherScope($request, $organization->id, $record->classroom_id, $record->academic_year_id);
        }

        if ($resource === 'teacher-assignments') {
            foreach (['academic_year_id', 'academic_term_id', 'teacher_id', 'subject_id', 'classroom_id'] as $field) {
                $request->merge([$field => $request->input($field, $record->{$field})]);
            }
        } elseif ($resource === 'student-enrollments') {
            foreach (['academic_year_id', 'student_id', 'classroom_id'] as $field) {
                $request->merge([$field => $request->input($field, $record->{$field})]);
            }
        } else {
            foreach (['student_id', 'guardian_id'] as $field) {
                $request->merge([$field => $request->input($field, $record->{$field})]);
            }
        }

        $data = $request->validate($this->rules($request, $resource, $organization->id, $record));

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403);
            $this->assertTeacherScope($request, $organization->id,
                $data['classroom_id'] ?? $record->classroom_id,
                $data['academic_year_id'] ?? $record->academic_year_id);
        }

        if ($resource === 'student-guardians') {
            DB::transaction(function () use ($data, $organization, $record) {
                $studentId = $data['student_id'] ?? $record->student_id;
                $isPrimary = $data['is_primary'] ?? $record->is_primary;
                if ($isPrimary) {
                    User::whereKey($studentId)->lockForUpdate()->firstOrFail();
                    StudentGuardian::where('organization_id', $organization->id)
                        ->where('student_id', $studentId)->where('id', '!=', $record->id)
                        ->update(['is_primary' => false]);
                }
                $record->update($data);
            });
        } else {
            $record->update($data);
        }

        return redirect()->route('web.school-roster.'.$resource.'.index')->with('success', 'Data roster berhasil diperbarui.');
    }

    public function destroy(Request $request, string $resource, int $id)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            abort_if($resource !== 'student-enrollments', 403);
            $this->assertTeacherScope($request, $organization->id, $record->classroom_id, $record->academic_year_id);
        }

        $record->delete();

        return redirect()->route('web.school-roster.'.$resource.'.index')->with('success', 'Data roster berhasil dihapus.');
    }

    private function assertTeacherScope(Request $request, int $organizationId, int $classroomId, int $academicYearId): void
    {
        abort_unless(TeacherAssignment::where('organization_id', $organizationId)
            ->where('teacher_id', $request->user()->id)->where('classroom_id', $classroomId)
            ->where('academic_year_id', $academicYearId)->where('status', 'ACTIVE')->exists(),
            403, 'Guru hanya dapat mengelola siswa pada kelas dan tahun ajaran yang menjadi penugasannya.');
    }

    private function rules(Request $request, string $resource, int $organizationId, ?Model $record = null): array
    {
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
        $rules = ['status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])]];

        if ($resource === 'teacher-assignments') {
            $yearId = $request->input('academic_year_id', $record?->academic_year_id);
            $termId = $request->input('academic_term_id', $record?->academic_term_id);
            $unique = Rule::unique('teacher_assignments', 'classroom_id')->where('organization_id', $organizationId)
                ->where('academic_year_id', $yearId)->where('academic_term_id', $termId)
                ->where('teacher_id', $request->input('teacher_id', $record?->teacher_id))
                ->where('subject_id', $request->input('subject_id', $record?->subject_id));
            if ($record) $unique->ignore($record->id);
            $rules += [
                'academic_year_id' => [$required, 'integer', Rule::exists('academic_years', 'id')->where('organization_id', $organizationId)],
                'academic_term_id' => ['nullable', 'integer', Rule::exists('academic_terms', 'id')->where('academic_year_id', $yearId)],
                'teacher_id' => [$required, 'integer', $activeMember('TEACHER', $record?->teacher_id)],
                'subject_id' => [$required, 'integer', Rule::exists('subjects', 'id')->where('organization_id', $organizationId)],
                'classroom_id' => [$required, 'integer', Rule::exists('classrooms', 'id')->where('organization_id', $organizationId), $unique],
            ];
        } elseif ($resource === 'student-enrollments') {
            $yearId = $request->input('academic_year_id', $record?->academic_year_id);
            $unique = Rule::unique('student_enrollments', 'student_id')->where('organization_id', $organizationId)->where('academic_year_id', $yearId);
            if ($record) $unique->ignore($record->id);
            $rules += [
                'academic_year_id' => [$required, 'integer', Rule::exists('academic_years', 'id')->where('organization_id', $organizationId)],
                'student_id' => [$required, 'integer', $activeMember('STUDENT', $record?->student_id), $unique],
                'classroom_id' => [$required, 'integer', Rule::exists('classrooms', 'id')->where('organization_id', $organizationId)],
                'enrolled_at' => ['sometimes', 'nullable', 'date'],
            ];
        } else {
            $studentId = $request->input('student_id', $record?->student_id);
            $unique = Rule::unique('student_guardians', 'guardian_id')->where('organization_id', $organizationId)->where('student_id', $studentId);
            if ($record) $unique->ignore($record->id);
            $rules += [
                'student_id' => [$required, 'integer', $activeMember('STUDENT', $record?->student_id)],
                'guardian_id' => [$required, 'integer', $activeMember('PARENT', $record?->guardian_id), Rule::notIn([$studentId]), $unique],
                'relationship' => ['sometimes', 'string', 'max:40'],
                'is_primary' => ['sometimes', 'boolean'],
            ];
        }

        return $rules;
    }
}
