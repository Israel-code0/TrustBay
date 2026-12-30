<?php

return [
    // Taken from the seller's side when an order is released
    'commission_percent' => (float) env('COMMISSION_PERCENT', 8),

    // Days after "shipped or ready" before the money is released automatically. 0 turns it off.
    'auto_release_days' => (int) env('AUTO_RELEASE_DAYS', 3),

    // The most an admin can credit to one wallet in one go, in naira
    'max_admin_credit' => (int) env('MAX_ADMIN_CREDIT', 100000),
];