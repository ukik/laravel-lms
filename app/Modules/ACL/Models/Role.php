<?php

namespace App\Modules\ACL\Models;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SCOPE_GLOBAL = 'GLOBAL';
    public const SCOPE_ORGANIZATION = 'ORGANIZATION';

    protected $fillable = ['organization_id', 'scope', 'name', 'label', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function globalUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'global_role_user')->withTimestamps();
    }
}
