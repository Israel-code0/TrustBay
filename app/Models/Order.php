<?php

namespace App\Models;

use App\Support\ReadyWindow;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasUuids;

    public const STATUS_LABELS = [
        'awaiting_payment' => 'Awaiting payment',
        'pending' => 'Awaiting seller',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped or ready',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    // Inline styles, so badges don't depend on the Tailwind build
    public const STATUS_STYLES = [
        'awaiting_payment' => 'background:#fee2e2;color:#991b1b;',
        'pending' => 'background:#fef3c7;color:#92400e;',
        'confirmed' => 'background:#dbeafe;color:#1e40af;',
        'shipped' => 'background:#ede9fe;color:#5b21b6;',
        'completed' => 'background:#dcfce7;color:#166534;',
        'cancelled' => 'background:#e5e7eb;color:#374151;',
    ];

    protected $fillable = [
        'listing_id', 'buyer_id', 'seller_id', 'listing_title', 'quantity',
        'unit_price', 'total', 'currency', 'delivery_method', 'recipient_name',
        'phone', 'address', 'city', 'note', 'ready_from', 'ready_to',
        'ready_min_days', 'ready_max_days', 'status', 'payment_method',
        'refund_method', 'refunded_at', 'cancelled_by',
        'paid_at', 'payment_expires_at',
        'confirmed_at', 'shipped_at', 'completed_at', 'cancelled_at',
        'commission_kobo', 'seller_earning_kobo', 'released_at', 'completion_type',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'ready_from' => 'date',
        'ready_to' => 'date',
        'paid_at' => 'datetime',
        'payment_expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_number ??= 'ORD-' . Str::upper(Str::random(8));
        });
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->buyer_id, $this->seller_id], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusStyleAttribute(): string
    {
        return self::STATUS_STYLES[$this->status] ?? '';
    }

    public function getAdminStatusLabelAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return match ($this->cancelled_by) {
                'seller' => 'Declined by seller',
                'system' => 'Expired (unpaid)',
                default => 'Cancelled by buyer',
            };
        }

        return $this->status_label;
    }

    // Still open, but the promised ready date has passed
    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, ['pending', 'confirmed', 'shipped'], true)
            && $this->ready_to
            && $this->ready_to->lt(now()->startOfDay());
    }

    // "from 12th to 18th of January", or null for orders placed before this feature
    public function getReadyLabelAttribute(): ?string
    {
        if (! $this->ready_from || ! $this->ready_to) {
            return null;
        }

        return ReadyWindow::format($this->ready_from, $this->ready_to);
    }

    /**
     * Put the items back on sale. Call this inside a database transaction.
     */
    public function releaseStock(): void
    {
        if (! $this->listing_id) {
            return;
        }

        $listing = Listing::whereKey($this->listing_id)->lockForUpdate()->first();

        if (! $listing) {
            return;
        }

        $wasSoldOut = $listing->quantity < 1;
        $listing->quantity += $this->quantity;

        if ($wasSoldOut && $listing->status === 'sold') {
            $listing->status = 'active';
        }

        $listing->save();
    }

    public function formatMoney($amount): string
    {
        $symbol = $this->currency === 'NGN' ? '₦' : $this->currency . ' ';

        return $symbol . number_format((float) $amount, 2);
    }

    public function getTotalFormattedAttribute(): string
    {
        return $this->formatMoney($this->total);
    }

    public function getUnitPriceFormattedAttribute(): string
    {
        return $this->formatMoney($this->unit_price);
    }

    // What the buyer actually paid, in kobo. Zero for unpaid orders and orders from before payments existed.
    public function getPaidKoboAttribute(): int
    {
        if ($this->payment_method === 'wallet') {
            return $this->paid_at ? (int) round(((float) $this->total) * 100) : 0;
        }

        $payment = $this->payments->where('status', 'success')->sortBy('paid_at')->first();

        return $payment ? (int) $payment->amount : 0;
    }

    public function getPaidFormattedAttribute(): string
    {
        return $this->formatMoney($this->paid_kobo / 100);
    }

    // Cancelled after a card payment, and the buyer has not yet chosen a refund
    public function getNeedsRefundChoiceAttribute(): bool
    {
        return $this->status === 'cancelled'
            && $this->paid_at
            && $this->payment_method === 'paystack'
            && $this->refund_method === null
            && $this->paid_kobo > 0;
    }

    // A single "what happened to the refund" summary, for admin screens
    public function getRefundStateAttribute(): ?array
    {
        if ($this->refund_method === 'wallet') {
            return ['label' => 'Refunded to wallet', 'style' => 'background:#dcfce7;color:#166534;', 'kind' => 'success'];
        }

        $payment = $this->payments->first(fn ($p) => $p->refund_status);
        $badge = $payment?->refund_badge;

        if ($badge) {
            return $badge;
        }

        if ($this->needs_refund_choice) {
            return ['label' => 'Waiting for buyer to choose', 'style' => 'background:#e5e7eb;color:#374151;', 'kind' => 'waiting'];
        }

        return null;
    }

    // The day the money is released on its own, if the buyer does nothing
    public function getAutoReleaseAtAttribute(): ?\Illuminate\Support\Carbon
    {
        $days = (int) config('marketplace.auto_release_days');

        if ($this->status !== 'shipped' || ! $this->shipped_at || $days < 1) {
            return null;
        }

        return $this->shipped_at->copy()->addDays($days);
    }

    // What the seller will get once the order is released, in kobo
    public function getEstimatedEarningKoboAttribute(): int
    {
        $gross = $this->paid_kobo;

        return $gross - \App\Support\Commission::forKobo($gross);
    }
}