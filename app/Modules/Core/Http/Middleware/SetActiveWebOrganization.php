<?php

namespace App\\Modules\\Core\\Http\\Middleware;

use App\\Modules\\Core\\Services\\LocationContextService;
use Closure;
use Illuminate\\Http\\Request;
use Symfony\\Component\\HttpFoundation\\Response;

class SetActiveWebOrganization
{
    public function __construct(private LocationContextService $locations)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $organizationId = $request->session()->get('active_organization_id');

        $organization = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($organizationId)
            ->first();

        if (! $organization) {
            $organization = $request->user()->organizations()
                ->where('organizations.status', 'ACTIVE')
                ->wherePivot('status', 'ACTIVE')
                ->first();

            if (! $organization) {
                $request->session()->forget(['active_organization_id', 'active_location_id']);

                return redirect()->route('web.organizations.index')->with('warning', 'Create or join an active organization to continue.');
            }

            $request->session()->put('active_organization_id', $organization->id);
            $request->session()->forget('active_location_id');
        }

        $locationId = $request->session()->get('active_location_id');
        $location = $this->locations->resolve($organization, $request->user(), $locationId ? (int) $locationId : null);

        if (! $location) {
            $location = $this->locations->resolve($organization, $request->user());
        }

        if ($location) {
            $request->session()->put('active_location_id', $location->id);
        } else {
            $request->session()->forget('active_location_id');
        }

        $request->attributes->set('activeOrganization', $organization);
        $request->attributes->set('activeLocation', $location);

        return $next($request);
    }
}