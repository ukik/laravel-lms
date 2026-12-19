<?php

namespace App\Modules\ACL\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Modules\ACL\Services\OrganizationPermissionService;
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

        $allowed = app(OrganizationPermissionService::class)
            ->allows($request->user(), (int) $organization->id, $permission);

        if (! $allowed) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to perform this action.',
            ], 403);
        }

        return $next($request);
    }
}