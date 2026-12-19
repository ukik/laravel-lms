<?php

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Models\Order;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'item_type', 'item_id', 'name', 'quantity', 'unit_price', 'total', 'metadata'];
    protected function casts(): array { return ['unit_price' => 'decimal:2', 'total' => 'decimal:2', 'metadata' => 'array']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}