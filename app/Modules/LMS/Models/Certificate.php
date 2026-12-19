<?php

namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\CourseEnrollment;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    protected $fillable = [
        'organization_id', 'course_enrollment_id', 'user_id',
        'certificate_number', 'verification_code', 'student_name',
        'course_title', 'organization_name', 'issued_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(CourseEnrollment::class, 'course_enrollment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
