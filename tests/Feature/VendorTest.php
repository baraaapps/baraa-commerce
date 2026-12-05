<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPayout;
use App\Services\CommissionService;
use Database\Seeders\CouponSeeder;
use Database\Seeders\VendorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VendorTest extends TestCase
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
        // location until it exists so vendor pages can render.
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

    protected function makeVendorUser(array $vendorAttrs = []): array
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create(array_merge([
            'user_id' => $user->id,
            'name' => 'متجر الاختبار',
            'slug' => 'test-store',
            'commission_rate' => 0.10,
            'is_active' => true,
            'is_approved' => true,
        ], $vendorAttrs));

        return [$user, $vendor];
    }

    public function test_guest_is_redirected_from_vendor_dashboard(): void
    {
        $this->get(route('vendor.dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_without_vendor_is_redirected_to_registration(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertRedirect(route('vendor.register.show'));
    }

    public function test_customer_is_forbidden_from_vendor_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertForbidden();
    }

    public function test_vendor_dashboard_returns_200_with_kpis(): void
    {
        [$user, $vendor] = $this->makeVendorUser();

        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee($vendor->name)
            ->assertSee('0.00');
    }

    public function test_vendor_products_orders_and_payouts_pages_return_200(): void
    {
        [$user] = $this->makeVendorUser();

        $this->actingAs($user)->get(route('vendor.products'))->assertOk();
        $this->actingAs($user)->get(route('vendor.orders'))->assertOk();
        $this->actingAs($user)->get(route('vendor.payouts'))->assertOk();
    }

    public function test_vendor_registration_creates_unapproved_vendor(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('vendor.register'), [
            'name' => 'متجري الجديد',
            'slug' => 'my-new-store',
            'description' => 'وصف تجريبي',
        ]);

        $response->assertRedirect(route('vendor.dashboard'));

        $vendor = Vendor::where('slug', 'my-new-store')->first();
        $this->assertNotNull($vendor);
        $this->assertSame($user->id, $vendor->user_id);
        $this->assertFalse((bool) $vendor->is_approved);
        $this->assertEquals(0.10, (float) $vendor->commission_rate);
    }

    public function test_vendor_registration_is_rejected_when_user_already_has_vendor(): void
    {
        [$user] = $this->makeVendorUser();

        $this->actingAs($user)->post(route('vendor.register'), [
            'name' => 'متجر آخر',
            'slug' => 'another-store',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->assertNull(Vendor::where('slug', 'another-store')->first());
    }

    public function test_guest_is_redirected_from_vendor_register(): void
    {
        $this->post(route('vendor.register'), [
            'name' => 'x',
            'slug' => 'x',
        ])->assertRedirect(route('login'));
    }

    public function test_commission_rate_defaults_to_ten_percent(): void
    {
        $service = new CommissionService;
        $vendor = new Vendor(['commission_rate' => null]);

        $this->assertSame(0.10, $service->rateFor($vendor));
    }

    public function test_commission_rate_uses_vendor_rate(): void
    {
        $service = new CommissionService;
        [, $vendor] = $this->makeVendorUser(['commission_rate' => 0.12]);

        $this->assertSame(0.12, $service->rateFor($vendor));
    }

    public function test_record_payout_creates_pending_payout(): void
    {
        $service = new CommissionService;
        [, $vendor] = $this->makeVendorUser();

        $payout = $service->recordPayout($vendor, 123.45);

        $this->assertInstanceOf(VendorPayout::class, $payout);
        $this->assertSame($vendor->id, $payout->vendor_id);
        $this->assertEquals(123.45, (float) $payout->amount);
        $this->assertSame('pending', $payout->status);
        $this->assertDatabaseHas('vendor_payouts', [
            'vendor_id' => $vendor->id,
            'amount' => 123.45,
        ]);
    }

    public function test_commission_for_item_is_ten_percent_of_net(): void
    {
        if (! class_exists(\App\Models\OrderItem::class)) {
            $this->markTestSkipped('OrderItem model (worker 3) does not exist yet.');
        }

        $service = new CommissionService;
        [, $vendor] = $this->makeVendorUser(['commission_rate' => 0.10]);

        $item = new \App\Models\OrderItem([
            'vendor_id' => $vendor->id,
            'line_net' => 1000.00,
        ]);

        $this->assertSame(100.0, $service->commissionFor($item));
    }

    public function test_commission_for_store_owned_item_is_zero(): void
    {
        if (! class_exists(\App\Models\OrderItem::class)) {
            $this->markTestSkipped('OrderItem model (worker 3) does not exist yet.');
        }

        $service = new CommissionService;

        $item = new \App\Models\OrderItem([
            'vendor_id' => null,
            'line_net' => 1000.00,
        ]);

        $this->assertSame(0.0, $service->commissionFor($item));
    }

    public function test_vendor_seeder_creates_both_vendors(): void
    {
        $this->seed(VendorSeeder::class);

        $this->assertDatabaseHas('vendors', ['slug' => 'elite-store', 'name' => 'متجر النخبة']);
        $this->assertDatabaseHas('vendors', ['slug' => 'elegance-house', 'name' => 'دار الأناقة']);
        $this->assertEquals(0.12, (float) Vendor::where('slug', 'elegance-house')->first()->commission_rate);
    }

    public function test_vendor_seeder_links_vendor_user_when_present(): void
    {
        $user = User::factory()->create(['email' => 'vendor@baraaapps.com']);

        $this->seed(VendorSeeder::class);

        $this->assertSame($user->id, Vendor::where('slug', 'elite-store')->first()->user_id);
    }

    public function test_vendor_seeder_falls_back_to_null_user_when_absent(): void
    {
        $this->seed(VendorSeeder::class);

        $this->assertNull(Vendor::where('slug', 'elite-store')->first()->user_id);
    }

    public function test_coupon_seeder_links_elite5_to_elite_store(): void
    {
        $this->seed(VendorSeeder::class);
        $this->seed(CouponSeeder::class);

        $elite = Vendor::where('slug', 'elite-store')->first();
        $coupon = \App\Models\Coupon::where('code', 'ELITE5')->first();

        $this->assertNotNull($coupon);
        $this->assertSame($elite->id, $coupon->vendor_id);
    }
}
