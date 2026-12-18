<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class CourseEnrollment extends Model {
 protected $fillable = ['organization_id','course_id','user_id','status','enrolled_at','completed_at'];
 protected function casts(): array { return ['enrolled_at'=>'datetime','completed_at'=>'datetime']; }
 public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
 public function course(): BelongsTo { return $this->belongsTo(Course::class); }
 public function user(): BelongsTo { return $this->belongsTo(User::class); }
 public function certificate(): HasMany { return $this->hasMany(Certificate::class); }\n public function lessonProgress(): HasMany { return $this->hasMany(LessonProgress::class); }
}