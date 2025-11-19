<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@ecommerce.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '+1234567890',
            'is_active' => true,
        ]);

        // Create Vendors
        User::create([
            'name' => 'Vendor One',
            'email' => 'vendor1@ecommerce.com',
            'password' => Hash::make('password'),
            'role' => 'vendor',
            'phone' => '+1234567891',
            'address' => '123 Vendor Street',
            'city' => 'New York',
            'country' => 'USA',
            'postal_code' => '10001',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Vendor Two',
            'email' => 'vendor2@ecommerce.com',
            'password' => Hash::make('password'),
            'role' => 'vendor',
            'phone' => '+1234567892',
            'address' => '456 Business Ave',
            'city' => 'Los Angeles',
            'country' => 'USA',
            'postal_code' => '90001',
            'is_active' => true,
        ]);

        // Create Customers
        for ($i = 1; $i <= 5; $i++) {
            User::create([
                'name' => "Customer {$i}",
                'email' => "customer{$i}@example.com",
                'password' => Hash::make('password'),
                'role' => 'customer',
                'phone' => "+123456789{$i}",
                'address' => "{$i}00 Customer Road",
                'city' => 'Chicago',
                'country' => 'USA',
                'postal_code' => '60007',
                'is_active' => true,
            ]);
        }

        $this->command->info('Users created successfully!');
    }
}
