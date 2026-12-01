<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        SuperAdmin::updateOrCreate(
            ['email' => 'admin@leadflow.in'],
            [
                'name' => 'Lead365 Admin',
                'email' => 'admin@lead365.in',
                'phone' => '9999999999',
                'password' => Hash::make('Admin@123'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        $this->command->info('✅ Super Admin created:');
        $this->command->info('   EmaiIlluminate\Contracts\Container\BindingResolutionException
vendor/laravel/framework/src/Illuminate/Container/Container.php:1124
Target class [plan.integration] does not exist.

LARAVEL
12.67.0
PHP
8.3.35
UNHANDLED
CODE 0
500
GET
https://lead365.in/google-adsl: admin@lead365.in');
        $this->command->info('   Password: Admin@123');
    }
}