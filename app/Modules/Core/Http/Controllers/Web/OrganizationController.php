<?php

namespace App\Modules\Core\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Modules\Core\Services\OrganizationProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function index(Request $request)
    {
        $organizations = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->withCount('members')
            ->with('locations')
            ->get();

        return view('core.organizations.index', compact('organizations'));
    }

    public function show(Request $request, int $organization)
    {
        $model = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($organization)
            ->withCount('members')
            ->with(['locations' => function ($query) use ($request, $organization): void {
                $query->where('status', 'ACTIVE')
                    ->when(! $request->user()->hasOrganizationRole((int) $organization, ['OWNER']), fn ($locations) => $locations
                        ->whereHas('members', fn ($members) => $members
                            ->where('users.id', $request->user()->id)
                            ->wherePivot('status', 'ACTIVE')))
                    ->with('members');
            }])
            ->firstOrFail();

        $members = $request->user()->hasOrganizationRole((int) $organization, ['OWNER'])
            ? $model->members()->wherePivot('status', 'ACTIVE')->get()
            : collect();

        $isOwner = $request->user()->hasOrganizationRole((int) $organization, ['OWNER']);

        return view('core.organizations.show', compact('model', 'members', 'isOwner'));
    }

    private function ownedOrganization(Request $request, int $id): Organization
    {
        $organization = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($id)
            ->firstOrFail();

        abort_unless($request->user()->hasOrganizationRole($organization->id, ['OWNER']), 403);

        return $organization;
    }

    public function store(Request $request, OrganizationProvisioningService $provisioning)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'organization_type' => ['required', Rule::in(['PRIVATE', 'GOVERNMENT', 'INDIVIDUAL'])],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', 'unique:organizations,slug'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $organization = $provisioning->create($data, $request->user());

        $request->session()->put('active_organization_id', $organization->id);
        $request->session()->forget('active_location_id');

        return redirect()->route('web.dashboard')->with('success', 'Organization created successfully.');
    }

    public function update(Request $request, int $organization)
    {
        $model = $this->ownedOrganization($request, $organization);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'organization_type' => ['required', Rule::in(['PRIVATE', 'GOVERNMENT', 'INDIVIDUAL'])],
            'slug' => ['required', 'string', 'max:160', 'alpha_dash', Rule::unique('organizations', 'slug')->ignore($model->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        if (Organization::withTrashed()->where('slug', $data['slug'])->where('id', '<>', $model->id)->exists()) {
            throw ValidationException::withMessages(['slug' => ['The organization slug is already in use.']]);
        }

        $model->update($data);
        return back()->with('success', 'Organization updated successfully.');
    }

    public function destroy(Request $request, int $organization)
    {
        $model = $this->ownedOrganization($request, $organization);
        $model->delete();

        if ((int) $request->session()->get('active_organization_id') === (int) $model->id) {
            $request->session()->forget(['active_organization_id', 'active_location_id']);
        }

        return redirect()->route('web.organizations.index')->with('success', 'Organization archived successfully.');
    }

    public function switch(Request $request, Organization $organization)
    {
        $membership = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->exists();

        abort_unless($membership, 403, 'You are not an active member of this organization.');
        $request->session()->put('active_organization_id', $organization->id);
        $request->session()->forget('active_location_id');
        return redirect()->route('web.dashboard')->with('success', 'Active organization changed.');
    }
}
