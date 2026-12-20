<?php

namespace App\Modules\Core\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Modules\Core\Services\LocationManagementService;
use App\Modules\Core\Services\LocationContextService;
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

    public function switchActive(Request $request, int $organization, int $location, LocationContextService $context)
    {
        $model = $this->organization($request, $organization);
        $locationModel = $context->resolve($model, $request->user(), $location);

        abort_unless($locationModel, 403, 'You do not have access to the selected location.');

        $request->session()->put([
            'active_organization_id' => $model->id,
            'active_location_id' => $locationModel->id,
        ]);

        return redirect()->route('web.dashboard')->with('success', 'Lokasi aktif berhasil diubah.');
    }

    public function store(Request $request, int $organization, LocationManagementService $locations)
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

        $locations->create($model, $data);

        return redirect()->route('web.organizations.show', $model->id)->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function update(Request $request, int $organization, int $location, LocationManagementService $locations)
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

        $locations->update($locationModel, $data);

        return redirect()->route('web.organizations.show', $model->id)->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function assignMember(Request $request, int $organization, int $location, LocationManagementService $locations)
    {
        $model = $this->ownedOrganization($request, $organization);
        $locationModel = $model->locations()->where('status', 'ACTIVE')->findOrFail($location);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $member = User::findOrFail($data['user_id']);
        $locations->assignMember($locationModel, $member, $request->user());

        return redirect()->route('web.organizations.show', $model->id)->with('success', 'Akses lokasi berhasil diberikan.');
    }

    public function removeMember(Request $request, int $organization, int $location, int $user, LocationManagementService $locations)
    {
        $model = $this->ownedOrganization($request, $organization);
        $locationModel = $model->locations()->where('status', 'ACTIVE')->findOrFail($location);
        $member = User::findOrFail($user);
        abort_if($member->hasOrganizationRole($model->id, ['OWNER']), 422, 'Akses OWNER organisasi tidak dapat dicabut.');

        $locations->removeMember($locationModel, $member);

        return redirect()->route('web.organizations.show', $model->id)->with('success', 'Akses lokasi berhasil dicabut.');
    }
}
