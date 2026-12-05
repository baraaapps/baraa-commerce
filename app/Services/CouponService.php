<?php

namespace App\Services;

use App\Models\Coupon;

class CouponService
{
    /**
     * Validate a coupon code against an order.
     *
     * @param  string  $code               Coupon code (case-insensitive)
     * @param  float   $netSubtotal        Order net subtotal (after other discounts)
     * @param  int|null $vendorId          Vendor scope of the order lines being discounted, if any
     * @param  string|null $existingCouponCode Code already applied to this order (one coupon per order)
     * @return array{valid: bool, reason: ?string, coupon: ?Coupon}
     */
    public function validate(string $code, float $netSubtotal, ?int $vendorId = null, ?string $existingCouponCode = null): array
    {
        $code = mb_strtoupper(trim($code));

        // One coupon per order.
        if ($existingCouponCode !== null && $existingCouponCode !== '' && mb_strtoupper(trim($existingCouponCode)) !== $code) {
            return ['valid' => false, 'reason' => 'already_applied', 'coupon' => null];
        }

        $coupon = Coupon::where('code', $code)->first();

        if ($coupon === null) {
            return ['valid' => false, 'reason' => 'not_found', 'coupon' => null];
        }

        if (! $coupon->is_active) {
            return ['valid' => false, 'reason' => 'inactive', 'coupon' => $coupon];
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return ['valid' => false, 'reason' => 'not_started', 'coupon' => $coupon];
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            return ['valid' => false, 'reason' => 'expired', 'coupon' => $coupon];
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return ['valid' => false, 'reason' => 'usage_limit', 'coupon' => $coupon];
        }

        if ((float) $coupon->min_order > 0 && $netSubtotal < (float) $coupon->min_order) {
            return ['valid' => false, 'reason' => 'min_order', 'coupon' => $coupon];
        }

        if ($coupon->vendor_id !== null && $vendorId !== null && (int) $coupon->vendor_id !== (int) $vendorId) {
            return ['valid' => false, 'reason' => 'vendor_mismatch', 'coupon' => $coupon];
        }

        return ['valid' => true, 'reason' => null, 'coupon' => $coupon];
    }

    /**
     * Discount amount for a coupon.
     *
     * Percent applies to the scoped net (vendor-scoped = only that vendor's
     * lines, otherwise the whole net subtotal). Fixed is capped at the scoped
     * net. Free-shipping coupons return 0 discount (they zero shipping via
     * isFreeShipping()).
     */
    public function discountFor(Coupon $coupon, float $netSubtotal, float $vendorNetSubtotal): float
    {
        $scopedNet = $coupon->vendor_id !== null ? $vendorNetSubtotal : $netSubtotal;

        return match ($coupon->type) {
            Coupon::TYPE_PERCENT => round($scopedNet * ((float) $coupon->value / 100), 2),
            Coupon::TYPE_FIXED => round(min((float) $coupon->value, $scopedNet), 2),
            Coupon::TYPE_FREE_SHIPPING => 0.0,
            default => 0.0,
        };
    }

    public function isFreeShipping(Coupon $coupon): bool
    {
        return $coupon->type === Coupon::TYPE_FREE_SHIPPING;
    }
}
