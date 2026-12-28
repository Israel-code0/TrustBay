<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingImage extends Model
{
    protected $fillable = ['listing_id', 'path', 'thumb_path'];

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    // Old photos have no thumbnail yet, so they fall back to the full image
    public function getThumbUrlAttribute(): string
    {
        return asset('storage/' . ($this->thumb_path ?: $this->path));
    }
}