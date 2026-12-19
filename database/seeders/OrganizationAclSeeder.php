<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class OrganizationAclSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = Permission::query()->where('scope', Permission::SCOPE_ORGANIZATION)->pluck('id', 'name');

        $systemRoles = [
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
            'STUDENT' => [
                'label' => 'Student',
                'permissions' => [],
            ],
            'PARENT' => [
                'label' => 'Parent',
                'permissions' => [],
            ],
        ];

        Organization::query()
            ->withTrashed()
            ->chunkById(100, function ($organizations) use ($systemRoles, $permissions): void {
                foreach ($organizations as $organization) {
                    foreach ($systemRoles as $name => $definition) {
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

                        // Reconcile built-in system-role permissions exactly on every seeder run.
                        // Custom roles are not touched by this seeder.
                        $role->permissions()->sync($permissionIds);
                    }
                }
            });
    }
}
