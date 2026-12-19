<?php

namespace App\Modules\LMS\Models;

use App\Models\Organization;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentReaction extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'reactable_type', 'reactable_id'];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reactable(): MorphTo { return $this->morphTo(); }
}
