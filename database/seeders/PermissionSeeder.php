<?php

namespace Database\Seeders;

use App\Modules\ACL\Models\Permission;
use App\Modules\ACL\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $organizationPermissions = [
            'organization.view' => 'View organization details',
            'organization.update' => 'Update organization settings',
            'member.view' => 'View organization members',
            'member.manage' => 'Invite, remove, and manage members',
            'activity.view' => 'View organization activity history',
            'role.view' => 'View organization roles',
            'role.manage' => 'Create roles and assign permissions',
            'course.view' => 'View courses',
            'course.manage' => 'Create and manage courses',
            'lesson.manage' => 'Create and manage lessons',
            'course.enroll' => 'Enroll in available courses',
            'assessment.view' => 'View assessments and learner attempts',
            'assessment.manage' => 'Create and manage assessments, questions, and grading',
            'assignment.view' => 'View assignments and submissions',
            'assignment.manage' => 'Create assignments and manage submissions and grading',
            'report.view' => 'View learning reports',
            'academic_year.view' => 'View academic years and terms',
            'academic_year.manage' => 'Manage academic years and terms',
            'school_structure.view' => 'View departments, grade levels, classrooms, and subjects',
            'school_structure.manage' => 'Manage departments, grade levels, classrooms, and subjects',
            'teacher_assignment.view' => 'View teacher assignments',
            'teacher_assignment.manage' => 'Manage teacher assignments',
            'student_enrollment.view' => 'View student enrollments',
            'student_enrollment.manage' => 'Manage student enrollments',
            'student_guardian.view' => 'View student parent and guardian relationships',
            'student_guardian.manage' => 'Manage student parent and guardian relationships',
            'attendance.view' => 'View attendance',
            'attendance.manage' => 'Create attendance sessions and record student attendance',
            'announcement.view' => 'View organization announcements',
            'announcement.manage' => 'Create and manage announcements',
            'billing.view' => 'View subscription, orders, and invoices',
            'billing.manage' => 'Create subscription and course purchase orders',
        ];

        foreach ($organizationPermissions as $name => $description) {
            Permission::updateOrCreate(
                ['scope' => Permission::SCOPE_ORGANIZATION, 'name' => $name],
                ['description' => $description]
            );
        }

        $globalPermissions = [
            'platform.dashboard.view' => 'View the platform administration dashboard',
            'platform.user.view' => 'View platform user accounts',
            'platform.user.manage' => 'Manage platform user accounts',
            'platform.organization.view' => 'View all platform organizations',
            'platform.organization.manage' => 'Manage platform organizations',
            'platform.role.view' => 'View global roles and permissions',
            'platform.role.manage' => 'Manage global roles and assignments',
            'social.moderation.view' => 'View Social moderation queue and reports',
            'social.moderation.manage' => 'Moderate Social content and reports',
        ];

        foreach ($globalPermissions as $name => $description) {
            Permission::updateOrCreate(
                ['scope' => Permission::SCOPE_GLOBAL, 'name' => $name],
                ['description' => $description]
            );
        }

        $organizationRolePermissions = Permission::query()
            ->where('scope', Permission::SCOPE_ORGANIZATION)
            ->pluck('id');

        Role::query()
            ->where('scope', Role::SCOPE_ORGANIZATION)
            ->whereIn('name', ['OWNER', 'ADMIN'])
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($organizationRolePermissions));

        $teacherPermissions = Permission::query()
            ->where('scope', Permission::SCOPE_ORGANIZATION)
            ->whereIn('name', [
                'course.view', 'course.manage', 'lesson.manage', 'assessment.view', 'assessment.manage',
                'assignment.view', 'assignment.manage', 'attendance.view', 'attendance.manage',
                'announcement.view', 'school_structure.view', 'academic_year.view',
                'teacher_assignment.view', 'student_enrollment.view', 'student_enrollment.manage',
            ])
            ->pluck('id');

        Role::query()
            ->where('scope', Role::SCOPE_ORGANIZATION)
            ->where('name', 'TEACHER')
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($teacherPermissions));

        $platformAdmin = Role::updateOrCreate(
            ['scope' => Role::SCOPE_GLOBAL, 'organization_id' => null, 'name' => 'PLATFORM_ADMIN'],
            ['label' => 'Platform Administrator', 'is_system' => true]
        );

        $platformAdminPermissions = Permission::query()
            ->where('scope', Permission::SCOPE_GLOBAL)
            ->where('name', 'like', 'platform.%')
            ->pluck('id');

        $platformAdmin->permissions()->sync($platformAdminPermissions);

        $socialModerator = Role::updateOrCreate(
            ['scope' => Role::SCOPE_GLOBAL, 'organization_id' => null, 'name' => 'SOCIAL_MODERATOR'],
            ['label' => 'Social Moderator', 'is_system' => true]
        );

        $socialModeratorPermissions = Permission::query()
            ->where('scope', Permission::SCOPE_GLOBAL)
            ->where('name', 'like', 'social.moderation.%')
            ->pluck('id');

        $socialModerator->permissions()->sync($socialModeratorPermissions);
    }
}
