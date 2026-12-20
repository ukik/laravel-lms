<?php

namespace App\\Modules\\Core\\Services;

use App\\Models\\Location;
use App\\Models\\Organization;
use App\\Models\\User;
use Illuminate\\Database\\Eloquent\\Builder;

class LocationContextService
{
    public function accessibleLocations(Organization $organization, User $user): Builder
    {
        return $organization->locations()
            ->where('status', 'ACTIVE')
            ->when(! $user->hasOrganizationRole($organization->id, ['OWNER']), fn ($query) => $query
                ->whereHas('members', fn ($members) => $members
                    ->where('users.id', $user->id)
                    ->wherePivot('status', 'ACTIVE')));
    }

    public function resolve(Organization $organization, User $user, ?int $locationId = null): ?Location
    {
        $locations = $this->accessibleLocations($organization, $user);

        if ($locationId !== null) {
            return $locations->whereKey($locationId)->first();
        }

        return $locations->orderByDesc('is_primary')->orderBy('id')->first();
    }
}
