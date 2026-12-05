<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Vendor;
use App\Models\VendorPayout;

class CommissionService
{
    public const DEFAULT_RATE = 0.10;

    /** Vendor's commission rate, default 0.10. */
    public function rateFor(Vendor $vendor): float
    {
        return (float) ($vendor->commission_rate ?? self::DEFAULT_RATE);
    }

    /** Item net × vendor rate; 0 when the item is store-owned (no vendor). */
    public function commissionFor(OrderItem $item): float
    {
        if ($item->vendor_id === null) {
            return 0.0;
        }

        $vendor = $item->vendor ?? Vendor::find($item->vendor_id);

        if ($vendor === null) {
            return 0.0;
        }

        return round((float) $item->line_net * $this->rateFor($vendor), 2);
    }

    /** Commission for a not-yet-created line: line net × vendor rate (0 when store-owned). */
    public function forLine(float $lineNet, ?Vendor $vendor): float
    {
        if ($vendor === null) {
            return 0.0;
        }

        return round($lineNet * $this->rateFor($vendor), 2);
    }

    /** Record a payout owed to the vendor (status pending until paid). */
    public function recordPayout(Vendor $vendor, float $amount): VendorPayout
    {
        return VendorPayout::create([
            'vendor_id' => $vendor->id,
            'amount' => round($amount, 2),
            'status' => 'pending',
        ]);
    }
}
