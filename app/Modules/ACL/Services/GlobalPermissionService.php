<?php

namespace App\Modules\ACL\Services;

use App\Models\User;
use App\Modules\ACL\Models\Role;

class GlobalPermissionService
{
    public function allows(User $user, string $permission): bool
    {
        if ($user->is_superadmin) {
            return true;
        }

        return $user->globalRoles()
            ->where('scope', Role::SCOPE_GLOBAL)
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }
}
