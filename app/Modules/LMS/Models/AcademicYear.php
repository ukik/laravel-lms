<?php

namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\AcademicTerm;
use App\Models\TeacherAssignment;
use App\Models\StudentEnrollment;
use App\Models\AttendanceSession;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'start_date',
        'end_date',
        'status',
        'is_current',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class);
    }

    public function teacherAssignments(): HasMany { return $this->hasMany(TeacherAssignment::class); }
    public function studentEnrollments(): HasMany { return $this->hasMany(StudentEnrollment::class); }
    public function attendanceSessions(): HasMany { return $this->hasMany(AttendanceSession::class); }
}
