<?php

namespace App\Modules\LMS\Models;

use App\Models\OrganizationSubscription;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price', 'currency', 'billing_interval_days', 'features', 'max_members', 'max_courses', 'is_active'];
    protected function casts(): array { return ['price' => 'decimal:2', 'features' => 'array', 'is_active' => 'boolean']; }
    public function subscriptions(): HasMany { return $this->hasMany(OrganizationSubscription::class); }
}