<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSubscription extends Model
{
    protected $fillable = [
        'organization_id', 'subscription_plan_id', 'order_id', 'status',
        'starts_at', 'ends_at', 'trial_ends_at', 'cancelled_at',
        'scheduled_plan_id', 'change_effective_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'change_effective_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function plan(): BelongsTo { return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id'); }
    public function scheduledPlan(): BelongsTo { return $this->belongsTo(SubscriptionPlan::class, 'scheduled_plan_id'); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    public function hasAccess(): bool
    {
        return in_array($this->status, ['ACTIVE', 'CANCELLED'], true)
            && $this->starts_at !== null
            && $this->starts_at->lte(now())
            && $this->ends_at !== null
            && $this->ends_at->gt(now());
    }
}
