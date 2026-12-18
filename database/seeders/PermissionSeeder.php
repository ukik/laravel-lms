<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'organization.view' => 'View organization details',
            'organization.update' => 'Update organization settings',
            'member.view' => 'View organization members',
            'member.manage' => 'Invite, remove, and manage members',
            'role.view' => 'View organization roles',
            'role.manage' => 'Create roles and assign permissions',
            'course.view' => 'View courses',
            'course.manage' => 'Create and manage courses',
            'lesson.manage' => 'Create and manage lessons',
            'assessment.manage' => 'Manage quizzes and assignments',
            'report.view' => 'View learning reports',
            'academic_year.view' => 'View academic years and terms',
            'academic_year.manage' => 'Manage academic years and terms',
            'school_structure.view' => 'View departments, grade levels, classrooms, and subjects',
            'school_structure.manage' => 'Manage departments, grade levels, classrooms, and subjects',
        ];

        foreach ($permissions as $name => $description) {
            Permission::updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
        
        $permissionIds = Permission::query()->pluck('id');

        Role::where('name', 'OWNER')->each(function (Role $role) use ($permissionIds): void {
            $role->permissions()->syncWithoutDetaching($permissionIds);
        });
    }
}
