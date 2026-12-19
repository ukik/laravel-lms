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
        $this->authorize($actor, $role);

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

    private function authorize(User $actor, Role $role): void
    {
        if ($role->scope !== Role::SCOPE_GLOBAL || $role->organization_id !== null) {
            throw new UnprocessableEntityHttpException('Only global roles can be assigned to platform accounts.');
        }

        if (! $actor->is_superadmin && ! $actor->hasGlobalPermission('platform.role.manage')) {
            throw new AccessDeniedHttpException('You do not have permission to manage global role assignments.');
        }

        if ($role->is_system && ! $actor->is_superadmin) {
            throw new AccessDeniedHttpException('Only SUPERADMIN can assign or revoke system global roles.');
        }
    }
}
