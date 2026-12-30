<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LedgerTransaction extends Model
{
    use HasUuids;

    protected $fillable = ['idempotency_key', 'type', 'order_id', 'payment_id', 'description'];

    protected static function booted(): void
    {
        // The ledger is append-only: records are never edited or deleted
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function entries()
    {
        return $this->hasMany(LedgerEntry::class, 'transaction_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}