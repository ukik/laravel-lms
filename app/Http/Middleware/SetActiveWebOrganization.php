<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetActiveWebOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        $organizationId = $request->session()->get('active_organization_id');

        $organization = $request->user()->organizations()
            ->wherePivot('status', 'ACTIVE')
            ->whereKey($organizationId)
            ->first();

        if (! $organization) {
            $organization = $request->user()->organizations()
                ->wherePivot('status', 'ACTIVE')
                ->first();

            if (! $organization) {
                abort(403, 'You do not have an active organization.');
            }

            $request->session()->put('active_organization_id', $organization->id);
        }

        $request->attributes->set('activeOrganization', $organization);

        return $next($request);
    }
}
