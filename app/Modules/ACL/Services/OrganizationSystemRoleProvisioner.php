<?php

namespace App\Modules\ACL\Services;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;

class OrganizationSystemRoleProvisioner
{
    /**
     * Keep built-in organization roles identical for new and existing organizations.
     *
     * @return array<string, Role>
     */
    public function provision(Organization $organization): array
    {
        $permissions = Permission::query()
            ->where('scope', Permission::SCOPE_ORGANIZATION)
            ->pluck('id', 'name');

        $definitions = [
            'OWNER' => [
                'label' => 'Owner',
                'permissions' => $permissions->keys()->all(),
            ],
            'ADMIN' => [
                'label' => 'Administrator',
                'permissions' => $permissions->keys()->all(),
            ],
            'TEACHER' => [
                'label' => 'Teacher',
                'permissions' => [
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
                ],
            ],
            'STUDENT' => ['label' => 'Student', 'permissions' => []],
            'PARENT' => ['label' => 'Parent', 'permissions' => []],
        ];

        $roles = [];

        foreach ($definitions as $name => $definition) {
            $role = Role::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'scope' => Role::SCOPE_ORGANIZATION,
                    'name' => $name,
                ],
                [
                    'label' => $definition['label'],
                    'is_system' => true,
                ]
            );

            $permissionIds = collect($definition['permissions'])
                ->map(fn (string $permission) => $permissions->get($permission))
                ->filter()
                ->values();

            // Reconcile built-in permissions while leaving custom roles untouched.
            $role->permissions()->sync($permissionIds);
            $roles[$name] = $role;
        }

        return $roles;
    }
}
