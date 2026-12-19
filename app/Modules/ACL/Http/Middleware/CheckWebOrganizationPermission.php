<?php

namespace App\Modules\ACL\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Modules\ACL\Services\OrganizationPermissionService;
use Symfony\Component\HttpFoundation\Response;

class CheckWebOrganizationPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $organization = $request->attributes->get('activeOrganization');

        abort_unless($organization, 403, 'Active organization context is missing.');

        $allowed = app(OrganizationPermissionService::class)
            ->allows($request->user(), (int) $organization->id, $permission);

        abort_unless($allowed, 403, 'You do not have permission to perform this action.');

        return $next($request);
    }
}
