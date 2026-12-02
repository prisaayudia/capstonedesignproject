<?php

namespace Database\Seeders;

use App\Models\Platform;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        $platforms = [
            [
                'name' => 'ShopeeFood',
                'code' => 'shopeefood',
                'badge_color' => '#EE4D2D',
                'bg_color' => '#FFF1ED',
                'icon' => 'fa-shopping-bag',
                'status' => 'active',
            ],
            [
                'name' => 'GoFood',
                'code' => 'gofood',
                'badge_color' => '#00AA13',
                'bg_color' => '#F0FDF4',
                'icon' => 'fa-motorcycle',
                'status' => 'active',
            ],
            [
                'name' => 'GrabFood',
                'code' => 'grabfood',
                'badge_color' => '#00B14F',
                'bg_color' => '#F0FDF4',
                'icon' => 'fa-utensils',
                'status' => 'active',
            ],
        ];

        foreach ($platforms as $p) {
            Platform::updateOrCreate(['code' => $p['code']], $p);
        }
    }
}

