<?php

namespace App\Modules\LMS\Models;

use App\Models\AcademicYear;
use App\Models\User;
use App\Models\Classroom;
use App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrollment extends Model
{
    protected $fillable = [
        'organization_id',
        'academic_year_id',
        'student_id',
        'classroom_id',
        'enrolled_at',
        'status',
    ];

    protected function casts(): array
    {
        return ['enrolled_at' => 'date'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
