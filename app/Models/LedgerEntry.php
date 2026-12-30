<?php

namespace App\Models;

use App\Services\LedgerService;
use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    protected $fillable = ['transaction_id', 'account', 'user_id', 'amount', 'currency'];

    protected $casts = ['amount' => 'integer'];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function transaction()
    {
        return $this->belongsTo(LedgerTransaction::class, 'transaction_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getAccountLabelAttribute(): string
    {
        return LedgerService::LABELS[$this->account] ?? $this->account;
    }
}