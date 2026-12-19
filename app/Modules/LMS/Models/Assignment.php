<?php
namespace App\Modules\LMS\Models;

use App\Models\Course;
use App\Models\Organization;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Assignment extends Model {
 protected $fillable=['organization_id','course_id','created_by','title','instructions','due_at','max_score','status'];
 protected function casts(): array { return ['due_at'=>'datetime','max_score'=>'decimal:2']; }
 public function course(): BelongsTo { return $this->belongsTo(Course::class); }
 public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
 public function submissions(): HasMany { return $this->hasMany(AssignmentSubmission::class); }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}