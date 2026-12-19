<?php

namespace App\Modules\Core\Services;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\User;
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

            $permissions = Permission::query()->where('scope', Permission::SCOPE_ORGANIZATION)->pluck('id');

            $ownerRole = $organization->roles()->create([
                'scope' => \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION,
                'name' => 'OWNER',
                'label' => 'Owner',
                'is_system' => true,
            ]);
            $ownerRole->permissions()->sync($permissions);

            $adminRole = $organization->roles()->create([
                'scope' => \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION,
                'name' => 'ADMIN',
                'label' => 'Administrator',
                'is_system' => true,
            ]);
            $adminRole->permissions()->sync($permissions);

            $teacherRole = $organization->roles()->create([
                'scope' => \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION,
                'name' => 'TEACHER',
                'label' => 'Teacher',
                'is_system' => true,
            ]);
            $teacherRole->permissions()->sync(
                Permission::where('scope', Permission::SCOPE_ORGANIZATION)->whereIn('name', [
                    'course.view',
                    'course.manage',
                    'lesson.manage',
                    'assessment.view',
                    'assessment.manage',
                    'assignment.view',
                    'assignment.manage',
                    'attendance.view',
                    'attendance.manage',
                    'announcement.view',
                    'school_structure.view',
                    'academic_year.view',
                    'teacher_assignment.view',
                    'student_enrollment.view',
                    'student_enrollment.manage',
                ])->pluck('id')
            );

            $organization->roles()->createMany([
                ['scope' => \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION, 'name' => 'STUDENT', 'label' => 'Student', 'is_system' => true],
                ['scope' => \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION, 'name' => 'PARENT', 'label' => 'Parent', 'is_system' => true],
            ]);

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
