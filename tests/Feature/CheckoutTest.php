<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected ProductVariant $variant;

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
    }

    protected function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'سلطان البقمي',
            'customer_email' => 'sultan@example.com',
            'customer_phone' => '0551234567',
            'city' => 'Riyadh',
            'address' => 'حي النرجس، شارع الأمير محمد، الرياض',
            'shipping_method' => 'standard',
            'payment_method' => 'mada',
        ], $overrides);
    }

    public function test_checkout_page_shows_form_with_cities_shipping_and_payment_methods(): void
    {
        $response = $this->withSession(['cart' => [$this->variant->id => 2]])
            ->get(route('checkout.show'));

        $response->assertOk();
        $response->assertSee('customer_name');
        $response->assertSee('coupon_code');
        $response->assertSee('الرياض');
        $response->assertSee('جدة');
        $response->assertSee('مدى');
        $response->assertSee('الدفع عند الاستلام');
    }

    public function test_checkout_page_redirects_when_cart_is_empty(): void
    {
        $response = $this->get(route('checkout.show'));

        $response->assertRedirect(route('store.cart'));
    }

    public function test_place_order_with_mada_creates_order_with_correct_totals_and_decrements_stock(): void
    {
        // net 200 + VAT 30 + shipping (Riyadh) 20 = 250
        $response = $this->withSession(['cart' => [$this->variant->id => 2]])
            ->post(route('checkout.place'), $this->checkoutPayload());

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order));

        $this->assertEquals('ORD-'.date('Y').'-0001', $order->number);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals(200.00, (float) $order->subtotal_net);
        $this->assertEquals(0.00, (float) $order->discount);
        $this->assertEquals(30.00, (float) $order->vat_amount);
        $this->assertEquals(20.00, (float) $order->shipping_cost);
        $this->assertEquals(250.00, (float) $order->total);

        $payment = $order->payments()->first();
        $this->assertNotNull($payment);
        $this->assertEquals('mada', $payment->method);
        $this->assertEquals('success', $payment->status);
        $this->assertMatchesRegularExpression('/^PAY-MADA-[A-Z0-9]{8}$/', $payment->reference);

        $this->assertEquals(8, $this->variant->fresh()->stock);
        $this->assertEquals(2, $order->items()->first()->qty);
    }

    public function test_free_shipping_when_net_reaches_300(): void
    {
        // net 400 + VAT 60 + shipping 0 = 460
        $response = $this->withSession(['cart' => [$this->variant->id => 4]])
            ->post(route('checkout.place'), $this->checkoutPayload());

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(400.00, (float) $order->subtotal_net);
        $this->assertEquals(60.00, (float) $order->vat_amount);
        $this->assertEquals(0.00, (float) $order->shipping_cost);
        $this->assertEquals(460.00, (float) $order->total);
    }

    public function test_cod_order_stays_pending_with_pending_cod_payment(): void
    {
        $this->withSession(['cart' => [$this->variant->id => 1]])
            ->post(route('checkout.place'), $this->checkoutPayload(['payment_method' => 'cod']));

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('pending_cod', $order->payment_status);

        $payment = $order->payments()->first();
        $this->assertEquals('cod', $payment->method);
        $this->assertEquals('pending', $payment->status);
        $this->assertMatchesRegularExpression('/^PAY-COD-[A-Z0-9]{8}$/', $payment->reference);
    }

    public function test_coupon_discount_applied_once(): void
    {
        Coupon::create([
            'code' => 'WELCOME10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 100,
            'is_active' => true,
        ]);

        // net 200 − discount 20 = 180; VAT 27; shipping 20; total 227
        $this->withSession(['cart' => [$this->variant->id => 2]])
            ->post(route('checkout.place'), $this->checkoutPayload(['coupon_code' => 'WELCOME10']));

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals('WELCOME10', $order->coupon_code);
        $this->assertEquals(200.00, (float) $order->subtotal_net);
        $this->assertEquals(20.00, (float) $order->discount);
        $this->assertEquals(27.00, (float) $order->vat_amount);
        $this->assertEquals(20.00, (float) $order->shipping_cost);
        $this->assertEquals(227.00, (float) $order->total);

        // The coupon is applied exactly once: discount is 20 (10% of 200),
        // not doubled, and the order total reflects a single application.
        $this->assertEquals(227.00, (float) $order->total);
    }

    public function test_vendor_scoped_coupon_discounts_only_that_vendors_lines_and_records_usage(): void
    {
        $vendor = Vendor::create([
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

        $coupon = Coupon::create([
            'code' => 'ELITE5',
            'type' => 'percent',
            'value' => 5,
            'vendor_id' => $vendor->id,
            'is_active' => true,
        ]);

        // Cart: 2× vendor (net 200) + 1× store product (net 100) = 300.
        // ELITE5 discounts only the vendor lines: 5% of 200 = 10.
        // Net after discount 290; VAT 43.50; Riyadh shipping 20; total 353.50.
        $this->withSession(['cart' => [$vendorVariant->id => 2, $this->variant->id => 1]])
            ->post(route('checkout.place'), $this->checkoutPayload(['coupon_code' => 'ELITE5']));

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals('ELITE5', $order->coupon_code);
        $this->assertEquals(300.00, (float) $order->subtotal_net);
        $this->assertEquals(10.00, (float) $order->discount);
        $this->assertEquals(43.50, (float) $order->vat_amount);
        $this->assertEquals(20.00, (float) $order->shipping_cost);
        $this->assertEquals(353.50, (float) $order->total);

        // The discount lands only on the vendor line; the store line is untouched.
        $vendorLine = $order->items()->where('variant_id', $vendorVariant->id)->first();
        $storeLine = $order->items()->where('variant_id', $this->variant->id)->first();
        $this->assertEquals(190.00, (float) $vendorLine->line_net);
        $this->assertEquals(100.00, (float) $storeLine->line_net);

        // Usage is recorded exactly once.
        $this->assertEquals(1, $coupon->fresh()->used_count);
        $this->assertEquals(1, CouponUsage::where('coupon_id', $coupon->id)->where('order_id', $order->id)->count());
    }

    public function test_place_order_fails_when_qty_exceeds_stock(): void
    {
        $response = $this->withSession(['cart' => [$this->variant->id => 99]])
            ->post(route('checkout.place'), $this->checkoutPayload());

        $response->assertSessionHasErrors('cart');
        $this->assertEquals(0, Order::count());
        $this->assertEquals(10, $this->variant->fresh()->stock);
    }

    public function test_order_page_and_invoice_render(): void
    {
        $this->withSession(['cart' => [$this->variant->id => 2]])
            ->post(route('checkout.place'), $this->checkoutPayload());

        $order = Order::first();
        $this->assertNotNull($order);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('250.00');

        // Invoice renders with the VAT breakdown and the ZATCA QR code.
        $this->get(route('orders.invoice', $order))
            ->assertOk()
            ->assertSee('فاتورة')
            ->assertSee('300000000000003')
            ->assertSee('30.00')
            ->assertSee('<svg', false);
    }

    public function test_account_orders_requires_login(): void
    {
        $this->get(route('account.orders'))->assertRedirect(route('login'));
    }

    public function test_account_orders_lists_users_orders(): void
    {
        $user = User::factory()->create();

        $this->withSession(['cart' => [$this->variant->id => 1]])
            ->actingAs($user)
            ->post(route('checkout.place'), $this->checkoutPayload());

        $order = Order::first();
        $this->assertEquals($user->id, $order->user_id);

        $this->actingAs($user)->get(route('account.orders'))
            ->assertOk()
            ->assertSee($order->number);
    }
}
