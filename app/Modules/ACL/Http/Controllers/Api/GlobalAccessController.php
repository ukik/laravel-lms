<?php

namespace App\Modules\ACL\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;
use App\Modules\ACL\Services\GlobalRoleAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GlobalAccessController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => Role::query()
                ->where('scope', Role::SCOPE_GLOBAL)
                ->whereNull('organization_id')
                ->with(['permissions:id,name,description', 'globalUsers:id,name,email'])
                ->orderBy('name')
                ->get(),
            'permissions' => Permission::query()
                ->where('scope', Permission::SCOPE_GLOBAL)
                ->orderBy('name')
                ->get(['id', 'name', 'description']),
        ]);
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->select(['id', 'name', 'email'])
            ->when($request->filled('q'), fn ($query) => $query->where(function ($query) use ($request): void {
                $search = '%'.$request->string('q')->trim().'%';
                $query->where('name', 'like', $search)->orWhere('email', 'like', $search);
            }))
            ->orderBy('name')
            ->paginate(25);

        return response()->json(['success' => true, 'data' => $users]);
    }

    public function store(Request $request)
    {
        $request->merge(['name' => strtoupper((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('roles', 'name')->whereNull('organization_id')->where('scope', Role::SCOPE_GLOBAL)],
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('scope', Permission::SCOPE_GLOBAL)],
        ]);

        $this->ensureCanGrantPermissions($request->user(), $data['permissions'] ?? []);

        $role = Role::create([
            'organization_id' => null,
            'scope' => Role::SCOPE_GLOBAL,
            'name' => $data['name'],
            'label' => $data['label'],
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::query()
            ->where('scope', Permission::SCOPE_GLOBAL)
            ->whereIn('name', $data['permissions'] ?? [])
            ->pluck('id'));

        return response()->json(['success' => true, 'data' => $role->load('permissions:id,name')], 201);
    }

    public function update(Request $request, int $role)
    {
        $record = Role::query()->where('scope', Role::SCOPE_GLOBAL)
            ->whereNull('organization_id')->findOrFail($role);
        abort_if($record->is_system, 403, 'System global roles are protected.');

        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('scope', Permission::SCOPE_GLOBAL)],
        ]);
        if (array_key_exists('permissions', $data)) {
            $this->ensureCanGrantPermissions($request->user(), $data['permissions']);
        }
        if (array_key_exists('label', $data)) {
            $record->update(['label' => $data['label']]);
        }
        if (array_key_exists('permissions', $data)) {
            $record->permissions()->sync(Permission::query()
                ->where('scope', Permission::SCOPE_GLOBAL)
                ->whereIn('name', $data['permissions'])
                ->pluck('id'));
        }

        return response()->json(['success' => true, 'data' => $record->load('permissions:id,name')]);
    }

    public function destroy(int $role)
    {
        $record = Role::query()->where('scope', Role::SCOPE_GLOBAL)
            ->whereNull('organization_id')->findOrFail($role);
        abort_if($record->is_system, 422, 'System global roles cannot be deleted.');
        abort_if($record->globalUsers()->exists(), 422, 'Role is assigned to users.');
        $record->delete();

        return response()->json(['success' => true]);
    }

    public function assign(Request $request, GlobalRoleAssignmentService $assignments)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('scope', Role::SCOPE_GLOBAL)->whereNull('organization_id')],
        ]);
        $assignments->assign(
            $request->user(),
            User::findOrFail($data['user_id']),
            Role::query()->where('scope', Role::SCOPE_GLOBAL)->whereNull('organization_id')->findOrFail($data['role_id'])
        );

        return response()->json(['success' => true, 'message' => 'Global role assigned.']);
    }

    public function revoke(Request $request, int $user, int $role, GlobalRoleAssignmentService $assignments)
    {
        $assignments->revoke(
            $request->user(),
            User::findOrFail($user),
            Role::query()->where('scope', Role::SCOPE_GLOBAL)->whereNull('organization_id')->findOrFail($role)
        );

        return response()->json(['success' => true, 'message' => 'Global role revoked.']);
    }
    private function ensureCanGrantPermissions(User $actor, array $permissionNames): void
    {
        if ($actor->is_superadmin) {
            return;
        }

        foreach ($permissionNames as $permissionName) {
            abort_unless(
                $actor->hasGlobalPermission($permissionName),
                403,
                'You cannot grant a global permission you do not hold.'
            );
        }
    }

}
