<?php
namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\Course;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Assessment extends Model {
 protected $fillable=['organization_id','course_id','title','description','type','status','time_limit_minutes','max_attempts','available_from','available_until','created_by'];
 protected function casts(): array { return ['available_from'=>'datetime','available_until'=>'datetime']; }
 public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
 public function course(): BelongsTo { return $this->belongsTo(Course::class); }
 public function questions(): HasMany { return $this->hasMany(AssessmentQuestion::class)->orderBy('position'); }
 public function attempts(): HasMany { return $this->hasMany(AssessmentAttempt::class); }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}