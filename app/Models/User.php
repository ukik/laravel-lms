<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use App\Modules\ACL\Services\OrganizationPermissionService;
use App\Modules\ACL\Services\GlobalPermissionService;
class User extends Authenticatable {
 use HasApiTokens,HasFactory,Notifiable;
 protected $fillable=['name','email','password'];
 protected $hidden=['password','remember_token','is_superadmin'];
 protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_superadmin'=>'boolean']; }
 public function organizations(): BelongsToMany { return $this->belongsToMany(Organization::class)->withPivot(['role_id','role','status','joined_at'])->withTimestamps(); }
 public function globalRoles(): BelongsToMany { return $this->belongsToMany(\App\Modules\ACL\Models\Role::class, 'global_role_user')->where('scope', 'GLOBAL')->whereNull('organization_id')->withTimestamps(); }
 public function hasGlobalPermission(string $permission): bool
 {
  return app(GlobalPermissionService::class)->allows($this, $permission);
 }
 public function hasOrganizationPermission(int $organizationId, string $permission): bool
 {
  return app(OrganizationPermissionService::class)->allows($this, $organizationId, $permission);
 }

 public function hasOrganizationRole(int $organizationId, array $roles): bool
 {
  $membership = $this->organizations()
   ->where('organizations.status', 'ACTIVE')
   ->whereKey($organizationId)
   ->wherePivot('status', 'ACTIVE')
   ->first();

  if (! $membership || ! $membership->pivot->role_id) {
   return false;
  }

  return \App\Modules\ACL\Models\Role::query()
   ->where('scope', \App\Modules\ACL\Models\Role::SCOPE_ORGANIZATION)
   ->where('organization_id', $organizationId)
   ->whereKey($membership->pivot->role_id)
   ->whereIn('name', $roles)
   ->exists();
 }
 public function courseEnrollments(): HasMany { return $this->hasMany(CourseEnrollment::class); }
 public function bookmarks(): HasMany { return $this->hasMany(Bookmark::class); }
 public function courseDiscussions(): HasMany { return $this->hasMany(CourseDiscussion::class); }
 public function courseDiscussionReplies(): HasMany { return $this->hasMany(CourseDiscussionReply::class); }
 public function contentReactions(): HasMany { return $this->hasMany(ContentReaction::class); }
 public function courseReviews(): HasMany { return $this->hasMany(CourseReview::class); }

 public function studentEnrollments(): HasMany { return $this->hasMany(StudentEnrollment::class, 'student_id'); }
 public function studentGuardianLinks(): HasMany { return $this->hasMany(StudentGuardian::class, 'student_id'); }
 public function guardianLinks(): HasMany { return $this->hasMany(StudentGuardian::class, 'guardian_id'); }
 public function teacherAssignments(): HasMany { return $this->hasMany(TeacherAssignment::class, 'teacher_id'); }
 public function attendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class, 'student_id'); }
 public function markedAttendanceRecords(): HasMany { return $this->hasMany(AttendanceRecord::class, 'marked_by'); }
 public function assessmentAttempts(): HasMany { return $this->hasMany(AssessmentAttempt::class); }
 public function gradedAssessmentAnswers(): HasMany { return $this->hasMany(AssessmentAnswer::class, 'graded_by'); }
 public function assignmentSubmissions(): HasMany { return $this->hasMany(AssignmentSubmission::class); }
 public function gradedAssignmentSubmissions(): HasMany { return $this->hasMany(AssignmentSubmission::class, 'graded_by'); }
 public function announcementReads(): HasMany { return $this->hasMany(AnnouncementRead::class); }
 public function certificates(): HasMany { return $this->hasMany(Certificate::class); }
 public function uploadedAttachments(): HasMany { return $this->hasMany(Attachment::class, 'uploaded_by'); }
 public function uploadedVideoAssets(): HasMany { return $this->hasMany(VideoAsset::class, 'uploaded_by'); }
}