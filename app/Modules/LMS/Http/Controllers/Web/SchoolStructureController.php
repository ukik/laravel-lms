<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Database\Eloquent\Model;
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
            default => abort(404),
        };
    }

    public function index(Request $request, string $resource)
    {
        $organization = $request->attributes->get('activeOrganization');
        $model = $this->model($resource);
        $query = $model::where('organization_id', $organization->id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            $assignments = TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE')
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

        $relations = ['classrooms' => 'gradeLevel:id,name,code', 'subjects' => 'department:id,name,code'];
        if (isset($relations[$resource])) {
            $query->with($relations[$resource]);
        }

        $records = $query->orderBy('name')->paginate(25)->withQueryString();
        $gradeLevels = $resource === 'classrooms'
            ? GradeLevel::where('organization_id', $organization->id)->orderBy('sequence')->get(['id', 'name'])
            : collect();
        $departments = $resource === 'subjects'
            ? Department::where('organization_id', $organization->id)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('lms.school-structure.index', compact('resource', 'records', 'gradeLevels', 'departments'));
    }

    public function store(Request $request, string $resource)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $model = $this->model($resource);
        $data = $request->validate($this->rules($request, $resource, $organization->id));
        $model::create([...$data, 'organization_id' => $organization->id]);

        return back()->with('success', 'Data struktur sekolah berhasil ditambahkan.');
    }

    public function update(Request $request, string $resource, int $id)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);
        $record->update($request->validate($this->rules($request, $resource, $organization->id, $record)));

        return back()->with('success', 'Data struktur sekolah berhasil diperbarui.');
    }

    public function destroy(Request $request, string $resource, int $id)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $model = $this->model($resource);
        $record = $model::where('organization_id', $organization->id)->findOrFail($id);

        if ($record instanceof GradeLevel && $record->classrooms()->exists()) {
            abort(422, 'Tingkat kelas masih memiliki ruang kelas.');
        }
        if ($record instanceof Department && $record->subjects()->exists()) {
            abort(422, 'Departemen masih memiliki mata pelajaran.');
        }
        if ($record instanceof Classroom && ($record->studentEnrollments()->exists()
            || $record->teacherAssignments()->exists() || $record->attendanceSessions()->exists()
            || $record->announcements()->exists())) {
            abort(422, 'Kelas masih digunakan oleh data sekolah.');
        }
        if ($record instanceof Subject && $record->teacherAssignments()->exists()) {
            abort(422, 'Mata pelajaran masih memiliki penugasan guru.');
        }

        $record->delete();

        return back()->with('success', 'Data struktur sekolah berhasil dihapus.');
    }

    private function rules(Request $request, string $resource, int $organizationId, ?Model $record = null): array
    {
        $required = $record ? 'sometimes|required' : 'required';
        $table = match ($resource) {
            'departments' => 'departments',
            'grade-levels' => 'grade_levels',
            'classrooms' => 'classrooms',
            'subjects' => 'subjects',
        };
        $uniqueCode = Rule::unique($table, 'code')->where('organization_id', $organizationId);
        if ($record) {
            $uniqueCode->ignore($record->getKey());
        }

        $rules = [
            'name' => [$required, 'string', 'max:120'],
            'code' => [$required, 'string', 'max:40', $uniqueCode],
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ];

        if ($resource === 'departments' || $resource === 'subjects') {
            $rules['description'] = ['sometimes', 'nullable', 'string', 'max:2000'];
        }
        if ($resource === 'grade-levels') {
            $sequence = Rule::unique('grade_levels', 'sequence')->where('organization_id', $organizationId);
            if ($record) $sequence->ignore($record->getKey());
            $rules['sequence'] = [$required, 'integer', 'min:1', $sequence];
        }
        if ($resource === 'classrooms') {
            $rules['grade_level_id'] = [$required, 'integer', Rule::exists('grade_levels', 'id')->where('organization_id', $organizationId)];
            $rules['capacity'] = ['sometimes', 'nullable', 'integer', 'min:1'];
        }
        if ($resource === 'subjects') {
            $rules['department_id'] = ['sometimes', 'nullable', 'integer', Rule::exists('departments', 'id')->where('organization_id', $organizationId)];
        }

        return $rules;
    }

    private function ensureManager(Request $request, int $organizationId): void
    {
        abort_if($request->user()->hasOrganizationRole($organizationId, ['TEACHER']), 403,
            'Pengelolaan struktur sekolah hanya untuk OWNER dan ADMIN.');
    }
}
