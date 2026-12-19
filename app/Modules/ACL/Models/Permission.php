<?php

namespace App\Modules\ACL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    public const SCOPE_GLOBAL = 'GLOBAL';
    public const SCOPE_ORGANIZATION = 'ORGANIZATION';

    protected $fillable = ['scope', 'name', 'description'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
