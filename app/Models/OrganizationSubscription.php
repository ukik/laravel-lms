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

    protected $appends = ['effective_status'];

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

    public function getEffectiveStatusAttribute(): string
    {
        if (in_array($this->status, ['ACTIVE', 'CANCELLED'], true) && ! $this->hasAccess()) {
            return 'EXPIRED';
        }

        return $this->status;
    }

    public function hasAccess(): bool
    {
        if (! in_array($this->status, ['ACTIVE', 'CANCELLED'], true)
            || $this->starts_at === null
            || $this->starts_at->gt(now())
            || $this->ends_at === null) {
            return false;
        }

        if ($this->ends_at->gt(now())) {
            return true;
        }

        // A scheduled plan takes effect at the current period boundary.
        // Its paid billing interval provides access without a scheduled task.
        if ($this->status === 'ACTIVE'
            && $this->scheduled_plan_id !== null
            && $this->change_effective_at !== null
            && $this->change_effective_at->lte(now())) {
            $days = $this->scheduledPlan?->billing_interval_days;

            return $days !== null
                && $days > 0
                && now()->lt($this->change_effective_at->copy()->addDays($days));
        }

        return false;
    }
}
