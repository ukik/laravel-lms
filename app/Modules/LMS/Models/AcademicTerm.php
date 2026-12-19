<?php

namespace App\Modules\LMS\Models;

use App\Models\AcademicYear;
use App\Models\TeacherAssignment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicTerm extends Model
{
    protected $fillable = [
        'academic_year_id',
        'name',
        'sequence',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teacherAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(TeacherAssignment::class); }
}
