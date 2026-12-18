<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@pastanafisa.id'],
            [
                'name' => 'Admin Keuangan',
                'role' => 'Admin',
                'password' => Hash::make('password123'),
                'avatar' => null,
            ]
        );

        User::updateOrCreate(
            ['email' => 'owner@pastanafisa.id'],
            [
                'name' => 'Owner Pasta Nafisa',
                'role' => 'Owner',
                'password' => Hash::make('password123'),
                'avatar' => null,
            ]
        );
    }
}

