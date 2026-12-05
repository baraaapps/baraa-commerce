<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    public function run(): void
    {
        // Worker 5 seeds the demo vendor user; fall back to null user_id
        // when the user does not exist yet.
        $vendorUser = User::where('email', 'vendor@baraaapps.com')->first();

        Vendor::updateOrCreate(
            ['slug' => 'elite-store'],
            [
                'user_id' => $vendorUser?->id,
                'name' => 'متجر النخبة',
                'description' => 'متجر متخصص في الإلكترونيات والأجهزة الذكية.',
                'commission_rate' => 0.10,
                'is_active' => true,
                'is_approved' => true,
            ]
        );

        Vendor::updateOrCreate(
            ['slug' => 'elegance-house'],
            [
                'user_id' => null,
                'name' => 'دار الأناقة',
                'description' => 'متجر متخصص في الأزياء والموضة.',
                'commission_rate' => 0.12,
                'is_active' => true,
                'is_approved' => true,
            ]
        );
    }
}
