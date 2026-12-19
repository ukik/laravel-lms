<?php
namespace App\Modules\LMS\Models;

use App\Models\AssessmentAttempt;
use App\Models\AssessmentQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssessmentAnswer extends Model {
 protected $fillable=['assessment_attempt_id','assessment_question_id','answer','is_correct','earned_points','graded_at','feedback','graded_by'];
 protected function casts(): array { return ['answer'=>'array','is_correct'=>'boolean','earned_points'=>'decimal:2','graded_at'=>'datetime']; }
 public function attempt(): BelongsTo { return $this->belongsTo(AssessmentAttempt::class,'assessment_attempt_id'); }
 public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class); }

    public function grader(): BelongsTo { return $this->belongsTo(User::class, 'graded_by'); }
}