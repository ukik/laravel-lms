<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['order_id', 'gateway', 'gateway_reference', 'status', 'currency', 'amount', 'gateway_payload', 'paid_at', 'expires_at'];
    protected $appends = ['effective_status'];

    protected function casts(): array { return ['amount' => 'decimal:2', 'gateway_payload' => 'array', 'paid_at' => 'datetime', 'expires_at' => 'datetime']; }

    public function getEffectiveStatusAttribute(): string
    {
        return $this->status === 'PENDING'
            && $this->expires_at !== null
            && $this->expires_at->lte(now())
                ? 'EXPIRED'
                : $this->status;
    }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}