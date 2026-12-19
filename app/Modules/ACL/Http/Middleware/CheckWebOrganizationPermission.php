<?php

namespace App\Modules\ACL\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckWebOrganizationPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $organization = $request->attributes->get('activeOrganization');

        abort_unless($organization, 403, 'Active organization context is missing.');

        $membership = $request->user()->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        $roleId = $membership?->pivot?->role_id;

        $allowed = $roleId && $organization->roles()
            ->whereKey($roleId)
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();

        abort_unless($allowed, 403, 'You do not have permission to perform this action.');

        return $next($request);
    }
}
