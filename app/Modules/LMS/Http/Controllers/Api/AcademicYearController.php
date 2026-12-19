<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Organization;
use App\Models\TeacherAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        $query = AcademicYear::where('organization_id', $organization->id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            $yearIds = TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $request->user()->id)
                ->where('status', 'ACTIVE')
                ->pluck('academic_year_id');

            $query->whereIn('id', $yearIds);
        }

        return response()->json([
            'success' => true,
            'data' => $query->withCount('terms')->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Academic year management is restricted to OWNER and ADMIN.');

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:30',
                Rule::unique('academic_years')->where('organization_id', $organization->id),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['sometimes', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        $year = DB::transaction(function () use ($organization, $data) {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            if ($data['is_current'] ?? false) {
                AcademicYear::where('organization_id', $organization->id)
                    ->update(['is_current' => false]);
            }

            return AcademicYear::create([
                ...$data,
                'organization_id' => $organization->id,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Academic year created successfully.',
            'data' => $year,
        ], 201);
    }

    public function show(Request $request, int $academicYear): JsonResponse
    {
        $year = $this->findYear($request, $academicYear)->load('terms');

        return response()->json(['success' => true, 'data' => $year]);
    }

    public function update(Request $request, int $academicYear): JsonResponse
    {
        $year = $this->findYear($request, $academicYear);
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Academic year management is restricted to OWNER and ADMIN.');

        $startDate = $request->input('start_date', $year->start_date->toDateString());
        $endDate = $request->input('end_date', $year->end_date->toDateString());

        $data = $request->validate([
            'name' => [
                'sometimes', 'required', 'string', 'max:30',
                Rule::unique('academic_years')->where('organization_id', $organization->id)->ignore($year->id),
            ],
            'start_date' => ['sometimes', 'required', 'date', 'before:'.$endDate],
            'end_date' => ['sometimes', 'required', 'date', 'after:'.$startDate],
            'status' => ['sometimes', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($year, $organization, $data) {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            if ($data['is_current'] ?? false) {
                AcademicYear::where('organization_id', $organization->id)
                    ->where('id', '!=', $year->id)
                    ->update(['is_current' => false]);
            }

            $year->update($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Academic year updated successfully.',
            'data' => $year->fresh(),
        ]);
    }

    public function destroy(Request $request, int $academicYear): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Academic year management is restricted to OWNER and ADMIN.');
        $year = $this->findYear($request, $academicYear);

        if ($year->terms()->exists() || $year->teacherAssignments()->exists()
            || $year->studentEnrollments()->exists() || $year->attendanceSessions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Academic year cannot be deleted while it is referenced by academic records.',
            ], 422);
        }

        $year->delete();

        return response()->json(['success' => true, 'message' => 'Academic year deleted successfully.']);
    }

    public function terms(Request $request, int $academicYear): JsonResponse
    {
        $year = $this->findYear($request, $academicYear);

        return response()->json([
            'success' => true,
            'data' => $year->terms()->orderBy('sequence')->get(),
        ]);
    }

    public function storeTerm(Request $request, int $academicYear): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Academic year management is restricted to OWNER and ADMIN.');
        $year = $this->findYear($request, $academicYear);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('academic_terms', 'name')->where('academic_year_id', $year->id),
            ],
            'sequence' => [
                'required', 'integer', 'min:1',
                Rule::unique('academic_terms', 'sequence')->where('academic_year_id', $year->id),
            ],
            'start_date' => ['required', 'date', 'after_or_equal:'.$year->start_date->toDateString(), 'before:'.$year->end_date->toDateString()],
            'end_date' => ['required', 'date', 'after:start_date', 'before_or_equal:'.$year->end_date->toDateString()],
            'status' => ['sometimes', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
        ]);

        $term = $year->terms()->create($data);

        return response()->json([
            'success' => true,
            'message' => 'Academic term created successfully.',
            'data' => $term,
        ], 201);
    }

    private function findYear(Request $request, int $id): AcademicYear
    {
        $organization = $request->attributes->get('activeOrganization');

        $query = AcademicYear::where('organization_id', $organization->id);

        if ($request->user()->hasOrganizationRole($organization->id, ['TEACHER'])) {
            $query->whereIn('id', TeacherAssignment::where('organization_id', $organization->id)
                ->where('teacher_id', $request->user()->id)
                ->where('status', 'ACTIVE')
                ->select('academic_year_id'));
        }

        return $query->findOrFail($id);
    }
}
