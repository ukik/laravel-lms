<?php

namespace App\Modules\Billing\Models;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Billing\Models\OrderItem;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['order_number', 'organization_id', 'user_id', 'type', 'status', 'currency', 'subtotal', 'discount_total', 'total', 'expires_at', 'paid_at', 'subscription_activated_at'];
    protected $appends = ['effective_status'];

    protected function casts(): array { return ['subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'total' => 'decimal:2', 'expires_at' => 'datetime', 'paid_at' => 'datetime', 'subscription_activated_at' => 'datetime']; }

    public function getEffectiveStatusAttribute(): string
    {
        return $this->isExpired() ? 'EXPIRED' : $this->status;
    }

    public function isExpired(): bool
    {
        return $this->status === 'PENDING'
            && $this->expires_at !== null
            && $this->expires_at->lte(now());
    }

    public function isPayable(): bool
    {
        return $this->status === 'PENDING'
            && $this->expires_at !== null
            && $this->expires_at->gt(now());
    }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function invoice(): HasOne { return $this->hasOne(Invoice::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
}