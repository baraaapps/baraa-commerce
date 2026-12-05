<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderReturn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public const VAT_RATE = 0.15;

    /** Allowed status transitions. */
    public const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    public function __construct(
        protected ShippingService $shipping = new ShippingService,
        protected PaymentService $payments = new PaymentService,
    ) {
    }

    private static function round2(float $value): float
    {
        return round($value, 2, PHP_ROUND_HALF_UP);
    }

    public static function vatOnNet(float $net): float
    {
        return self::round2($net * self::VAT_RATE);
    }

    /**
     * Create an order from the current cart: validates stock, decrements stock
     * in a DB transaction, computes net / VAT / shipping / discount / total,
     * creates the order + items + payment record, and clears the cart.
     */
    public function createFromCart(
        array $customerData,
        string $city,
        string $shippingMethodId,
        string $paymentMethod,
        ?string $couponCode = null,
    ): Order {
        /** @var CartService $cart */
        $cart = app(CartService::class);
        $items = $cart->items();

        if ($items->isEmpty()) {
            throw new \InvalidArgumentException('السلة فارغة، لا يمكن إتمام الطلب.');
        }

        // Validate stock before touching anything.
        foreach ($items as $item) {
            $variant = $item['variant'];

            if (! $variant->is_active) {
                throw new \InvalidArgumentException("المنتج «{$variant->name}» غير متاح حالياً.");
            }

            if ($item['qty'] > $variant->stock) {
                throw new \InvalidArgumentException("الكمية المطلوبة من «{$variant->name}» تتجاوز المخزون المتاح.");
            }
        }

        $subtotalNet = self::round2($items->sum(fn ($item) => $item['variant']->price * $item['qty']));

        $coupon = $this->resolveCoupon($couponCode, $subtotalNet, $items);
        $discount = $coupon['discount'];
        $netAfterDiscount = self::round2($subtotalNet - $discount);

        $shippingCost = $coupon['free_shipping']
            ? 0.0
            : $this->shipping->priceFor($shippingMethodId, $city, $netAfterDiscount);

        // Per-line nets + vendor scope. A vendor-scoped coupon discounts
        // only that vendor's lines; store-wide coupons discount every line.
        // The discount is allocated proportionally across the scoped lines
        // so per-line VAT adds up to the order VAT (last scoped line takes
        // the rounding remainder).
        $rawLines = [];
        foreach ($items as $item) {
            $rawLines[] = [
                'variant' => $item['variant'],
                'qty' => $item['qty'],
                'line_net' => self::round2($item['variant']->price * $item['qty']),
                'vendor_id' => $item['variant']->product?->vendor_id,
            ];
        }
        $scopeVendorId = $coupon['scope_vendor_id'];
        $scopedLines = array_filter($rawLines, fn ($l) => $scopeVendorId === null || (int) $l['vendor_id'] === (int) $scopeVendorId);
        $scopedTotal = self::round2(array_sum(array_column($scopedLines, 'line_net')));
        $scopedCount = count($scopedLines);

        $lines = [];
        $allocated = 0.0;
        $scopedSeen = 0;
        foreach ($rawLines as $raw) {
            $inScope = $scopeVendorId === null || (int) $raw['vendor_id'] === (int) $scopeVendorId;
            if ($inScope) {
                $scopedSeen++;
                $share = $scopedSeen === $scopedCount
                    ? self::round2($discount - $allocated)
                    : self::round2($discount * ($scopedTotal > 0 ? $raw['line_net'] / $scopedTotal : 0));
                $allocated = self::round2($allocated + $share);
            } else {
                $share = 0.0;
            }
            $lineNetAfter = self::round2($raw['line_net'] - $share);
            $lineVat = self::vatOnNet($lineNetAfter);
            $lines[] = [
                'variant' => $raw['variant'],
                'qty' => $raw['qty'],
                'line_net' => $lineNetAfter,
                'vat_amount' => $lineVat,
                'line_total' => self::round2($lineNetAfter + $lineVat),
            ];
        }

        $vatAmount = self::round2(array_sum(array_column($lines, 'vat_amount')));
        $total = self::round2($netAfterDiscount + $vatAmount + $shippingCost);

        return DB::transaction(function () use (
            $customerData, $city, $shippingMethodId, $paymentMethod,
            $subtotalNet, $discount, $netAfterDiscount, $shippingCost,
            $vatAmount, $total, $coupon, $lines, $cart,
        ) {
            $sequence = Order::query()->lockForUpdate()->count() + 1;

            $order = Order::create([
                'number' => sprintf('ORD-%s-%04d', date('Y'), $sequence),
                'user_id' => Auth::id(),
                'customer_name' => $customerData['customer_name'],
                'customer_email' => $customerData['customer_email'],
                'customer_phone' => $customerData['customer_phone'],
                'city' => $city,
                'address' => $customerData['address'],
                'shipping_method' => $shippingMethodId,
                'shipping_cost' => $shippingCost,
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'status' => 'pending',
                'subtotal_net' => $subtotalNet,
                'discount' => $discount,
                'vat_amount' => $vatAmount,
                'total' => $total,
                'coupon_code' => $coupon['code'],
                'notes' => $customerData['notes'] ?? null,
            ]);

            // Record coupon usage with the order (one row per order).
            if ($coupon['coupon'] instanceof \App\Models\Coupon) {
                $coupon['coupon']->increment('used_count');

                if (class_exists(\App\Models\CouponUsage::class)) {
                    \App\Models\CouponUsage::create([
                        'coupon_id' => $coupon['coupon']->id,
                        'order_id' => $order->id,
                        'user_id' => Auth::id(),
                    ]);
                }
            }

            foreach ($lines as $line) {
                $variant = $line['variant'];
                $product = $variant->product;
                $vendor = $product?->vendor;

                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'variant_id' => $variant->id,
                    'vendor_id' => $product?->vendor_id,
                    'name' => $product?->name ?? $variant->name,
                    'sku' => $variant->sku,
                    'price' => $variant->price,
                    'qty' => $line['qty'],
                    'line_net' => $line['line_net'],
                    'vat_amount' => $line['vat_amount'],
                    'line_total' => $line['line_total'],
                    'commission_amount' => app(CommissionService::class)->forLine($line['line_net'], $vendor),
                ]);

                $variant->decrement('stock', $line['qty']);
            }

            $this->payments->pay($order, $paymentMethod, $customerData['payment_data'] ?? []);

            $cart->clear();

            return $order->fresh();
        });
    }

    public function transition(Order $order, string $to): void
    {
        $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw new \InvalidArgumentException(
                "لا يمكن نقل الطلب من الحالة «{$order->status}» إلى «{$to}»."
            );
        }

        $order->update(['status' => $to]);
    }

    public function cancel(Order $order): void
    {
        if (! in_array($order->status, ['pending', 'confirmed'], true)) {
            throw new \InvalidArgumentException(
                "لا يمكن إلغاء الطلب وهو في الحالة «{$order->status}»."
            );
        }

        DB::transaction(function () use ($order) {
            $this->restoreStock($order);
            $this->transition($order, 'cancelled');
        });
    }

    /**
     * Return the given order items (full quantities). Restores stock for the
     * returned items and moves a delivered order to `returned`.
     */
    public function returnOrder(Order $order, array $itemIds): OrderReturn
    {
        if ($order->status !== 'delivered') {
            throw new \InvalidArgumentException('لا يمكن إرجاع طلب ليس في حالة «تم التوصيل».');
        }

        if (empty($itemIds)) {
            throw new \InvalidArgumentException('حدد منتجاً واحداً على الأقل للإرجاع.');
        }

        $lastReturn = null;

        DB::transaction(function () use ($order, $itemIds, &$lastReturn) {
            $items = $order->items()->whereIn('id', $itemIds)->get();

            if ($items->isEmpty()) {
                throw new \InvalidArgumentException('لا توجد عناصر مطابقة في هذا الطلب.');
            }

            foreach ($items as $item) {
                $lastReturn = OrderReturn::create([
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'qty' => $item->qty,
                    'status' => 'pending',
                    'refund_amount' => $item->line_total,
                ]);

                if ($item->variant_id) {
                    $item->variant?->increment('stock', $item->qty);
                }
            }

            $this->transition($order, 'returned');
        });

        return $lastReturn;
    }

    /** Restore variant stock for every item of the order. */
    protected function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->variant_id) {
                $item->variant?->increment('stock', $item->qty);
            }
        }
    }

    /**
     * Resolve a coupon code to a discount.
     *
     * A vendor-scoped coupon validates and discounts against that vendor's
     * net only (not the whole order net), so e.g. ELITE5 discounts only
     * «متجر النخبة» lines. Usage is recorded by createFromCart inside the
     * order transaction, not here.
     *
     * @return array{discount: float, free_shipping: bool, code: ?string, coupon: ?\App\Models\Coupon, scope_vendor_id: ?int}
     */
    protected function resolveCoupon(?string $code, float $netSubtotal, $items): array
    {
        $none = ['discount' => 0.0, 'free_shipping' => false, 'code' => null, 'coupon' => null, 'scope_vendor_id' => null];

        if ($code === null || trim($code) === '') {
            return $none;
        }

        $code = strtoupper(trim($code));

        // Per-vendor net subtotals from the cart lines.
        $vendorNets = [];
        foreach ($items as $item) {
            $lineNet = self::round2($item['variant']->price * $item['qty']);
            $key = $item['variant']->product?->vendor_id ?? 'store';
            $vendorNets[$key] = self::round2(($vendorNets[$key] ?? 0.0) + $lineNet);
        }

        if (class_exists(CouponService::class)) {
            $service = app(CouponService::class);

            // Look the coupon up first so a vendor-scoped coupon validates
            // against its own vendor's net, not the whole order net.
            $couponModel = \App\Models\Coupon::where('code', $code)->first();
            $scopeVendorId = $couponModel?->vendor_id !== null ? (int) $couponModel->vendor_id : null;
            $scopedNet = $scopeVendorId !== null ? ($vendorNets[$scopeVendorId] ?? 0.0) : $netSubtotal;

            $result = $service->validate($code, $scopedNet, $scopeVendorId);

            if (! ($result['valid'] ?? false) || empty($result['coupon'])) {
                return $none;
            }

            $coupon = $result['coupon'];

            return [
                'discount' => self::round2($service->discountFor($coupon, $netSubtotal, $scopedNet)),
                'free_shipping' => $service->isFreeShipping($coupon),
                'code' => $coupon->code,
                'coupon' => $coupon,
                'scope_vendor_id' => $scopeVendorId,
            ];
        }

        if (! class_exists(\App\Models\Coupon::class)) {
            return $none;
        }

        $coupon = \App\Models\Coupon::where('code', $code)->first();

        if (! $coupon || ! $coupon->is_active) {
            return $none;
        }

        $scopeVendorId = $coupon->vendor_id !== null ? (int) $coupon->vendor_id : null;
        $scopedNet = $scopeVendorId !== null ? ($vendorNets[$scopeVendorId] ?? 0.0) : $netSubtotal;

        if ($coupon->min_order && $scopedNet < (float) $coupon->min_order) {
            return $none;
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return $none;
        }

        if ($coupon->expires_at && now()->greaterThan($coupon->expires_at)) {
            return $none;
        }

        if ($coupon->starts_at && now()->lessThan($coupon->starts_at)) {
            return $none;
        }

        $discount = match ($coupon->type) {
            'percent' => self::round2($scopedNet * (float) $coupon->value / 100),
            'fixed' => min((float) $coupon->value, $scopedNet),
            default => 0.0,
        };

        return [
            'discount' => $discount,
            'free_shipping' => $coupon->type === 'free_shipping',
            'code' => $coupon->code,
            'coupon' => $coupon,
            'scope_vendor_id' => $scopeVendorId,
        ];
    }
}
