<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    use HasUuids;

    // What sellers can choose. Counted in calendar days.
    public const READY_OPTIONS = [
        '0-1' => ['min' => 0, 'max' => 1, 'label' => 'Within 1 day'],
        '1-2' => ['min' => 1, 'max' => 2, 'label' => '1 to 2 days'],
        '3-5' => ['min' => 3, 'max' => 5, 'label' => '3 to 5 days'],
        '7-14' => ['min' => 7, 'max' => 14, 'label' => '1 to 2 weeks'],
        '14-21' => ['min' => 14, 'max' => 21, 'label' => '2 to 3 weeks'],
    ];

    protected $fillable = [
        'seller_id', 'category_id', 'title', 'description',
        'price', 'quantity', 'currency', 'condition', 'status', 'city',
        'ready_min_days', 'ready_max_days',
    ];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ListingImage::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getPriceFormattedAttribute(): string
    {
        $symbol = $this->currency === 'NGN' ? '₦' : $this->currency . ' ';
        return $symbol . number_format((float) $this->price, 2);
    }

    public function getIsSoldOutAttribute(): bool
    {
        return $this->status === 'sold' || $this->quantity < 1;
    }

    public function getStockLabelAttribute(): string
    {
        return $this->is_sold_out ? 'Out of stock' : $this->quantity . ' in stock';
    }

    public function getStockColorAttribute(): string
    {
        if ($this->is_sold_out) {
            return 'text-red-600';
        }

        return $this->quantity <= 3 ? 'text-amber-600' : 'text-green-700';
    }

    public function getReadyKeyAttribute(): string
    {
        return $this->ready_min_days . '-' . $this->ready_max_days;
    }

    public function getReadyLabelAttribute(): string
    {
        return self::READY_OPTIONS[$this->ready_key]['label']
            ?? "{$this->ready_min_days} to {$this->ready_max_days} days";
    }

    /**
     * The earliest and latest dates the order should be ready if placed at $start.
     * Returns [from, to].
     */
    public function readyWindow(?CarbonInterface $start = null): array
    {
        $start = ($start ?? now())->copy()->startOfDay();

        return [
            $start->copy()->addDays($this->ready_min_days),
            $start->copy()->addDays($this->ready_max_days),
        ];
    }
}