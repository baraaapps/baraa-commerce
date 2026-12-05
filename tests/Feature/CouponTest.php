<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CouponService;
use Database\Seeders\CouponSeeder;
use Database\Seeders\VendorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Worker 5 owns the auth routes; the `auth` middleware redirects
        // guests to route('login'), so stub it until it exists.
        if (! Route::has('login')) {
            Route::get('/login', fn () => response('login', 200))->name('login');
        }

        // Worker 5 owns layouts/admin.blade.php; stub it from a temp view
        // location until it exists so admin coupon pages can render.
        if (! view()->exists('layouts.admin')) {
            $dir = sys_get_temp_dir().'/baraa-commerce-test-views/layouts';
            if (! is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            file_put_contents(
                $dir.'/admin.blade.php',
                '<html lang="ar" dir="rtl"><body>@yield(\'content\')</body></html>'
            );
            app('view')->addLocation(dirname($dir));
        }
    }

    protected function service(): CouponService
    {
        return new CouponService;
    }

    protected function makeCoupon(array $attrs = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'TEST10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'min_order' => 0,
            'vendor_id' => null,
            'usage_limit' => null,
            'used_count' => 0,
            'is_active' => true,
        ], $attrs));
    }

    public function test_percent_discount_on_net_subtotal(): void
    {
        $coupon = $this->makeCoupon(['value' => 10]);

        $this->assertSame(50.0, $this->service()->discountFor($coupon, 500.0, 500.0));
    }

    public function test_percent_discount_is_scoped_to_vendor_net(): void
    {
        $vendor = Vendor::create([
            'name' => 'متجر النخبة', 'slug' => 'elite-store', 'commission_rate' => 0.10,
        ]);
        $coupon = $this->makeCoupon(['code' => 'ELITE5', 'value' => 5, 'vendor_id' => $vendor->id]);

        // Order net 500, but only 200 belongs to this vendor: 5% of 200 = 10.
        $this->assertSame(10.0, $this->service()->discountFor($coupon, 500.0, 200.0));
    }

    public function test_fixed_discount_is_capped_at_scoped_net(): void
    {
        $coupon = $this->makeCoupon(['type' => Coupon::TYPE_FIXED, 'value' => 100]);

        $this->assertSame(60.0, $this->service()->discountFor($coupon, 60.0, 60.0));
        $this->assertSame(100.0, $this->service()->discountFor($coupon, 500.0, 500.0));
    }

    public function test_free_shipping_discount_is_zero_but_flags_shipping_free(): void
    {
        $coupon = $this->makeCoupon(['type' => Coupon::TYPE_FREE_SHIPPING, 'value' => 0]);

        $this->assertSame(0.0, $this->service()->discountFor($coupon, 500.0, 500.0));
        $this->assertTrue($this->service()->isFreeShipping($coupon));

        $percent = $this->makeCoupon(['code' => 'PCT']);
        $this->assertFalse($this->service()->isFreeShipping($percent));
    }

    public function test_validate_accepts_valid_coupon(): void
    {
        $this->makeCoupon(['code' => 'WELCOME10', 'value' => 10, 'min_order' => 100]);

        $result = $this->service()->validate('welcome10', 150.0);

        $this->assertTrue($result['valid']);
        $this->assertNull($result['reason']);
        $this->assertInstanceOf(Coupon::class, $result['coupon']);
    }

    public function test_validate_rejects_unknown_code(): void
    {
        $result = $this->service()->validate('NOPE', 150.0);

        $this->assertFalse($result['valid']);
        $this->assertSame('not_found', $result['reason']);
    }

    public function test_validate_rejects_below_min_order(): void
    {
        $this->makeCoupon(['code' => 'WELCOME10', 'min_order' => 100]);

        $result = $this->service()->validate('WELCOME10', 50.0);

        $this->assertFalse($result['valid']);
        $this->assertSame('min_order', $result['reason']);
    }

    public function test_validate_rejects_expired_coupon(): void
    {
        $this->makeCoupon(['expires_at' => now()->subDay()]);

        $result = $this->service()->validate('TEST10', 150.0);

        $this->assertFalse($result['valid']);
        $this->assertSame('expired', $result['reason']);
    }

    public function test_validate_rejects_not_yet_started_coupon(): void
    {
        $this->makeCoupon(['starts_at' => now()->addDay()]);

        $result = $this->service()->validate('TEST10', 150.0);

        $this->assertFalse($result['valid']);
        $this->assertSame('not_started', $result['reason']);
    }

    public function test_validate_rejects_inactive_coupon(): void
    {
        $this->makeCoupon(['is_active' => false]);

        $result = $this->service()->validate('TEST10', 150.0);

        $this->assertFalse($result['valid']);
        $this->assertSame('inactive', $result['reason']);
    }

    public function test_validate_rejects_when_usage_limit_reached(): void
    {
        $this->makeCoupon(['usage_limit' => 2, 'used_count' => 2]);

        $result = $this->service()->validate('TEST10', 150.0);

        $this->assertFalse($result['valid']);
        $this->assertSame('usage_limit', $result['reason']);
    }

    public function test_validate_rejects_vendor_mismatch(): void
    {
        $vendor = Vendor::create([
            'name' => 'متجر النخبة', 'slug' => 'elite-store', 'commission_rate' => 0.10,
        ]);
        $other = Vendor::create([
            'name' => 'دار الأناقة', 'slug' => 'elegance-house', 'commission_rate' => 0.12,
        ]);
        $this->makeCoupon(['code' => 'ELITE5', 'vendor_id' => $vendor->id]);

        $result = $this->service()->validate('ELITE5', 150.0, $other->id);

        $this->assertFalse($result['valid']);
        $this->assertSame('vendor_mismatch', $result['reason']);

        $ok = $this->service()->validate('ELITE5', 150.0, $vendor->id);
        $this->assertTrue($ok['valid']);
    }

    public function test_validate_rejects_second_coupon_on_same_order(): void
    {
        $this->makeCoupon(['code' => 'WELCOME10']);
        $this->makeCoupon(['code' => 'FREESHIP', 'type' => Coupon::TYPE_FREE_SHIPPING]);

        $result = $this->service()->validate('FREESHIP', 200.0, null, 'WELCOME10');

        $this->assertFalse($result['valid']);
        $this->assertSame('already_applied', $result['reason']);
    }

    public function test_validate_allows_revalidating_same_coupon(): void
    {
        $this->makeCoupon(['code' => 'WELCOME10']);

        $result = $this->service()->validate('WELCOME10', 200.0, null, 'WELCOME10');

        $this->assertTrue($result['valid']);
    }

    public function test_coupon_code_is_stored_uppercase(): void
    {
        $coupon = $this->makeCoupon(['code' => 'lower10']);

        $this->assertSame('LOWER10', $coupon->fresh()->code);
    }

    public function test_coupon_seeder_creates_spec_coupons(): void
    {
        $this->seed(VendorSeeder::class);
        $this->seed(CouponSeeder::class);

        $this->assertDatabaseHas('coupons', ['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'min_order' => 100]);
        $this->assertDatabaseHas('coupons', ['code' => 'FREESHIP', 'type' => 'free_shipping', 'min_order' => 150]);
        $this->assertDatabaseHas('coupons', ['code' => 'ELITE5', 'type' => 'percent', 'value' => 5]);
    }

    public function test_admin_coupon_index_returns_200_for_logged_in_user(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->makeCoupon();

        $this->actingAs($user)
            ->get(route('admin.coupons'))
            ->assertOk()
            ->assertSee('TEST10');
    }

    public function test_customer_is_forbidden_from_admin_coupons(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->get(route('admin.coupons'))
            ->assertForbidden();
    }

    public function test_admin_coupon_guest_is_redirected(): void
    {
        $this->get(route('admin.coupons'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_update_and_delete_coupon(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->post(route('admin.coupons.store'), [
            'code' => 'NEW20',
            'type' => 'percent',
            'value' => 20,
            'min_order' => 50,
            'is_active' => '1',
        ])->assertRedirect(route('admin.coupons'));

        $coupon = Coupon::where('code', 'NEW20')->first();
        $this->assertNotNull($coupon);

        $this->actingAs($user)->put(route('admin.coupons.update', $coupon), [
            'code' => 'NEW20',
            'type' => 'fixed',
            'value' => 30,
            'min_order' => 50,
            'is_active' => '1',
        ])->assertRedirect(route('admin.coupons'));

        $this->assertSame('fixed', $coupon->fresh()->type);
        $this->assertEquals(30, (float) $coupon->fresh()->value);

        $this->actingAs($user)->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons'));

        $this->assertDatabaseMissing('coupons', ['code' => 'NEW20']);
    }
}
