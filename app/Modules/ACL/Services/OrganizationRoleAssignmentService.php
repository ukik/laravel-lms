<?php

namespace App\Modules\ACL\Services;

use App\Models\User;
use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class OrganizationRoleAssignmentService
{
    public function assertCanAssign(User $actor, int $organizationId, Role $role): void
    {
        if (
            $role->scope !== Role::SCOPE_ORGANIZATION
            || (int) $role->organization_id !== $organizationId
        ) {
            throw new AccessDeniedHttpException('The role does not belong to the active organization.');
        }

        if ($role->permissions()->where(function ($query): void {
            $query->whereNull('scope')->orWhere('scope', '!=', Permission::SCOPE_ORGANIZATION);
        })->exists()) {
            throw new AccessDeniedHttpException('Organization roles cannot contain permissions from another scope.');
        }

        $role->permissions()
            ->where('scope', Permission::SCOPE_ORGANIZATION)
            ->get()
            ->each(function (Permission $permission) use ($actor, $organizationId): void {
                if (! $actor->hasOrganizationPermission($organizationId, $permission->name)) {
                    throw new AccessDeniedHttpException('You cannot assign a role with permissions you do not hold.');
                }
            });
    }
}
