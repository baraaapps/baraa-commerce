<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@baraaapps.com'],
            ['name' => 'مدير المتجر', 'password' => Hash::make('admin123'), 'role' => 'admin'],
        );

        User::updateOrCreate(
            ['email' => 'vendor@baraaapps.com'],
            ['name' => 'متجر النخبة', 'password' => Hash::make('vendor123'), 'role' => 'vendor'],
        );

        User::updateOrCreate(
            ['email' => 'customer@baraaapps.com'],
            ['name' => 'عميل تجريبي', 'password' => Hash::make('customer123'), 'role' => 'customer'],
        );
    }
}
