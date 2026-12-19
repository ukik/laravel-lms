<?php

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Models\Order;
use App\Modules\Billing\Models\PaymentEvent;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = ['order_id', 'gateway', 'payment_method', 'gateway_reference', 'status', 'currency', 'amount', 'gateway_payload', 'paid_at', 'expires_at', 'proof_path', 'transfer_reference', 'submitted_at', 'reviewed_by', 'reviewed_at', 'rejection_reason'];
    protected $appends = ['effective_status'];

    protected function casts(): array { return ['amount' => 'decimal:2', 'gateway_payload' => 'array', 'paid_at' => 'datetime', 'expires_at' => 'datetime', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime']; }

    public function getEffectiveStatusAttribute(): string
    {
        return in_array($this->status, ['PENDING', 'REVIEW'])
            && $this->expires_at !== null
            && $this->expires_at->lte(now())
                ? 'EXPIRED'
                : $this->status;
    }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function events(): HasMany { return $this->hasMany(PaymentEvent::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}