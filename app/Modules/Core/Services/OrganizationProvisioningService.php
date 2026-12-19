<?php

namespace App\Modules\Core\Services;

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

            $roles = app(OrganizationSystemRoleProvisioner::class)->provision($organization);
            $ownerRole = $roles['OWNER'];

            $organization->members()->attach($owner->id, [
                'role_id' => $ownerRole->id,
                'role' => 'OWNER',
                'status' => 'ACTIVE',
                'joined_at' => now(),
            ]);

            // Billing provisions the permanent Free subscription in this same transaction.
            event(new OrganizationProvisioned((int) $organization->id));

            return $organization;
        });
    }
}
