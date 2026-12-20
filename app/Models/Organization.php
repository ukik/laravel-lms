<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Organization extends Model {
 use SoftDeletes;
 protected $fillable=['name','slug','organization_type','email','phone','status','settings'];
 protected function casts(): array { return ['settings'=>'array']; }
 public function members(): BelongsToMany { return $this->belongsToMany(User::class)->withPivot(['role_id','role','status','joined_at'])->withTimestamps(); }
 public function locations(): HasMany { return $this->hasMany(Location::class); }
 public function primaryLocation(): HasOne { return $this->hasOne(Location::class)->where('is_primary', true); }
 public function roles(): HasMany { return $this->hasMany(Role::class); }
 public function academicYears(): HasMany { return $this->hasMany(AcademicYear::class); }
 public function departments(): HasMany { return $this->hasMany(Department::class); }
 public function gradeLevels(): HasMany { return $this->hasMany(GradeLevel::class); }
 public function classrooms(): HasMany { return $this->hasMany(Classroom::class); }
 public function subjects(): HasMany { return $this->hasMany(Subject::class); }
 public function teacherAssignments(): HasMany { return $this->hasMany(TeacherAssignment::class); }
 public function studentEnrollments(): HasMany { return $this->hasMany(StudentEnrollment::class); }
 public function studentGuardians(): HasMany { return $this->hasMany(StudentGuardian::class); }
 public function courses(): HasMany { return $this->hasMany(Course::class); }
 public function courseEnrollments(): HasMany { return $this->hasMany(CourseEnrollment::class); }
 public function attendanceSessions(): HasMany { return $this->hasMany(AttendanceSession::class); }
 public function announcements(): HasMany { return $this->hasMany(Announcement::class); }
 public function subscriptions(): HasMany { return $this->hasMany(\App\Modules\Billing\Models\OrganizationSubscription::class); }
 public function orders(): HasMany { return $this->hasMany(\App\Modules\Billing\Models\Order::class); }

 public function assessments(): HasMany { return $this->hasMany(Assessment::class); }
 public function assignments(): HasMany { return $this->hasMany(Assignment::class); }
 public function attachments(): HasMany { return $this->hasMany(Attachment::class); }
 public function certificates(): HasMany { return $this->hasMany(Certificate::class); }
 public function videoAssets(): HasMany { return $this->hasMany(VideoAsset::class); }
}
