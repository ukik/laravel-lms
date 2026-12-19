<?php
namespace App\Modules\LMS\Models;

use App\Models\Attachment;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
class AssignmentSubmission extends Model {
 protected $fillable=['assignment_id','organization_id','user_id','content','status','submitted_at','score','feedback','graded_by','graded_at'];
 protected function casts(): array { return ['submitted_at'=>'datetime','graded_at'=>'datetime','score'=>'decimal:2']; }
 public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
 public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
 public function student(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
 public function grader(): BelongsTo { return $this->belongsTo(User::class,'graded_by'); }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}