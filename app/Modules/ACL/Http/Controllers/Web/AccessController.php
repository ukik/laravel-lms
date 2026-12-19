<?php

namespace App\Modules\ACL\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;
use App\Modules\ACL\Services\OrganizationRoleAssignmentService;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccessController extends Controller
{
    public function members(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $members = $organization->members()->wherePivot('status', 'ACTIVE')->orderBy('name')->get();
        $roles = $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->orderBy('name')->get();

        return view('acl.access.members', compact('members', 'roles'));
    }

    public function addMember(Request $request, SubscriptionLimitService $limits, OrganizationRoleAssignmentService $roleAssignments)
    {
        $organization = $request->attributes->get('activeOrganization');
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('organization_id', $organization->id)->where('scope', Role::SCOPE_ORGANIZATION)],
        ]);
        $isOwner = $request->user()->hasOrganizationRole($organization->id, ['OWNER']);
        $actor = $request->user();

        DB::transaction(function () use ($organization, $data, $limits, $isOwner, $actor, $roleAssignments) {
            $organization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $user = User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
            $role = Role::where('organization_id', $organization->id)->where('scope', Role::SCOPE_ORGANIZATION)->findOrFail($data['role_id']);
            $roleAssignments->assertCanAssign($actor, (int) $organization->id, $role);

            abort_if($role->name === 'OWNER', 422, 'Role OWNER tidak dapat diberikan melalui penambahan anggota.');
            abort_if($role->name === 'ADMIN' && ! $isOwner, 403, 'Hanya OWNER yang dapat menambahkan ADMIN.');

            $existing = $organization->members()->where('users.id', $user->id)->first();
            if ($existing && $existing->pivot->status === 'ACTIVE') {
                abort(409, 'Pengguna sudah menjadi anggota aktif organisasi ini.');
            }
            abort_if($existing && $existing->hasOrganizationRole($organization->id, ['OWNER']), 403, 'Keanggotaan OWNER tidak dapat diubah melalui proses ini.');

            $limits->ensureCanAddMember($organization);
            $pivot = ['role_id' => $role->id, 'role' => $role->name, 'status' => 'ACTIVE', 'joined_at' => now()];

            if ($existing) {
                $organization->members()->updateExistingPivot($user->id, $pivot);
            } else {
                $organization->members()->attach($user->id, $pivot);
            }
        });

        return redirect()->route('web.access.members')->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function assignRole(Request $request, int $user, OrganizationRoleAssignmentService $roleAssignments)
    {
        $organization = $request->attributes->get('activeOrganization');
        $data = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('organization_id', $organization->id)->where('scope', Role::SCOPE_ORGANIZATION)],
        ]);

        $member = $organization->members()->where('users.id', $user)->wherePivot('status', 'ACTIVE')->first();
        abort_unless($member, 404, 'Anggota organisasi tidak ditemukan.');
        $role = $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->findOrFail($data['role_id']);
        $roleAssignments->assertCanAssign($request->user(), (int) $organization->id, $role);

        abort_if($role->name === 'OWNER' || $member->hasOrganizationRole($organization->id, ['OWNER']), 422,
            'Role OWNER tidak dapat diberikan atau diubah melalui menu anggota.');
        abort_if($role->name === 'ADMIN' && ! $request->user()->hasOrganizationRole($organization->id, ['OWNER']),
            403, 'Hanya OWNER yang dapat memberikan role ADMIN.');

        $organization->members()->updateExistingPivot($user, ['role_id' => $role->id, 'role' => $role->name]);

        return redirect()->route('web.access.members')->with('success', 'Role anggota berhasil diperbarui.');
    }

    public function removeMember(Request $request, int $user)
    {
        $organization = $request->attributes->get('activeOrganization');
        $member = $organization->members()->where('users.id', $user)->wherePivot('status', 'ACTIVE')->firstOrFail();

        abort_if($member->hasOrganizationRole($organization->id, ['OWNER']), 403, 'Keanggotaan OWNER tidak dapat dihapus.');
        abort_if((int) $member->id === (int) $request->user()->id, 422, 'Anda tidak dapat menghapus keanggotaan sendiri dari menu ini.');

        $organization->members()->updateExistingPivot($user, ['status' => 'INACTIVE']);

        return redirect()->route('web.access.members')->with('success', 'Anggota berhasil dinonaktifkan dari organisasi.');
    }
    public function roles(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $roles = $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->with('permissions:id,name,description')->orderBy('name')->get();
        $permissions = Permission::where('scope', Permission::SCOPE_ORGANIZATION)->orderBy('name')->get(['id', 'name', 'description']);
        $canManageRoles = $request->user()->hasOrganizationPermission($organization->id, 'role.manage');

        return view('acl.access.roles', compact('roles', 'permissions', 'canManageRoles'));
    }

    public function storeRole(Request $request)
    {
        $organization = $request->attributes->get('activeOrganization');
        $request->merge(['name' => strtoupper((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('roles', 'name')->where('organization_id', $organization->id)->where('scope', Role::SCOPE_ORGANIZATION)],
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('scope', Permission::SCOPE_ORGANIZATION)],
        ]);

        $this->ensureCanGrantPermissions($request->user(), $organization->id, $data['permissions'] ?? []);

        $role = $organization->roles()->create(['scope' => Role::SCOPE_ORGANIZATION, 'name' => $data['name'], 'label' => $data['label']]);
        $role->permissions()->sync(Permission::where('scope', Permission::SCOPE_ORGANIZATION)->whereIn('name', $data['permissions'] ?? [])->pluck('id'));

        return redirect()->route('web.access.roles')->with('success', 'Role berhasil dibuat.');
    }

    public function updateRole(Request $request, int $role)
    {
        $organization = $request->attributes->get('activeOrganization');
        $record = $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->findOrFail($role);

        abort_if($record->is_system && ! $request->user()->hasOrganizationRole($organization->id, ['OWNER']),
            403, 'Hanya OWNER yang dapat mengubah system role.');
        abort_if($record->name === 'OWNER', 422, 'Role OWNER tidak dapat diubah.');

        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('scope', Permission::SCOPE_ORGANIZATION)],
        ]);

        if (array_key_exists('label', $data)) {
            $record->update(['label' => $data['label']]);
        }
        if ($request->boolean('permissions_present')) {
            $this->ensureCanGrantPermissions($request->user(), $organization->id, $data['permissions'] ?? []);
            $record->permissions()->sync(Permission::where('scope', Permission::SCOPE_ORGANIZATION)->whereIn('name', $data['permissions'] ?? [])->pluck('id'));
        }

        return redirect()->route('web.access.roles')->with('success', 'Role berhasil diperbarui.');
    }

    public function destroyRole(Request $request, int $role)
    {
        $organization = $request->attributes->get('activeOrganization');
        $record = $organization->roles()->where('scope', Role::SCOPE_ORGANIZATION)->findOrFail($role);

        abort_if($record->is_system, 422, 'System role tidak dapat dihapus.');
        abort_if($organization->members()->wherePivot('role_id', $record->id)->exists(),
            422, 'Role masih digunakan anggota. Pindahkan anggota ke role lain sebelum menghapus.');

        $record->delete();

        return redirect()->route('web.access.roles')->with('success', 'Role berhasil dihapus.');
    }
    private function ensureCanGrantPermissions(User $actor, int $organizationId, array $permissionNames): void
    {
        foreach ($permissionNames as $permissionName) {
            abort_unless(
                $actor->hasOrganizationPermission($organizationId, $permissionName),
                403,
                'Anda tidak dapat memberikan permission yang tidak dimiliki.'
            );
        }
    }

}
