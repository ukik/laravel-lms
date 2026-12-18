<?php

namespace App\Http\Controllers\Api;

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

        $term = AcademicTerm::whereHas('academicYear', fn ($query) =>
            $query->where('organization_id', $organization->id)
        )->findOrFail($academicTerm);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'sequence' => ['sometimes', 'required', 'integer', 'min:1'],
            'start_date' => ['sometimes', 'required', 'date', 'after_or_equal:'.$term->academicYear->start_date->toDateString()],
            'end_date' => ['sometimes', 'required', 'date', 'after:start_date', 'before_or_equal:'.$term->academicYear->end_date->toDateString()],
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

        $term = AcademicTerm::whereHas('academicYear', fn ($query) =>
            $query->where('organization_id', $organization->id)
        )->findOrFail($academicTerm);

        $term->delete();

        return response()->json(['success' => true, 'message' => 'Academic term deleted successfully.']);
    }
}
