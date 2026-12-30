<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    // How each refund state is shown to the admin
    public const REFUND_BADGES = [
        'pending' => [
            'label' => 'Card refund in progress',
            'style' => 'background:#fef3c7;color:#92400e;',
            'kind' => 'progress',
            'help' => 'Paystack accepted the refund and is waiting for the bank or card processor.',
        ],
        'processing' => [
            'label' => 'Card refund in progress',
            'style' => 'background:#fef3c7;color:#92400e;',
            'kind' => 'progress',
            'help' => 'The processor has received the refund. It is not complete yet.',
        ],
        'processed' => [
            'label' => 'Card refund successful',
            'style' => 'background:#dcfce7;color:#166534;',
            'kind' => 'success',
            'help' => 'Paystack processed the refund. The customer may still wait up to 10 business days to see it.',
        ],
        'failed' => [
            'label' => 'Card refund FAILED',
            'style' => 'background:#fee2e2;color:#991b1b;',
            'kind' => 'failed',
            'help' => 'The refund did not go through and no money reached the customer. Retry it, or credit the buyer\'s wallet instead.',
        ],
        'needs_attention' => [
            'label' => 'Card refund needs attention',
            'style' => 'background:#ffedd5;color:#9a3412;',
            'kind' => 'attention',
            'help' => 'Paystack needs the customer\'s bank account details to finish this refund. Open the transaction in your Paystack dashboard, enter them and retry.',
        ],
        'converted' => [
            'label' => 'Failed, credited to wallet',
            'style' => 'background:#dbeafe;color:#1e40af;',
            'kind' => 'success',
            'help' => 'The card refund failed, so the buyer was credited in their wallet instead.',
        ],
    ];

    protected $fillable = [
        'order_id', 'reference', 'amount', 'currency', 'status', 'channel',
        'paystack_transaction_id', 'gateway_response', 'paid_at',
        'refund_status', 'refund_reference', 'refund_paystack_id',
        'refund_requested_at', 'refund_expected_at', 'refund_updated_at', 'refund_note',
    ];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'refund_requested_at' => 'datetime',
        'refund_expected_at' => 'datetime',
        'refund_updated_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getAmountFormattedAttribute(): string
    {
        $symbol = $this->currency === 'NGN' ? '₦' : $this->currency . ' ';

        return $symbol . number_format($this->amount / 100, 2);
    }

    public function getRefundBadgeAttribute(): ?array
    {
        return self::REFUND_BADGES[$this->refund_status] ?? null;
    }
}