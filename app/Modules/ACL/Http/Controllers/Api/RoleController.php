<?php

namespace App\Modules\ACL\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;
use App\Modules\ACL\Services\OrganizationRoleAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function permissions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Permission::query()
                ->where('scope', Permission::SCOPE_ORGANIZATION)
                ->orderBy('name')
                ->get(['id', 'name', 'description']),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        return response()->json([
            'success' => true,
            'data' => $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->with('permissions:id,name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $request->merge(['name' => strtoupper((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:60', 'alpha_dash',
                Rule::unique('roles', 'name')->where('organization_id', $organization->id)->where('scope', Role::SCOPE_ORGANIZATION),
            ],
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string',
                Rule::exists('permissions', 'name')->where('scope', Permission::SCOPE_ORGANIZATION),
            ],
        ]);

        $this->ensureCanGrantPermissions($request->user(), $organization->id, $data['permissions'] ?? []);

        $role = $organization->roles()->create([
            'scope' => Role::SCOPE_ORGANIZATION,
            'name' => $data['name'],
            'label' => $data['label'],
        ]);

        if (! empty($data['permissions'])) {
            $role->permissions()->sync(
                Permission::query()
                    ->where('scope', Permission::SCOPE_ORGANIZATION)
                    ->whereIn('name', $data['permissions'])
                    ->pluck('id')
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
        abort_unless((int) $role->organization_id === (int) $organization->id
            && $role->scope === Role::SCOPE_ORGANIZATION, 404);

        if ($role->is_system && ! $request->user()->hasOrganizationRole($organization->id, ['OWNER'])) {
            abort(403, 'Only the organization OWNER can modify system roles.');
        }

        abort_if($role->name === 'OWNER', 422, 'The OWNER role is immutable.');

        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string',
                Rule::exists('permissions', 'name')->where('scope', Permission::SCOPE_ORGANIZATION),
            ],
        ]);

        if (array_key_exists('label', $data)) {
            $role->update(['label' => $data['label']]);
        }

        if (array_key_exists('permissions', $data)) {
            $this->ensureCanGrantPermissions($request->user(), $organization->id, $data['permissions']);
            $role->permissions()->sync(
                Permission::query()
                    ->where('scope', Permission::SCOPE_ORGANIZATION)
                    ->whereIn('name', $data['permissions'])
                    ->pluck('id')
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Role updated successfully.',
            'data' => $role->load('permissions:id,name'),
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        abort_unless((int) $role->organization_id === (int) $organization->id
            && $role->scope === Role::SCOPE_ORGANIZATION, 404);

        abort_if($role->is_system, 422, 'System roles cannot be deleted.');

        abort_if(
            $organization->members()->wherePivot('role_id', $role->id)->exists(),
            422,
            'Role is assigned to organization members. Reassign those members before deleting it.'
        );

        $role->delete();

        return response()->json([
            'success' => true,
            'message' => 'Role deleted successfully.',
        ]);
    }

    public function assign(Request $request, int $user, OrganizationRoleAssignmentService $assignments): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        $data = $request->validate([
            'role_id' => [
                'required', 'integer',
                Rule::exists('roles', 'id')->where('organization_id', $organization->id)
                    ->where('scope', Role::SCOPE_ORGANIZATION),
            ],
        ]);

        $membership = $organization->members()
            ->where('users.id', $user)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        abort_unless($membership, 404, 'Organization member not found.');

        $role = $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->findOrFail($data['role_id']);
        $assignments->assertCanAssign($request->user(), (int) $organization->id, $role);

        if ($role->name === 'OWNER' || $membership->hasOrganizationRole($organization->id, ['OWNER'])) {
            return response()->json([
                'success' => false,
                'message' => 'The OWNER role cannot be assigned or changed through this endpoint.',
            ], 422);
        }

        if ($role->name === 'ADMIN' && ! $request->user()->hasOrganizationRole($organization->id, ['OWNER'])) {
            abort(403, 'Only the organization OWNER can assign the ADMIN role.');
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
    private function ensureCanGrantPermissions(User $actor, int $organizationId, array $permissionNames): void
    {
        foreach ($permissionNames as $permissionName) {
            abort_unless(
                $actor->hasOrganizationPermission($organizationId, $permissionName),
                403,
                'You cannot grant an organization permission you do not hold.'
            );
        }
    }

}
