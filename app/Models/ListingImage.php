<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingImage extends Model
{
    protected $fillable = ['listing_id', 'path'];

    public function images()
    {
        return $this->hasMany(ListingImage::class);
    }

    public function getPriceFormattedAttribute(): string
    {
        $symbol = $this->currency === 'NGN' ? '₦' : $this->currency . ' ';
        return $symbol . number_format($this->price_minor / 100, 2);
    }
}