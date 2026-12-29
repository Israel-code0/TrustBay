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
        'pending' => 'Awaiting seller',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped or ready',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    // Inline styles, so badges don't depend on the Tailwind build
    public const STATUS_STYLES = [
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
        'status', 'cancelled_by',
        'confirmed_at', 'shipped_at', 'completed_at', 'cancelled_at',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'ready_from' => 'date',
        'ready_to' => 'date',
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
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

    public function getReadyLabelAttribute(): ?string
    {
        if (! $this->ready_from || ! $this->ready_to) {
            return null;
        }

        return ReadyWindow::format($this->ready_from, $this->ready_to);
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

    public function getAdminStatusLabelAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return $this->cancelled_by === 'seller' ? 'Declined by seller' : 'Cancelled by buyer';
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
}