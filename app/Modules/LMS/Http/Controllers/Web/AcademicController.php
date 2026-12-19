<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AcademicTerm;
use App\Models\Organization;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $years = AcademicYear::where('organization_id', $organization->id)
            ->when($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), fn ($query) => $query
                ->whereIn('id', TeacherAssignment::where('organization_id', $organization->id)
                    ->where('teacher_id', $request->user()->id)->where('status', 'ACTIVE')->select('academic_year_id')))
            ->with('terms')
            ->orderByDesc('start_date')
            ->get();

        return view('lms.academic.index', compact('years'));
    }

    public function show(Request $request, int $year)
    {
        $organization = $request->attributes->get('activeOrganization');
        $query = AcademicYear::where('organization_id', $organization->id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            $query->whereIn('id', TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $request->user()->id)
                ->where('status', 'ACTIVE')
                ->select('academic_year_id'));
        }

        $record = $query->with('terms')->withCount('terms')->findOrFail($year);

        return view('lms.academic.show', compact('record'));
    }

    public function storeYear(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('academic_years')->where('organization_id', $organization->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($organization, $data) {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            if ($data['is_current'] ?? false) {
                AcademicYear::where('organization_id', $organization->id)->update(['is_current' => false]);
            }
            AcademicYear::create([...$data, 'organization_id' => $organization->id]);
        });

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function updateYear(Request $request, int $year)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $record = AcademicYear::where('organization_id', $organization->id)->findOrFail($year);

        $startDate = $request->input('start_date', $record->start_date->toDateString());
        $endDate = $request->input('end_date', $record->end_date->toDateString());
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('academic_years')->where('organization_id', $organization->id)->ignore($record->id)],
            'start_date' => ['sometimes', 'required', 'date', 'before:'.$endDate],
            'end_date' => ['sometimes', 'required', 'date', 'after:'.$startDate],
            'status' => ['sometimes', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($organization, $record, $data) {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            if ($data['is_current'] ?? false) {
                AcademicYear::where('organization_id', $organization->id)->where('id', '!=', $record->id)->update(['is_current' => false]);
            }
            $record->update($data);
        });

        return back()->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function destroyYear(Request $request, int $year)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $record = AcademicYear::where('organization_id', $organization->id)->findOrFail($year);

        abort_if($record->terms()->exists() || $record->teacherAssignments()->exists()
            || $record->studentEnrollments()->exists() || $record->attendanceSessions()->exists(),
            422, 'Tahun ajaran masih digunakan oleh data akademik.');

        $record->delete();

        return back()->with('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function storeTerm(Request $request, int $year)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $record = AcademicYear::where('organization_id', $organization->id)->findOrFail($year);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('academic_terms')->where('academic_year_id', $record->id)],
            'sequence' => ['required', 'integer', 'min:1', Rule::unique('academic_terms')->where('academic_year_id', $record->id)],
            'start_date' => ['required', 'date', 'after_or_equal:'.$record->start_date->toDateString(), 'before:'.$record->end_date->toDateString()],
            'end_date' => ['required', 'date', 'after:start_date', 'before_or_equal:'.$record->end_date->toDateString()],
            'status' => ['required', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
        ]);

        $record->terms()->create($data);

        return back()->with('success', 'Semester berhasil ditambahkan.');
    }

    public function updateTerm(Request $request, int $term)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $record = AcademicTerm::whereHas('academicYear', fn ($query) => $query->where('organization_id', $organization->id))->findOrFail($term);
        $startDate = $request->input('start_date', $record->start_date->toDateString());
        $endDate = $request->input('end_date', $record->end_date->toDateString());

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('academic_terms')->where('academic_year_id', $record->academic_year_id)->ignore($record->id)],
            'sequence' => ['sometimes', 'required', 'integer', 'min:1', Rule::unique('academic_terms')->where('academic_year_id', $record->academic_year_id)->ignore($record->id)],
            'start_date' => ['sometimes', 'required', 'date', 'after_or_equal:'.$record->academicYear->start_date->toDateString(), 'before:'.$endDate],
            'end_date' => ['sometimes', 'required', 'date', 'after:'.$startDate, 'before_or_equal:'.$record->academicYear->end_date->toDateString()],
            'status' => ['sometimes', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
        ]);

        $record->update($data);

        return back()->with('success', 'Semester berhasil diperbarui.');
    }

    public function destroyTerm(Request $request, int $term)
    {
        $organization = $request->attributes->get('activeOrganization');
        $this->ensureManager($request, $organization->id);
        $record = AcademicTerm::whereHas('academicYear', fn ($query) => $query->where('organization_id', $organization->id))->findOrFail($term);

        abort_if($record->teacherAssignments()->exists(), 422, 'Semester masih digunakan oleh penugasan guru.');
        $record->delete();

        return back()->with('success', 'Semester berhasil dihapus.');
    }

    private function ensureManager(Request $request, int $organizationId): void
    {
        abort_if($request->user()->hasOrganizationRole($organizationId, ['TEACHER']), 403,
            'Pengelolaan data akademik hanya untuk OWNER dan ADMIN.');
    }
}
