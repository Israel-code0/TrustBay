<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    use HasUuids;

    protected $fillable = [
        'seller_id', 'category_id', 'title', 'description',
        'price', 'currency', 'condition', 'status', 'city', 'quantity',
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

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}