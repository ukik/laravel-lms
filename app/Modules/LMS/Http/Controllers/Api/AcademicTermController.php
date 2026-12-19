<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicTermController extends Controller
{
    public function update(Request $request, int $academicTerm): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Academic term management is restricted to OWNER and ADMIN.');

        $term = AcademicTerm::whereHas('academicYear', fn ($query) =>
            $query->where('organization_id', $organization->id)
        )->findOrFail($academicTerm);

        $startDate = $request->input('start_date', $term->start_date->toDateString());
        $endDate = $request->input('end_date', $term->end_date->toDateString());

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('academic_terms')->where('academic_year_id', $term->academic_year_id)->ignore($term->id)],
            'sequence' => ['sometimes', 'required', 'integer', 'min:1', Rule::unique('academic_terms')->where('academic_year_id', $term->academic_year_id)->ignore($term->id)],
            'start_date' => ['sometimes', 'required', 'date', 'after_or_equal:'.$term->academicYear->start_date->toDateString(), 'before:'.$endDate],
            'end_date' => ['sometimes', 'required', 'date', 'after:'.$startDate, 'before_or_equal:'.$term->academicYear->end_date->toDateString()],
            'status' => ['sometimes', Rule::in(['DRAFT', 'ACTIVE', 'COMPLETED'])],
        ]);

        $term->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Academic term updated successfully.',
            'data' => $term->fresh(),
        ]);
    }

    public function destroy(Request $request, int $academicTerm): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_if($request->user()->hasOrganizationRole($organization->id, ['TEACHER']), 403, 'Academic term management is restricted to OWNER and ADMIN.');

        $term = AcademicTerm::whereHas('academicYear', fn ($query) =>
            $query->where('organization_id', $organization->id)
        )->findOrFail($academicTerm);

        if ($term->teacherAssignments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Academic term cannot be deleted while it has teacher assignments.',
            ], 422);
        }

        $term->delete();

        return response()->json(['success' => true, 'message' => 'Academic term deleted successfully.']);
    }
}
