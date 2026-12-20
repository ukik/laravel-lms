<?php

namespace App\Modules\Core\Services;

use App\Models\Location;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocationManagementService
{
    public function create(Organization $organization, array $data): Location
    {
        return DB::transaction(function () use ($organization, $data): Location {
            $slug = $data['slug'] ?? Str::slug($data['name']);

            if (Location::withTrashed()->where('organization_id', $organization->id)->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'slug' => ['The location slug is already in use in this organization.'],
                ]);
            }

            if (! empty($data['code']) && Location::withTrashed()->where('organization_id', $organization->id)->where('code', $data['code'])->exists()) {
                throw ValidationException::withMessages([
                    'code' => ['The location code is already in use in this organization.'],
                ]);
            }

            return $organization->locations()->create([
                ...$data,
                'slug' => $slug,
                'status' => 'ACTIVE',
                'is_primary' => false,
            ]);
        });
    }

    public function update(Location $location, array $data): Location
    {
        if (($data['status'] ?? $location->status) !== 'ACTIVE' && $location->is_primary) {
            throw ValidationException::withMessages([
                'status' => ['The primary location cannot be deactivated.'],
            ]);
        }

        $location->update($data);

        return $location->refresh();
    }

    public function assignMember(Location $location, User $member, User $actor): void
    {
        if (! $location->organization->members()
            ->where('users.id', $member->id)
            ->wherePivot('status', 'ACTIVE')
            ->exists()) {
            throw ValidationException::withMessages([
                'user_id' => ['The user must be an active member of this organization.'],
            ]);
        }

        $location->members()->syncWithoutDetaching([
            $member->id => [
                'assigned_by' => $actor->id,
                'status' => 'ACTIVE',
            ],
        ]);
    }

    public function removeMember(Location $location, User $member): void
    {
        if (! $location->organization->members()
            ->where('users.id', $member->id)
            ->wherePivot('status', 'ACTIVE')
            ->exists()) {
            throw ValidationException::withMessages([
                'user' => ['The user is not an active member of this organization.'],
            ]);
        }

        $location->members()->updateExistingPivot($member->id, [
            'status' => 'INACTIVE',
        ]);
    }

    public function revokeOrganizationMemberAccess(Organization $organization, User $member): void
    {
        DB::table('location_user')
            ->whereIn('location_id', $organization->locations()->select('id'))
            ->where('user_id', $member->id)
            ->update([
                'status' => 'INACTIVE',
                'updated_at' => now(),
            ]);
    }
}
