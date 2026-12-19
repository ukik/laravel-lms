<?php

namespace App\Modules\LMS\Models;

use App\Models\AcademicYear;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Models\Subject;
use App\Models\Classroom;
use App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAssignment extends Model
{
    protected $fillable = [
        'organization_id',
        'academic_year_id',
        'academic_term_id',
        'teacher_id',
        'subject_id',
        'classroom_id',
        'status',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
