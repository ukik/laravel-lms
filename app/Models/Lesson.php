<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    protected $fillable = [
        'course_id',
        'title',
        'slug',
        'type',
        'content',
        'video_provider',
        'video_id',
        'duration_seconds',
        'position',
        'is_preview',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_preview' => 'boolean',
        ];
    }

    public function attachments()\n    {\n        return $this->morphMany(Attachment::class, 'attachable');\n    }\n\n    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}