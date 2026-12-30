<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    use HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'country',
        'business_name',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->business_name ?: $this->name;
    }

    public function favorites()
    {
        return $this->belongsToMany(Listing::class, 'favorites')->withTimestamps();
    }

    public function unreadMessagesCount(): int
    {
        return Message::whereNull('read_at')
            ->where('sender_id', '!=', $this->id)
            ->whereHas('conversation', function ($q) {
                $q->where(fn ($c) => $c->where('buyer_id', $this->id)->orWhere('seller_id', $this->id));
            })
            ->count();
    }

    public function listings()
    {
        return $this->hasMany(Listing::class, 'seller_id');
    }

    public function reportsAgainst()
    {
        return $this->hasMany(Report::class, 'reported_user_id');
    }

    public function blockedUsers()
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    // Did I block this person?
    public function hasBlocked(User $other): bool
    {
        return \Illuminate\Support\Facades\DB::table('blocks')
            ->where('blocker_id', $this->id)
            ->where('blocked_id', $other->id)
            ->exists();
    }

    // Has either of us blocked the other?
    public function hasBlockWith(User $other): bool
    {
        return \Illuminate\Support\Facades\DB::table('blocks')
            ->where(fn ($q) => $q->where('blocker_id', $this->id)->where('blocked_id', $other->id))
            ->orWhere(fn ($q) => $q->where('blocker_id', $other->id)->where('blocked_id', $this->id))
            ->exists();
    }

    public function purchases()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function sales()
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function pendingSalesCount(): int
    {
        return $this->sales()->where('status', 'pending')->count();
    }

    public function walletEntries()
    {
        return $this->hasMany(WalletEntry::class);
    }

    public function walletBalanceKobo(): int
    {
        return (int) $this->walletEntries()->where('currency', 'NGN')->sum('amount');
    }

    // Cancelled, paid-by-card orders where this buyer still has to choose a refund
    public function refundChoicesCount(): int
    {
        return $this->purchases()
            ->where('status', 'cancelled')
            ->whereNotNull('paid_at')
            ->where('payment_method', 'paystack')
            ->whereNull('refund_method')
            ->whereHas('payments', fn ($q) => $q->where('status', 'success'))
            ->count();
    }
}
