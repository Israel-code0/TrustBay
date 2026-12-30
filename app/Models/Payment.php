<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'reference', 'amount', 'currency', 'status', 'channel',
        'paystack_transaction_id', 'gateway_response', 'paid_at',
        'refund_status', 'refund_requested_at', 'refund_note',
    ];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'refund_requested_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getAmountFormattedAttribute(): string
    {
        $symbol = $this->currency === 'NGN' ? '₦' : $this->currency . ' ';

        return $symbol . number_format($this->amount / 100, 2);
    }
}