<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssignmentSubmission extends Model {
 protected $fillable=['assignment_id','organization_id','user_id','content','status','submitted_at','score','feedback','graded_by','graded_at'];
 protected function casts(): array { return ['submitted_at'=>'datetime','graded_at'=>'datetime','score'=>'decimal:2']; }
 public function attachments() { return $this->morphMany(Attachment::class, 'attachable'); }\n public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
 public function student(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
 public function grader(): BelongsTo { return $this->belongsTo(User::class,'graded_by'); }
}