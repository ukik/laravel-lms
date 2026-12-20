<?php

namespace App\Modules\Core\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Modules\Core\Services\OrganizationProvisioningService;
use App\Modules\ACL\Services\OrganizationRoleAssignmentService;
use App\Models\Role;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()
            ->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->wherePivot('status', 'ACTIVE')
            ->withCount('members')
            ->get()
            ->each(function ($organization) use ($request): void {
                $isOwner = $request->user()->hasOrganizationRole($organization->id, ['OWNER']);

                $organization->setRelation('locations', $organization->locations()
                    ->where('status', 'ACTIVE')
                    ->when(! $isOwner, fn ($query) => $query->whereHas('members', fn ($members) => $members
                        ->where('users.id', $request->user()->id)
                        ->wherePivot('status', 'ACTIVE')))
                    ->get());
            });

        return response()->json([
            'success' => true,
            'data' => $organizations,
        ]);
    }

    public function store(Request $request, OrganizationProvisioningService $provisioning): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'organization_type' => ['nullable', Rule::in(['PRIVATE', 'GOVERNMENT', 'INDIVIDUAL'])],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', 'unique:organizations,slug'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $organization = $provisioning->create($data, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Organization created successfully.',
            'data' => $organization->load('locations'),
        ], 201);
    }

    public function addMember(Request $request, SubscriptionLimitService $limits, OrganizationRoleAssignmentService $roleAssignments, \App\Modules\Core\Services\LocationManagementService $locations): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where('organization_id', $organization->id)->where('scope', \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION),
            ],
        ]);

        $isOwner = $request->user()->hasOrganizationRole($organization->id, ['OWNER']);
        $actor = $request->user();

        $member = DB::transaction(function () use ($organization, $data, $limits, $isOwner, $actor, $roleAssignments, $locations) {
            // Serialize member additions to avoid exceeding the plan limit concurrently.
            $organization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $user = User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
            $role = Role::where('organization_id', $organization->id)->where('scope', \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION)->findOrFail($data['role_id']);
            $roleAssignments->assertCanAssign($actor, (int) $organization->id, $role);

            abort_if($role->name === 'OWNER', 422, 'The OWNER role cannot be assigned through member creation.');
            abort_if($role->name === 'ADMIN' && ! $isOwner, 403, 'Only the organization OWNER can add an ADMIN member.');

            $existing = $organization->members()->where('users.id', $user->id)->first();

            if ($existing && $existing->pivot->status === 'ACTIVE') {
                abort(409, 'This user is already an active member of the organization.');
            }

            abort_if($existing && $existing->hasOrganizationRole($organization->id, ['OWNER']), 403, 'The OWNER membership cannot be reassigned through member creation.');

            $limits->ensureCanAddMember($organization);

            $pivot = [
                'role_id' => $role->id,
                'role' => $role->name,
                'status' => 'ACTIVE',
                'joined_at' => now(),
            ];

            if ($existing) {
                // Rejoining an organization must not silently restore previous location access.
                $locations->revokeOrganizationMemberAccess($organization, $user);
                $organization->members()->updateExistingPivot($user->id, $pivot);
            } else {
                $organization->members()->attach($user->id, $pivot);
            }

            return $user;
        });

        return response()->json([
            'success' => true,
            'message' => 'Member added successfully.',
            'data' => $member->only(['id', 'name', 'email']),
        ], 201);
    }

    public function removeMember(Request $request, int $user, \App\Modules\Core\Services\LocationManagementService $locations): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $member = $organization->members()
            ->where('users.id', $user)
            ->wherePivot('status', 'ACTIVE')
            ->firstOrFail();

        abort_if($member->hasOrganizationRole($organization->id, ['OWNER']), 403, 'The OWNER membership cannot be removed.');
        abort_if((int) $member->id === (int) $request->user()->id, 422, 'You cannot remove your own organization membership.');

        DB::transaction(function () use ($organization, $member, $user, $locations): void {
            Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            User::whereKey($user)->lockForUpdate()->firstOrFail();

            $organization->members()->updateExistingPivot($user, ['status' => 'INACTIVE']);
            $locations->revokeOrganizationMemberAccess($organization, $member);
        });

        return response()->json([
            'success' => true,
            'message' => 'Member deactivated successfully.',
        ]);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        $membership = $request->user()->organizations()
            ->where('organizations.status', 'ACTIVE')
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        abort_unless($membership, 403, 'You are not an active member of this organization.');

        $isOwner = $request->user()->hasOrganizationRole($organization->id, ['OWNER']);

        $organization->setRelation('locations', $organization->locations()
            ->where('status', 'ACTIVE')
            ->when(! $isOwner, fn ($query) => $query->whereHas('members', fn ($members) => $members
                ->where('users.id', $request->user()->id)
                ->wherePivot('status', 'ACTIVE')))
            ->get());

        return response()->json([
            'success' => true,
            'data' => $organization->loadCount('members'),
        ]);
    }

    public function members(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        return response()->json([
            'success' => true,
            'data' => $organization->members()
                ->wherePivot('status', 'ACTIVE')
                ->get(['users.id', 'users.name', 'users.email']),
        ]);
    }
}
