<?php

namespace App\Modules\Social\Models;

use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSocialSetting extends Model
{
    protected $fillable = ['user_id', 'is_discoverable', 'allow_friend_requests'];

    protected function casts(): array
    {
        return [
            'is_discoverable' => 'boolean',
            'allow_friend_requests' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
