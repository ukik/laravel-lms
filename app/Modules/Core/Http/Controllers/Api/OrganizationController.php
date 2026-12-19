<?php

namespace App\Modules\Core\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()
            ->organizations()
            ->wherePivot('status', 'ACTIVE')
            ->withCount('members')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $organizations,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', 'unique:organizations,slug'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['name']);

        if (Organization::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => ['The organization slug is already in use. Please provide another slug.'],
            ]);
        }

        $organization = DB::transaction(function () use ($data, $slug, $request) {
            $organization = Organization::create([
                ...$data,
                'slug' => $slug,
            ]);

            $ownerRole = $organization->roles()->create([
                'name' => 'OWNER',
                'label' => 'Owner',
                'is_system' => true,
            ]);

            $permissions = Permission::query()->pluck('id');
            $ownerRole->permissions()->sync($permissions);

            $roles = $organization->roles()->createMany([
                ['name' => 'ADMIN', 'label' => 'Administrator', 'is_system' => true],
                ['name' => 'TEACHER', 'label' => 'Teacher', 'is_system' => true],
                ['name' => 'STUDENT', 'label' => 'Student', 'is_system' => true],
                ['name' => 'PARENT', 'label' => 'Parent', 'is_system' => true],
            ]);

            $roles->firstWhere('name', 'ADMIN')->permissions()->sync($permissions);
            $roles->firstWhere('name', 'TEACHER')->permissions()->sync(
                Permission::whereIn('name', [
                    'course.view', 'course.manage', 'lesson.manage', 'assessment.view', 'assessment.manage',
                    'assignment.view', 'assignment.manage', 'attendance.view', 'attendance.manage', 'announcement.view',
                    'school_structure.view', 'academic_year.view', 'teacher_assignment.view', 'student_enrollment.view', 'student_enrollment.manage',
                ])->pluck('id')
            );

            $organization->members()->attach($request->user()->id, [
                'role_id' => $ownerRole->id,
                'role' => 'OWNER',
                'status' => 'ACTIVE',
                'joined_at' => now(),
            ]);

            return $organization;
        });

        return response()->json([
            'success' => true,
            'message' => 'Organization created successfully.',
            'data' => $organization,
        ], 201);
    }


    public function addMember(Request $request, SubscriptionLimitService $limits): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where('organization_id', $organization->id),
            ],
        ]);

        $isOwner = $request->user()->hasOrganizationRole($organization->id, ['OWNER']);

        $member = DB::transaction(function () use ($organization, $data, $limits, $isOwner) {
            // Serialize member additions to avoid exceeding the plan limit concurrently.
            $organization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $user = User::where('email', $data['email'])->lockForUpdate()->firstOrFail();
            $role = Role::where('organization_id', $organization->id)->findOrFail($data['role_id']);

            abort_if($role->name === 'OWNER', 422, 'The OWNER role cannot be assigned through member creation.');
            abort_if($role->name === 'ADMIN' && ! $isOwner, 403, 'Only the organization OWNER can add an ADMIN member.');

            $existing = $organization->members()->where('users.id', $user->id)->first();

            if ($existing && $existing->pivot->status === 'ACTIVE') {
                abort(409, 'This user is already an active member of the organization.');
            }

            abort_if($existing && $existing->pivot->role === 'OWNER', 403, 'The OWNER membership cannot be reassigned through member creation.');

            $limits->ensureCanAddMember($organization);

            $pivot = [
                'role_id' => $role->id,
                'role' => $role->name,
                'status' => 'ACTIVE',
                'joined_at' => now(),
            ];

            if ($existing) {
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


    public function removeMember(Request $request, int $user): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $member = $organization->members()
            ->where('users.id', $user)
            ->wherePivot('status', 'ACTIVE')
            ->firstOrFail();

        abort_if($member->pivot->role === 'OWNER', 403, 'The OWNER membership cannot be removed.');
        abort_if((int) $member->id === (int) $request->user()->id, 422, 'You cannot remove your own organization membership.');

        $organization->members()->updateExistingPivot($user, ['status' => 'INACTIVE']);

        return response()->json([
            'success' => true,
            'message' => 'Member deactivated successfully.',
        ]);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        $membership = $request->user()->organizations()
            ->whereKey($organization->id)
            ->wherePivot('status', 'ACTIVE')
            ->first();

        abort_unless($membership, 403, 'You are not an active member of this organization.');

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