<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    public const REASONS = [
        'scam' => 'Scam or fraud',
        'prohibited' => 'Prohibited or illegal item',
        'misleading' => 'Fake, misleading or wrong details',
        'harassment' => 'Harassment or abusive messages',
        'other' => 'Something else',
    ];

    protected $fillable = [
        'reporter_id', 'reported_user_id', 'listing_id', 'listing_title',
        'reason', 'details', 'status', 'handled_by', 'handled_at', 'admin_note',
    ];

    protected $casts = ['handled_at' => 'datetime'];

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}