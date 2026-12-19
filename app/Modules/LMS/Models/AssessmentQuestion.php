<?php
namespace App\Modules\LMS\Models;

use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssessmentQuestion extends Model {
 protected $fillable=['assessment_id','question_text','question_type','options','correct_answer','explanation','points','position'];
 protected function casts(): array { return ['options'=>'array','correct_answer'=>'array','points'=>'decimal:2']; }
 public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }

    public function answers(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(AssessmentAnswer::class); }
}