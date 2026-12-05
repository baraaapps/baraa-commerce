<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected ProductVariant $variant;
    protected OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'إلكترونيات',
            'slug' => 'electronics',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'سماعات بلوتوث',
            'slug' => 'bluetooth-headphones',
            'description' => 'سماعات لاسلكية',
            'price' => 100,
            'sku' => 'PROD-001',
            'stock' => 0,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'PROD-001-BLACK',
            'name' => 'أسود',
            'price' => 100,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->orders = new OrderService(new ShippingService);

        // Start the (array) session so CartService can hold the cart.
        $session = app('session');
        if (! $session->isStarted()) {
            $session->start();
        }
    }

    protected function fillCart(int $qty): void
    {
        app(CartService::class)->add($this->variant->id, $qty);
    }

    protected function customerData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'سلطان البقمي',
            'customer_email' => 'sultan@example.com',
            'customer_phone' => '0551234567',
            'address' => 'حي النرجس، الرياض',
        ], $overrides);
    }

    protected function makeOrder(int $qty = 2, string $payment = 'mada'): Order
    {
        $this->fillCart($qty);

        return $this->orders->createFromCart(
            $this->customerData(),
            'Riyadh',
            'standard',
            $payment,
        );
    }

    public function test_order_totals_net_vat_shipping(): void
    {
        // net 200 + VAT 30 + shipping 20 = 250
        $order = $this->makeOrder(2);

        $this->assertEquals(200.00, (float) $order->subtotal_net);
        $this->assertEquals(30.00, (float) $order->vat_amount);
        $this->assertEquals(20.00, (float) $order->shipping_cost);
        $this->assertEquals(250.00, (float) $order->total);
        $this->assertEquals('pending', $order->status);
        $this->assertMatchesRegularExpression('/^ORD-\d{4}-\d{4}$/', $order->number);

        $item = $order->items()->first();
        $this->assertEquals(200.00, (float) $item->line_net);
        $this->assertEquals(30.00, (float) $item->vat_amount);
        $this->assertEquals(230.00, (float) $item->line_total);
    }

    public function test_free_shipping_threshold_at_exactly_300_net(): void
    {
        // net 300 + VAT 45 + shipping 0 = 345
        $order = $this->makeOrder(3);

        $this->assertEquals(300.00, (float) $order->subtotal_net);
        $this->assertEquals(0.00, (float) $order->shipping_cost);
        $this->assertEquals(345.00, (float) $order->total);
    }

    public function test_shipping_rate_varies_by_city(): void
    {
        $shipping = new ShippingService;

        $this->assertEquals(20.0, $shipping->priceFor('standard', 'Riyadh', 100));
        $this->assertEquals(25.0, $shipping->priceFor('standard', 'Jeddah', 100));
        $this->assertEquals(35.0, $shipping->priceFor('standard', 'Abha', 100));
        $this->assertEquals(35.0, $shipping->priceFor('standard', 'UnknownCity', 100));
        $this->assertEquals(0.0, $shipping->priceFor('standard', 'Riyadh', 300));
    }

    public function test_stock_decrement_on_create_and_restore_on_cancel(): void
    {
        $order = $this->makeOrder(2);
        $this->assertEquals(8, $this->variant->fresh()->stock);

        $this->orders->cancel($order);

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(10, $this->variant->fresh()->stock);
    }

    public function test_cancel_from_shipped_is_illegal(): void
    {
        $order = $this->makeOrder(1);
        $this->orders->transition($order, 'confirmed');
        $this->orders->transition($order, 'shipped');

        $this->expectException(\InvalidArgumentException::class);
        $this->orders->cancel($order);
    }

    public function test_illegal_status_transition_throws(): void
    {
        $order = $this->makeOrder(1);

        $this->expectException(\InvalidArgumentException::class);
        $this->orders->transition($order, 'shipped'); // pending → shipped is not allowed
    }

    public function test_valid_status_transitions(): void
    {
        $order = $this->makeOrder(1);

        $this->orders->transition($order, 'confirmed');
        $this->assertEquals('confirmed', $order->fresh()->status);

        $this->orders->transition($order, 'shipped');
        $this->assertEquals('shipped', $order->fresh()->status);

        $this->orders->transition($order, 'delivered');
        $this->assertEquals('delivered', $order->fresh()->status);
    }

    public function test_return_restores_stock_and_creates_return_record(): void
    {
        $order = $this->makeOrder(2);
        $this->orders->transition($order, 'confirmed');
        $this->orders->transition($order, 'shipped');
        $this->orders->transition($order, 'delivered');
        $this->assertEquals(8, $this->variant->fresh()->stock);

        $item = $order->items()->first();
        $return = $this->orders->returnOrder($order, [$item->id]);

        $this->assertEquals('returned', $order->fresh()->status);
        $this->assertEquals(10, $this->variant->fresh()->stock);
        $this->assertEquals($order->id, $return->order_id);
        $this->assertEquals($item->id, $return->order_item_id);
        $this->assertEquals(2, $return->qty);
        $this->assertEquals(230.00, (float) $return->refund_amount);
        $this->assertEquals('pending', $return->status);
    }

    public function test_return_of_non_delivered_order_throws(): void
    {
        $order = $this->makeOrder(1);
        $item = $order->items()->first();

        $this->expectException(\InvalidArgumentException::class);
        $this->orders->returnOrder($order, [$item->id]);
    }

    public function test_apple_pay_payment_record(): void
    {
        $order = $this->makeOrder(1, 'apple_pay');

        $this->assertEquals('paid', $order->payment_status);
        $payment = $order->payments()->first();
        $this->assertEquals('apple_pay', $payment->method);
        $this->assertEquals('success', $payment->status);
        $this->assertMatchesRegularExpression('/^PAY-APPLEPAY-[A-Z0-9]{8}$/', $payment->reference);
        $this->assertEquals((float) $order->total, (float) $payment->amount);
    }

    public function test_unknown_payment_method_throws(): void
    {
        $this->fillCart(1);

        $this->expectException(\InvalidArgumentException::class);
        $this->orders->createFromCart($this->customerData(), 'Riyadh', 'standard', 'bitcoin');
    }

    public function test_empty_cart_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->orders->createFromCart($this->customerData(), 'Riyadh', 'standard', 'mada');
    }

    public function test_vendor_line_records_commission_and_store_line_records_zero(): void
    {
        $vendor = \App\Models\Vendor::create([
            'name' => 'متجر النخبة',
            'slug' => 'elite-store',
            'commission_rate' => 0.10,
            'is_active' => true,
            'is_approved' => true,
        ]);

        $vendorProduct = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => Category::first()->id,
            'name' => 'ساعة ذكية',
            'slug' => 'smart-watch',
            'description' => 'ساعة ذكية',
            'price' => 100,
            'sku' => 'PROD-002',
            'stock' => 0,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $vendorVariant = ProductVariant::create([
            'product_id' => $vendorProduct->id,
            'sku' => 'PROD-002-BLACK',
            'name' => 'أسود',
            'price' => 100,
            'stock' => 10,
            'is_active' => true,
        ]);

        app(CartService::class)->add($vendorVariant->id, 2);
        app(CartService::class)->add($this->variant->id, 1);

        $order = $this->orders->createFromCart($this->customerData(), 'Riyadh', 'standard', 'mada');

        $vendorLine = $order->items()->where('variant_id', $vendorVariant->id)->first();
        $storeLine = $order->items()->where('variant_id', $this->variant->id)->first();

        $this->assertEquals(20.00, (float) $vendorLine->commission_amount); // 10% of 200
        $this->assertEquals(0.00, (float) $storeLine->commission_amount);
    }
}
