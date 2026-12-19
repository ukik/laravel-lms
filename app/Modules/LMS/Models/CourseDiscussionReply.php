<?php

namespace App\Modules\LMS\Models;

use App\Models\ContentReaction;
use App\Models\CourseDiscussion;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CourseDiscussionReply extends Model
{
    protected $fillable = ['discussion_id', 'user_id', 'body'];

    public function reactions(): MorphMany { return $this->morphMany(ContentReaction::class, 'reactable'); }
    public function discussion(): BelongsTo { return $this->belongsTo(CourseDiscussion::class, 'discussion_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
