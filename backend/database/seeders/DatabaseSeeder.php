<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin User
        User::create([
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@ictservice.local',
            'password' => Hash::make('password123'),
            'role_id' => 1, // admin
            'division' => 'ORD-ICTU',
            'is_active' => true,
        ]);

        // Create IT Personnel Users
        User::create([
            'first_name' => 'John',
            'last_name' => 'Tech',
            'email' => 'it1@ictservice.local',
            'password' => Hash::make('password123'),
            'role_id' => 2, // it_personnel
            'division' => 'ORD-ICTU',
            'is_active' => true,
        ]);

        User::create([
            'first_name' => 'Jane',
            'last_name' => 'Support',
            'email' => 'it2@ictservice.local',
            'password' => Hash::make('password123'),
            'role_id' => 2, // it_personnel
            'division' => 'ORD-ICTU',
            'is_active' => true,
        ]);

        // Create Regular User
        User::create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'user@ictservice.local',
            'password' => Hash::make('password123'),
            'role_id' => 3, // user
            'division' => 'AD-Proper',
            'is_active' => true,
        ]);
    }
}
