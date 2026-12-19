<?php
namespace App\Modules\LMS\Models;

use App\Models\User;
use App\Models\AttendanceSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AttendanceRecord extends Model {
 protected $fillable=['attendance_session_id','student_id','status','note','marked_by'];
 public function student(): BelongsTo { return $this->belongsTo(User::class,'student_id'); }
 public function session(): BelongsTo { return $this->belongsTo(AttendanceSession::class,'attendance_session_id'); }

    public function marker(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, 'marked_by'); }
}