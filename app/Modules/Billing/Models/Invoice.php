<?php

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Models\Order;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = ['invoice_number', 'order_id', 'status', 'currency', 'subtotal', 'discount_total', 'total', 'issued_at', 'due_at', 'paid_at'];
    protected $appends = ['effective_status'];

    protected function casts(): array { return ['subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'total' => 'decimal:2', 'issued_at' => 'datetime', 'due_at' => 'datetime', 'paid_at' => 'datetime']; }

    public function getEffectiveStatusAttribute(): string
    {
        return $this->status === 'UNPAID'
            && $this->due_at !== null
            && $this->due_at->lte(now())
                ? 'OVERDUE'
                : $this->status;
    }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}