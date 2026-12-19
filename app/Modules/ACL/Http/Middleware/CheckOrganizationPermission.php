<?php

namespace App\Modules\ACL\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckOrganizationPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $organization = $request->attributes->get('activeOrganization');

        if (! $organization) {
            return response()->json([
                'success' => false,
                'message' => 'Active organization context is missing.',
            ], 422);
        }

        $membership = $request->user()->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        $roleId = $membership?->pivot?->role_id;

        $allowed = $roleId && $organization->roles()
            ->whereKey($roleId)
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();

        if (! $allowed) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to perform this action.',
            ], 403);
        }

        return $next($request);
    }
}