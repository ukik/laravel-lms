<?php

namespace App\Modules\Core\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Organization;
use App\Models\User;
use App\Modules\Core\Services\LocationManagementService;
use App\Modules\Core\Services\LocationContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    private function organization(Request $request, int $organization): Organization
    {
        return $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($organization)
            ->firstOrFail();
    }

    private function ownedOrganization(Request $request, int $organization): Organization
    {
        $model = $this->organization($request, $organization);
        abort_unless($request->user()->hasOrganizationRole($model->id, ['OWNER']), 403);

        return $model;
    }

    public function switchActive(Request $request, int $organization, LocationContextService $context): JsonResponse
    {
        $model = $this->organization($request, $organization);
        $data = $request->validate(['location_id' => ['required', 'integer']]);
        $location = $context->resolve($model, $request->user(), (int) $data['location_id']);

        abort_unless($location, 403, 'You do not have access to the selected location.');

        return response()->json([
            'success' => true,
            'message' => 'Active location selected. Send its ID in the X-Location-Id header on subsequent API requests.',
            'data' => [
                'organization_id' => $model->id,
                'location' => $location,
            ],
        ]);
    }

    public function index(Request $request, int $organization): JsonResponse
    {
        $model = $this->organization($request, $organization);
        $isOwner = $request->user()->hasOrganizationRole($model->id, ['OWNER']);

        $locations = $model->locations()->where('status', 'ACTIVE')
            ->when(! $isOwner, fn ($query) => $query->whereHas('members', fn ($members) => $members
                ->where('users.id', $request->user()->id)
                ->wherePivot('status', 'ACTIVE')))
            ->get();

        return response()->json(['success' => true, 'data' => $locations]);
    }

    public function store(Request $request, int $organization, LocationManagementService $locations): JsonResponse
    {
        $model = $this->ownedOrganization($request, $organization);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash'],
            'code' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        $location = $locations->create($model, $data);

        return response()->json(['success' => true, 'message' => 'Location created successfully.', 'data' => $location], 201);
    }

    public function update(Request $request, int $organization, int $location, LocationManagementService $locations): JsonResponse
    {
        $model = $this->ownedOrganization($request, $organization);
        $locationModel = $model->locations()->findOrFail($location);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'slug' => ['sometimes', 'required', 'string', 'max:160', 'alpha_dash', Rule::unique('locations', 'slug')->where('organization_id', $model->id)->ignore($locationModel->id)],
            'code' => ['nullable', 'string', 'max:40', Rule::unique('locations', 'code')->where('organization_id', $model->id)->ignore($locationModel->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);

        $locationModel = $locations->update($locationModel, $data);

        return response()->json(['success' => true, 'message' => 'Location updated successfully.', 'data' => $locationModel]);
    }

    public function assignMember(Request $request, int $organization, int $location, LocationManagementService $locations): JsonResponse
    {
        $model = $this->ownedOrganization($request, $organization);
        $locationModel = $model->locations()->where('status', 'ACTIVE')->findOrFail($location);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $member = User::findOrFail($data['user_id']);
        $locations->assignMember($locationModel, $member, $request->user());

        return response()->json(['success' => true, 'message' => 'Location access assigned successfully.']);
    }

    public function removeMember(Request $request, int $organization, int $location, int $user, LocationManagementService $locations): JsonResponse
    {
        $model = $this->ownedOrganization($request, $organization);
        $locationModel = $model->locations()->where('status', 'ACTIVE')->findOrFail($location);
        $member = User::findOrFail($user);
        abort_if($member->hasOrganizationRole($model->id, ['OWNER']), 422, 'Organization OWNER access cannot be removed.');

        $locations->removeMember($locationModel, $member);

        return response()->json(['success' => true, 'message' => 'Location access removed successfully.']);
    }
}
