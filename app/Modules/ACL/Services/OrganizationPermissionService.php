<?php

namespace App\Modules\ACL\Services;

use App\Models\User;
use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;

class OrganizationPermissionService
{
    public function allows(User $user, int $organizationId, string $permission): bool
    {
        $membership = $user->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->whereKey($organizationId)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        if (! $membership || ! $membership->pivot->role_id) {
            return false;
        }

        return Role::query()
            ->where('scope', Role::SCOPE_ORGANIZATION)
            ->where('organization_id', $organizationId)
            ->whereKey($membership->pivot->role_id)
            ->whereHas('permissions', fn ($query) => $query
                ->where('scope', Permission::SCOPE_ORGANIZATION)
                ->where('name', $permission))
            ->exists();
    }
}
