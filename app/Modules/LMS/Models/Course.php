<?php
namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\TeacherAssignment;
use App\Models\CourseEnrollment;
use App\Models\CourseReview;
use App\Models\Assignment;
use App\Models\Assessment;
use App\Models\User;
use App\Modules\LMS\Models\Lesson;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Course extends Model {
 use SoftDeletes;
 protected $fillable=['organization_id','teacher_assignment_id','title','slug','description','visibility','status','price','currency','created_by'];
 protected function casts(): array { return ['price'=>'decimal:2']; }
 public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
 public function teacherAssignment(): BelongsTo { return $this->belongsTo(TeacherAssignment::class); }
 public function lessons(): HasMany { return $this->hasMany(Lesson::class)->orderBy('position'); }
 public function enrollments(): HasMany { return $this->hasMany(CourseEnrollment::class); }
 public function reviews(): HasMany { return $this->hasMany(CourseReview::class); }
 public function assignments(): HasMany { return $this->hasMany(Assignment::class); }
 public function assessments(): HasMany { return $this->hasMany(Assessment::class); }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}