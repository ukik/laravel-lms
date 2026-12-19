<?php

namespace App\Modules\LMS\Models;

use App\Models\CourseDiscussion;
use App\Models\CourseDiscussionReply;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseDiscussionReport extends Model
{
    protected $fillable = [
        'organization_id', 'discussion_id', 'target_type', 'target_id', 'target_content', 'open_report_key', 'reply_id', 'reporter_id',
        'reviewer_id', 'reason', 'details', 'status', 'resolution_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function discussion(): BelongsTo { return $this->belongsTo(CourseDiscussion::class); }
    public function reply(): BelongsTo { return $this->belongsTo(CourseDiscussionReply::class); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewer_id'); }
}