<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['order_id', 'gateway', 'gateway_reference', 'status', 'currency', 'amount', 'gateway_payload', 'paid_at', 'expires_at'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'gateway_payload' => 'array', 'paid_at' => 'datetime', 'expires_at' => 'datetime']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}