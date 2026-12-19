<?php

namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Models\ContentReaction;
use App\Models\CourseDiscussionReply;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CourseDiscussion extends Model
{
    protected $fillable = ['organization_id', 'course_id', 'lesson_id', 'user_id', 'title', 'body', 'status', 'is_pinned'];

    protected function casts(): array
    {
        return ['is_pinned' => 'boolean'];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function lesson(): BelongsTo { return $this->belongsTo(Lesson::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reactions(): MorphMany { return $this->morphMany(ContentReaction::class, 'reactable'); }
    public function replies(): HasMany { return $this->hasMany(CourseDiscussionReply::class, 'discussion_id')->with('user')->latest(); }
}
