<?php
namespace App\Modules\LMS\Models;

use App\Models\Assessment;
use App\Models\User;
use App\Models\AssessmentAnswer;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AssessmentAttempt extends Model {
 protected $fillable=['assessment_id','organization_id','user_id','attempt_number','status','started_at','submitted_at','score','max_score'];
 protected function casts(): array { return ['started_at'=>'datetime','submitted_at'=>'datetime','score'=>'decimal:2','max_score'=>'decimal:2']; }
 public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
 public function user(): BelongsTo { return $this->belongsTo(User::class); }
 public function answers(): HasMany { return $this->hasMany(AssessmentAnswer::class,'assessment_attempt_id'); }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}