<?php

namespace App\Modules\Billing\Models;

use App\Models\Organization;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSubscription extends Model
{
    protected $fillable = [
        'organization_id', 'subscription_plan_id', 'order_id', 'status',
        'starts_at', 'ends_at', 'trial_ends_at', 'cancelled_at',
        'scheduled_plan_id', 'change_effective_at', 'scheduled_billing_interval_days', 'limit_overrides', 'feature_overrides',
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
            'scheduled_billing_interval_days' => 'integer',
            'limit_overrides' => 'array',
            'feature_overrides' => 'array',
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

    public function effectiveEndsAt()
    {
        if ($this->status === 'ACTIVE'
            && $this->scheduled_plan_id !== null
            && $this->change_effective_at !== null
            && $this->change_effective_at->lte(now())) {
            if ($this->scheduledPlan?->is_permanent) {
                return null;
            }

            $days = $this->scheduled_billing_interval_days ?? $this->scheduledPlan?->billing_interval_days;

            if ($days !== null && $days > 0) {
                return $this->change_effective_at->copy()->addDays($days);
            }
        }

        if ($this->plan?->is_permanent) {
            return null;
        }

        return $this->ends_at;
    }

    public function hasAccess(): bool
    {
        if (! in_array($this->status, ['ACTIVE', 'CANCELLED'], true)
            || $this->starts_at === null
            || $this->starts_at->gt(now())) {
            return false;
        }

        $plan = $this->plan;
        if ($plan?->is_permanent) {
            return true;
        }

        return $this->ends_at !== null
            && ($this->effectiveEndsAt()?->gt(now()) ?? false);
    }
}
