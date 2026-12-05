<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\VatService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds 4 demo orders (pending / confirmed / delivered / cancelled)
 * with real lines — but only when the catalog models/tables exist
 * (worker 1 + 3 own them). Otherwise it skips gracefully.
 */
class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! class_exists(Order::class) || ! class_exists(OrderItem::class)
            || ! class_exists(Product::class)
            || ! Schema::hasTable('orders') || ! Schema::hasTable('order_items')
            || ! Schema::hasTable('products')
        ) {
            return;
        }

        $products = Product::with('vendor')->where('is_active', true)->limit(8)->get();

        if ($products->count() < 8) {
            return;
        }

        $customer = User::where('email', 'customer@baraaapps.com')->first();

        $vat = new VatService();
        $statuses = ['pending', 'confirmed', 'delivered', 'cancelled'];
        $paymentStatuses = ['unpaid', 'paid', 'paid', 'unpaid'];
        // Line pairs deliberately span both vendors (products 1–6 = elite-store,
        // 7–8 = elegance-house) so every vendor has demo orders.
        $pairs = [[0, 1], [2, 6], [4, 7], [5, 6]];

        foreach ($statuses as $i => $status) {
            $picked = collect($pairs[$i])->map(fn ($idx) => $products[$idx])->values();
            $number = 'ORD-2026-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);

            if (Order::where('number', $number)->exists()) {
                continue;
            }

            $subtotalNet = 0.0;
            $lines = [];

            foreach ($picked as $product) {
                $qty = $i + 1;
                $lineNet = round($product->price * $qty, 2);
                $subtotalNet += $lineNet;
                $lines[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'line_net' => $lineNet,
                ];
            }

            $vatAmount = $vat->vatOnNet($subtotalNet);
            $shippingCost = $subtotalNet >= 300 ? 0.0 : 20.0;
            $total = round($subtotalNet + $vatAmount + $shippingCost, 2);

            $order = Order::create([
                'number' => $number,
                'user_id' => $customer?->id,
                'customer_name' => $customer?->name ?? 'عميل تجريبي',
                'customer_email' => $customer?->email ?? 'customer@baraaapps.com',
                'customer_phone' => '0500000000',
                'city' => 'Riyadh',
                'address' => 'حي النرجس، شارع الأمير محمد بن سلمان، الرياض',
                'shipping_method' => 'standard',
                'shipping_cost' => $shippingCost,
                'payment_method' => 'mada',
                'payment_status' => $paymentStatuses[$i],
                'status' => $status,
                'subtotal_net' => $subtotalNet,
                'discount' => 0,
                'vat_amount' => $vatAmount,
                'total' => $total,
                'coupon_code' => null,
                'notes' => 'طلب تجريبي',
            ]);

            foreach ($lines as $line) {
                $lineVat = $vat->vatOnNet($line['line_net']);
                $vendorRate = $line['product']->vendor ? (float) $line['product']->vendor->commission_rate : 0.0;
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'variant_id' => null,
                    'vendor_id' => $line['product']->vendor_id,
                    'name' => $line['product']->name,
                    'sku' => $line['product']->sku,
                    'price' => $line['product']->price,
                    'qty' => $line['qty'],
                    'line_net' => $line['line_net'],
                    'vat_amount' => $lineVat,
                    'line_total' => round($line['line_net'] + $lineVat, 2),
                    'commission_amount' => round($line['line_net'] * $vendorRate, 2),
                ]);
            }
        }
    }
}
