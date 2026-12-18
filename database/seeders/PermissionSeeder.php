<?php
namespace Database\Seeders;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
class PermissionSeeder extends Seeder {
 public function run(): void {
  $permissions=[
   'organization.view'=>'View organization details','organization.update'=>'Update organization settings',
   'member.view'=>'View organization members','member.manage'=>'Invite, remove, and manage members',\n   'activity.view'=>'View organization activity history',
   'role.view'=>'View organization roles','role.manage'=>'Create roles and assign permissions',
   'course.view'=>'View courses','course.manage'=>'Create and manage courses','lesson.manage'=>'Create and manage lessons',
   'course.enroll'=>'Enroll in available courses','assessment.view'=>'View assessments and learner attempts','assessment.manage'=>'Create and manage assessments, questions, and grading','assignment.view'=>'View assignments and submissions','assignment.manage'=>'Create assignments and manage submissions and grading','report.view'=>'View learning reports',
   'academic_year.view'=>'View academic years and terms','academic_year.manage'=>'Manage academic years and terms',
   'school_structure.view'=>'View departments, grade levels, classrooms, and subjects',
   'school_structure.manage'=>'Manage departments, grade levels, classrooms, and subjects',
   'teacher_assignment.view'=>'View teacher assignments','teacher_assignment.manage'=>'Manage teacher assignments',
   'student_enrollment.view'=>'View student enrollments','student_enrollment.manage'=>'Manage student enrollments',
   'student_guardian.view'=>'View student parent and guardian relationships','student_guardian.manage'=>'Manage student parent and guardian relationships',
   'attendance.view'=>'View attendance','attendance.manage'=>'Create attendance sessions and record student attendance',
   'announcement.view'=>'View organization announcements','announcement.manage'=>'Create and manage announcements',
   'billing.view'=>'View subscription, orders, and invoices','billing.manage'=>'Create subscription and course purchase orders'
  ];
  foreach($permissions as $name=>$description) Permission::updateOrCreate(['name'=>$name],['description'=>$description]);
  $ids=Permission::query()->pluck('id'); Role::whereIn('name', ['OWNER', 'ADMIN'])->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($ids));

  $teacherPermissions = Permission::whereIn('name', [
   'course.view', 'course.manage', 'lesson.manage', 'assessment.view', 'assessment.manage',
   'assignment.view', 'assignment.manage', 'attendance.view', 'attendance.manage', 'announcement.view',
   'school_structure.view', 'academic_year.view', 'teacher_assignment.view', 'student_enrollment.view', 'student_enrollment.manage',
  ])->pluck('id');

  Role::where('name', 'TEACHER')->each(
   fn (Role $role) => $role->permissions()->syncWithoutDetaching($teacherPermissions)
  );
 }
}