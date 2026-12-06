<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HotelSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('hotel.seed_users', []) as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'role_name' => $userData['role_name'],
                    'password' => Hash::make($userData['password']),
                ]
            );
        }
    }
}