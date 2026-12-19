<?php

namespace App\Modules\ACL\Services;

use App\Models\User;
use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;

class GlobalPermissionService
{
    public function allows(User $user, string $permission): bool
    {
        $permissionExists = Permission::query()
            ->where('scope', Permission::SCOPE_GLOBAL)
            ->where('name', $permission)
            ->exists();

        if (! $permissionExists) {
            return false;
        }

        if ($user->is_superadmin) {
            return true;
        }

        return $user->globalRoles()
            ->where('scope', Role::SCOPE_GLOBAL)
            ->whereNull('organization_id')
            ->whereHas('permissions', fn ($query) => $query
                ->where('scope', Permission::SCOPE_GLOBAL)
                ->where('name', $permission))
            ->exists();
    }
}
