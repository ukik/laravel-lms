<?php

namespace App\Modules\Core\Services;

use App\Models\Location;
use App\Models\Organization;
use App\Models\User;
use App\Modules\ACL\Services\OrganizationSystemRoleProvisioner;
use App\Modules\Core\Events\OrganizationProvisioned;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationProvisioningService
{
    public function create(array $data, User $owner): Organization
    {
        $slug = $data['slug'] ?? Str::slug($data['name']);

        return DB::transaction(function () use ($data, $slug, $owner): Organization {
            if (Organization::withTrashed()->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'slug' => ['The organization slug is already in use. Please provide another slug.'],
                ]);
            }

            $organization = Organization::create([
                ...$data,
                'slug' => $slug,
            ]);

            // Every new organization starts with one primary operating location.
            Location::create([
                'organization_id' => $organization->id,
                'name' => $organization->name,
                'slug' => 'main',
                'code' => 'MAIN',
                'status' => 'ACTIVE',
                'is_primary' => true,
            ]);

            $roles = app(OrganizationSystemRoleProvisioner::class)->provision($organization);
            $ownerRole = $roles['OWNER'];

            $organization->members()->attach($owner->id, [
                'role_id' => $ownerRole->id,
                'role' => 'OWNER',
                'status' => 'ACTIVE',
                'joined_at' => now(),
            ]);

            // Billing still provisions the legacy organization-level Free subscription during migration.
            event(new OrganizationProvisioned((int) $organization->id));

            return $organization;
        });
    }
}
