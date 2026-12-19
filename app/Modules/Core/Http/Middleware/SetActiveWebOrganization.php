<?php

namespace App\Modules\Core\Http\Middleware;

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
                return redirect()->route('web.organizations.index')->with('warning', 'Create or join an organization to continue.');
            }

            $request->session()->put('active_organization_id', $organization->id);
        }

        $request->attributes->set('activeOrganization', $organization);

        return $next($request);
    }
}
