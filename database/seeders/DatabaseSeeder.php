<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Order: users first, then vendors/coupons, then catalog, then orders.
     * Each module seeder is guarded by class_exists so seeding still runs
     * while other modules are being built.
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);

        if (class_exists(VendorSeeder::class)) {
            $this->call(VendorSeeder::class);
        }

        if (class_exists(CouponSeeder::class)) {
            $this->call(CouponSeeder::class);
        }

        if (class_exists(CatalogSeeder::class)) {
            $this->call(CatalogSeeder::class);
        }

        $this->call(OrderSeeder::class);
    }
}
