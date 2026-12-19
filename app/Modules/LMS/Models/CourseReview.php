<?php

namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\Course;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseReview extends Model
{
    protected $fillable = [
        'organization_id', 'course_id', 'user_id', 'rating', 'review',
        'teacher_response', 'responded_by', 'responded_at',
    ];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'responded_at' => 'datetime'];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function responder(): BelongsTo { return $this->belongsTo(User::class, 'responded_by'); }
}
