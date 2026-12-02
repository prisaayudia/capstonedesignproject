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
                'name' => 'Nafisa Admin',
                'role' => 'Manajer Marketing Pasta Nafisa',
                'password' => Hash::make('password123'),
                'avatar' => null,
            ]
        );
    }
}

