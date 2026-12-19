<?php

namespace App\Modules\ACL\Services;

use App\Models\User;
use App\Modules\ACL\Models\Role;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class GlobalRoleAssignmentService
{
    public function assign(User $actor, User $user, Role $role): void
    {
        $this->authorize($actor, $role, true);

        DB::transaction(function () use ($user, $role): void {
            $user->globalRoles()->syncWithoutDetaching([$role->id]);
        });
    }

    public function revoke(User $actor, User $user, Role $role): void
    {
        $this->authorize($actor, $role);

        DB::transaction(function () use ($user, $role): void {
            $user->globalRoles()->detach($role->id);
        });
    }

    private function authorize(User $actor, Role $role, bool $assigning = false): void
    {
        if ($role->scope !== Role::SCOPE_GLOBAL || $role->organization_id !== null) {
            throw new UnprocessableEntityHttpException('Only global roles can be assigned to platform accounts.');
        }

        if ($role->permissions()->where(function ($query): void {
            $query->whereNull('scope')->orWhere('scope', '!=', \App\Modules\ACL\Models\Permission::SCOPE_GLOBAL);
        })->exists()) {
            throw new UnprocessableEntityHttpException('Global roles cannot contain permissions from another scope.');
        }

        if (! $actor->is_superadmin && ! $actor->hasGlobalPermission('platform.role.manage')) {
            throw new AccessDeniedHttpException('You do not have permission to manage global role assignments.');
        }

        if ($role->is_system && ! $actor->is_superadmin) {
            throw new AccessDeniedHttpException('Only SUPERADMIN can assign or revoke system global roles.');
        }

        // Delegated role managers may only grant permissions they already hold.
        // This prevents creating a role and assigning it to themselves to escalate privileges.
        if ($assigning && ! $actor->is_superadmin) {
            $role->permissions()
                ->where('scope', \App\Modules\ACL\Models\Permission::SCOPE_GLOBAL)
                ->get()
                ->each(function ($permission) use ($actor): void {
                    if (! $actor->hasGlobalPermission($permission->name)) {
                        throw new AccessDeniedHttpException('You cannot assign permissions you do not hold.');
                    }
                });
        }
    }
}
