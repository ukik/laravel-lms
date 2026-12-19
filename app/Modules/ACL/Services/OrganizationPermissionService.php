<?php

namespace App\\Modules\\ACL\\Services;

use App\\Models\\User;
use App\\Modules\\ACL\\Models\\Role;

class OrganizationPermissionService
{
    public function allows(User $user, int $organizationId, string $permission): bool
    {
        $membership = $user->organizations()
            ->whereKey($organizationId)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        if (! $membership || ! $membership->pivot->role_id) {
            return false;
        }

        return Role::query()
            ->where('organization_id', $organizationId)
            ->whereKey($membership->pivot->role_id)
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }
}
