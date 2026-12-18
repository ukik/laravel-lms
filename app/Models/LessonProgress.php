<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class LessonProgress extends Model {
 protected $fillable = ['course_enrollment_id','lesson_id','last_position_seconds','completed_at'];
 protected function casts(): array { return ['completed_at'=>'datetime']; }
 public function enrollment(): BelongsTo { return $this->belongsTo(CourseEnrollment::class,'course_enrollment_id'); }
 public function lesson(): BelongsTo { return $this->belongsTo(Lesson::class); }
}