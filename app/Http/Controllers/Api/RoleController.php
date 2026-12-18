<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        return response()->json([
            'success' => true,
            'data' => $organization->roles()->with('permissions:id,name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        $request->merge(['name' => strtoupper((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:60', 'alpha_dash',
                Rule::unique('roles', 'name')->where('organization_id', $organization->id),
            ],
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = $organization->roles()->create([
            'name' => strtoupper($data['name']),
            'label' => $data['label'],
        ]);

        if (! empty($data['permissions'])) {
            $role->permissions()->sync(
                Permission::whereIn('name', $data['permissions'])->pluck('id')
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Role created successfully.',
            'data' => $role->load('permissions:id,name'),
        ], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        abort_unless((int) $role->organization_id === (int) $organization->id, 404);

        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        // OWNER must retain its system permissions.
        if ($role->name === 'OWNER' && array_key_exists('permissions', $data)) {
            return response()->json([
                'success' => false,
                'message' => 'The OWNER role permissions cannot be changed.',
            ], 422);
        }

        if (array_key_exists('label', $data)) {
            $role->update(['label' => $data['label']]);
        }

        if (array_key_exists('permissions', $data)) {
            $role->permissions()->sync(
                Permission::whereIn('name', $data['permissions'])->pluck('id')
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Role updated successfully.',
            'data' => $role->load('permissions:id,name'),
        ]);
    }

    public function assign(Request $request, int $user): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        $data = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('organization_id', $organization->id)],
        ]);

        $membership = $organization->members()
            ->where('users.id', $user)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        abort_unless($membership, 404, 'Organization member not found.');

        $role = $organization->roles()->findOrFail($data['role_id']);

        // OWNER cannot be assigned through the ordinary member-role endpoint.
        if ($role->name === 'OWNER' || $membership->pivot->role === 'OWNER') {
            return response()->json([
                'success' => false,
                'message' => 'The OWNER role cannot be assigned or changed through this endpoint.',
            ], 422);
        }

        $organization->members()->updateExistingPivot($user, [
            'role_id' => $role->id,
            'role' => $role->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Member role updated successfully.',
        ]);
    }
}
