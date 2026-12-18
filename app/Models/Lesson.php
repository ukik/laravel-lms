<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function videoAsset(): HasOne
    {
        return $this->hasOne(VideoAsset::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function progress(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(LessonProgress::class); }
}