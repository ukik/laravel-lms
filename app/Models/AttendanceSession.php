<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class AttendanceSession extends Model {
 protected $fillable=['organization_id','classroom_id','academic_year_id','title','attendance_date','created_by'];
 protected function casts(): array { return ['attendance_date'=>'date']; }
 public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class); }
 public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
 public function records(): HasMany { return $this->hasMany(AttendanceRecord::class); }

    public function organization(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Organization::class); }
    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}