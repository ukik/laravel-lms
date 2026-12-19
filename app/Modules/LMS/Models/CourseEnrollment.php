<?php
namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\Course;
use App\Models\User;
use App\Models\Certificate;
use App\Models\LessonProgress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class CourseEnrollment extends Model {
 protected $fillable = ['organization_id','course_id','user_id','status','enrolled_at','completed_at'];
 protected function casts(): array { return ['enrolled_at'=>'datetime','completed_at'=>'datetime']; }
 public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
 public function course(): BelongsTo { return $this->belongsTo(Course::class); }
 public function user(): BelongsTo { return $this->belongsTo(User::class); }
 public function certificate(): HasOne { return $this->hasOne(Certificate::class); }
 public function lessonProgress(): HasMany { return $this->hasMany(LessonProgress::class); }
}