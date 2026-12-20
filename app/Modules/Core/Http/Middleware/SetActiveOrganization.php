<?php

namespace App\\Modules\\Core\\Http\\Middleware;

use App\\Modules\\Core\\Services\\LocationContextService;
use Closure;
use Illuminate\\Http\\Request;
use Symfony\\Component\\HttpFoundation\\Response;

class SetActiveOrganization
{
    public function __construct(private LocationContextService $locations)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $organizationId = $request->header('X-Organization-Id');

        if (! $organizationId) {
            return response()->json([
                'success' => false,
                'message' => 'X-Organization-Id header is required.',
            ], 422);
        }

        $organization = $request->user()
            ->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->whereKey($organizationId)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        if (! $organization) {
            return response()->json([
                'success' => false,
                'message' => 'You are not an active member of this organization.',
            ], 403);
        }

        $locationId = $request->header('X-Location-Id');
        $location = $this->locations->resolve($organization, $request->user(), $locationId ? (int) $locationId : null);

        if ($locationId && ! $location) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to the selected location.',
            ], 403);
        }

        $request->attributes->set('activeOrganization', $organization);
        $request->attributes->set('activeLocation', $location);

        return $next($request);
    }
}