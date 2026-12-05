<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'type' => Coupon::TYPE_PERCENT,
                'value' => 10,
                'min_order' => 100,
                'vendor_id' => null,
                'usage_limit' => null,
                'used_count' => 0,
                'is_active' => true,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'FREESHIP'],
            [
                'type' => Coupon::TYPE_FREE_SHIPPING,
                'value' => 0,
                'min_order' => 150,
                'vendor_id' => null,
                'usage_limit' => null,
                'used_count' => 0,
                'is_active' => true,
            ]
        );

        // Vendor-scoped: look the vendor up by slug, never hardcode ids.
        $elite = Vendor::where('slug', 'elite-store')->first();

        Coupon::updateOrCreate(
            ['code' => 'ELITE5'],
            [
                'type' => Coupon::TYPE_PERCENT,
                'value' => 5,
                'min_order' => 0,
                'vendor_id' => $elite?->id,
                'usage_limit' => null,
                'used_count' => 0,
                'is_active' => true,
            ]
        );
    }
}
