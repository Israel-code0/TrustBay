<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletEntry extends Model
{
    protected $fillable = [
        'user_id', 'type', 'amount', 'currency', 'order_id', 'created_by',
        'description', 'reason', 'idempotency_key',
    ];

    protected $casts = ['amount' => 'integer'];

    protected static function booted(): void
    {
        // The wallet history is append-only: entries are never edited or deleted
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getAmountFormattedAttribute(): string
    {
        $symbol = $this->currency === 'NGN' ? '₦' : $this->currency . ' ';
        $sign = $this->amount < 0 ? '-' : '+';

        return $sign . $symbol . number_format(abs($this->amount) / 100, 2);
    }
}