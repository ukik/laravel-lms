<?php

namespace App\Modules\LMS\Models;

use App\Models\Lesson;
use App\Models\User;
use App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoAsset extends Model
{
    protected $fillable = [
        'organization_id', 'lesson_id', 'uploaded_by', 'disk',
        'path', 'original_name', 'mime_type', 'size',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
