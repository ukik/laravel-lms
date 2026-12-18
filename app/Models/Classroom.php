<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Classroom extends Model
{
    protected $fillable = ['organization_id', 'grade_level_id', 'name', 'code', 'capacity', 'status'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function studentEnrollments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(StudentEnrollment::class); }
    public function attendanceSessions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(AttendanceSession::class); }
    public function teacherAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(TeacherAssignment::class); }
    public function announcements(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Announcement::class); }
}
