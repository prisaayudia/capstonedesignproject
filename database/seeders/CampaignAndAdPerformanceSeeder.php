<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\AdPerformance;
use App\Models\Platform;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CampaignAndAdPerformanceSeeder extends Seeder
{
    public function run(): void
    {
        $shopee = Platform::where('code', 'shopeefood')->first();
        $gofood = Platform::where('code', 'gofood')->first();
        $grab = Platform::where('code', 'grabfood')->first();

        // 64 campaigns data with specific targets and profiles
        $campaignData = [
            // SHOPEEFOOD (24 campaigns, Spend: Rp 21.500.000, Rev: Rp 104.275.000, Orders: 2.410)
            [
                'platform_id' => $shopee->id,
                'code' => 'AAD-SPF-01',
                'name' => 'Pasta Mentai Fiesta Weekend',
                'menu' => 'Pasta Mentai Supreme',
                'objective' => 'Promo Bundling Akhir Pekan',
                'target' => 'Segmen Pelajar & Pekerja Muda',
                'budget' => 13000000,
                'spend' => 12450000,
                'revenue' => 64740000,
                'impressions' => 640000,
                'clicks' => 32400,
                'orders' => 1480,
            ],
            [
                'platform_id' => $shopee->id,
                'code' => 'AAD-SPF-02',
                'name' => 'Spaghetti Carbonara Creamy Delight Combo',
                'menu' => 'Spaghetti Carbonara Box',
                'objective' => 'Diskon Jam Makan Siang',
                'target' => 'Pekerja Kantor 22-35 Tahun',
                'budget' => 9500000,
                'spend' => 9100000,
                'revenue' => 42765000,
                'impressions' => 290000,
                'clicks' => 12180,
                'orders' => 940,
            ],
            [
                'platform_id' => $shopee->id,
                'code' => 'CMP-SHP-0821',
                'name' => 'Shopee Bundling Dinner Pasta Nafisa Family 2',
                'menu' => 'Family Pasta Feast',
                'objective' => 'Promo Bundling Malam',
                'target' => 'Keluarga & Group Order',
                'budget' => 3500000,
                'spend' => 3200000,
                'revenue' => 19584000,
                'impressions' => 142000,
                'clicks' => 8520,
                'orders' => 467,
            ],
            [
                'platform_id' => $shopee->id,
                'code' => 'CMP-SHP-1712',
                'name' => 'Shopee Lunch Box Regular Carbonara Smoked Beef',
                'menu' => 'Carbonara Smoked Beef',
                'objective' => 'Ala Carte Lunch Regular',
                'target' => 'Pekerja Kantoran Area CBD',
                'budget' => 3000000,
                'spend' => 2800000,
                'revenue' => 10920000,
                'impressions' => 110000,
                'clicks' => 5500,
                'orders' => 256,
            ],
            [
                'platform_id' => $shopee->id,
                'code' => 'AAD-SPF-03',
                'name' => 'Truffle Gourmet Sensations Promo',
                'menu' => 'Truffle Gourmet Pasta',
                'objective' => 'High Ticket Customer Acquisition',
                'target' => 'Gourmet Food Enthusiast',
                'budget' => 3500000,
                'spend' => 3100000,
                'revenue' => 12710000,
                'impressions' => 98000,
                'clicks' => 4116,
                'orders' => 245,
            ],
        ];

        // Generate the remaining ShopeeFood campaigns (up to 24)
        $shopeeMenus = ['Fettuccine Creamy Cheese', 'Penne Arrabbiata', 'Fusilli Tuna Supreme', 'Baked Macaroni Cheese', 'Spaghetti Aglio Olio Garlic', 'Spicy Bolognese Beef'];
        for ($i = 6; $i <= 24; $i++) {
            $menuName = $shopeeMenus[($i - 6) % count($shopeeMenus)];
            $campaignData[] = [
                'platform_id' => $shopee->id,
                'code' => sprintf('AAD-SPF-%02d', $i),
                'name' => "Shopee {$menuName} Promo #" . ($i - 5),
                'menu' => $menuName,
                'objective' => 'Rotasi Menu & Awareness',
                'target' => 'Pelanggan Setia ShopeeFood',
                'budget' => 1000000,
                'spend' => rand(400000, 850000),
                'revenue' => rand(1800000, 4200000),
                'impressions' => rand(15000, 45000),
                'clicks' => rand(800, 2200),
                'orders' => rand(35, 90),
            ];
        }

        // GOFOOD (22 campaigns, Spend: Rp 17.250.000, Rev: Rp 74.175.000, Orders: 1.640)
        $campaignData = array_merge($campaignData, [
            [
                'platform_id' => $gofood->id,
                'code' => 'AAD-GFD-01',
                'name' => 'Promo Gajian Super Deals (Bolognese + Lemon Tea)',
                'menu' => 'Bolognese Signature',
                'objective' => 'Payday Super Deals',
                'target' => 'Area Perkantoran Sudirman & TB Simatupang',
                'budget' => 10500000,
                'spend' => 9800000,
                'revenue' => 44100000,
                'impressions' => 420000,
                'clicks' => 20160,
                'orders' => 1020,
            ],
            [
                'platform_id' => $gofood->id,
                'code' => 'AAD-GFD-04',
                'name' => 'Lasagna Supreme Weekend Feasts',
                'menu' => 'Beef Lasagna Gourmet',
                'objective' => 'Weekend Dinner Special',
                'target' => 'Keluarga & Group Order',
                'budget' => 11800000,
                'spend' => 11200000,
                'revenue' => 53760000,
                'impressions' => 400500,
                'clicks' => 22800,
                'orders' => 1150,
            ],
            [
                'platform_id' => $gofood->id,
                'code' => 'AAD-GFD-02',
                'name' => 'Late Night Pasta Cravings (Diskon 25%)',
                'menu' => 'Macaroni & Cheese',
                'objective' => 'Late Night Delivery',
                'target' => 'Pukul 20:00 - 23:00 Outlet Tebet & Serpong',
                'budget' => 7500000,
                'spend' => 7282500,
                'revenue' => 28400000,
                'impressions' => 210000,
                'clicks' => 7920,
                'orders' => 680,
            ],
            [
                'platform_id' => $gofood->id,
                'code' => 'CMP-GF-9014',
                'name' => 'GoFood Flash Sale Weekend Special Truffle Beef',
                'menu' => 'Truffle Beef Signature',
                'objective' => 'Flash Sale Weekend',
                'target' => 'Penikmat Gourmet GoFood',
                'budget' => 5000000,
                'spend' => 4500000,
                'revenue' => 24300000,
                'impressions' => 180000,
                'clicks' => 9000,
                'orders' => 555,
            ],
            [
                'platform_id' => $gofood->id,
                'code' => 'AAD-GFD-12',
                'name' => 'Spicy Mac & Cheese Midnight Cravings',
                'menu' => 'Spicy Mac & Cheese',
                'objective' => 'Night Munch Foodies',
                'target' => 'Mahasiswa & Gen Z',
                'budget' => 8000000,
                'spend' => 7500000,
                'revenue' => 21940000,
                'impressions' => 210000,
                'clicks' => 7920,
                'orders' => 650,
            ],
        ]);

        $gofoodMenus = ['Spaghetti Brulee Melt', 'Smoked Beef Fettuccine', 'Lasagna Mini Box', 'Aglio Olio Prawn', 'Creamy Chicken Pesto'];
        for ($i = 6; $i <= 22; $i++) {
            $menuName = $gofoodMenus[($i - 6) % count($gofoodMenus)];
            $campaignData[] = [
                'platform_id' => $gofood->id,
                'code' => sprintf('AAD-GFD-%02d', $i),
                'name' => "GoFood {$menuName} Promo #" . ($i - 5),
                'menu' => $menuName,
                'objective' => 'Jam Sibuk Makan Siang GoFood',
                'target' => 'Pekerja Kantor Radius 5km',
                'budget' => 1200000,
                'spend' => rand(450000, 950000),
                'revenue' => rand(1900000, 3900000),
                'impressions' => rand(18000, 48000),
                'clicks' => rand(900, 2400),
                'orders' => rand(40, 95),
            ];
        }

        // GRABFOOD (18 campaigns, Spend: Rp 10.000.000, Rev: Rp 36.050.000, Orders: 770)
        $campaignData = array_merge($campaignData, [
            [
                'platform_id' => $grab->id,
                'code' => 'AAD-GRB-01',
                'name' => 'Flash Sale GrabFood Makan Siang Ekspres',
                'menu' => 'Spaghetti Bolognese Express',
                'objective' => 'Makan Siang Ekspres GrabFood',
                'target' => 'Radius 7km Jabodetabek',
                'budget' => 7000000,
                'spend' => 6750000,
                'revenue' => 24500000,
                'impressions' => 260000,
                'clicks' => 10920,
                'orders' => 700,
            ],
            [
                'platform_id' => $grab->id,
                'code' => 'AAD-GRB-08',
                'name' => 'Pasta Lovers Free Delivery',
                'menu' => 'Pasta Box Family',
                'objective' => 'Sponsored Merchant Radius 5km',
                'target' => 'Keluarga & Residential',
                'budget' => 9800000,
                'spend' => 9500000,
                'revenue' => 40850000,
                'impressions' => 380000,
                'clicks' => 17100,
                'orders' => 870,
            ],
            [
                'platform_id' => $grab->id,
                'code' => 'CMP-GB-4112',
                'name' => 'GrabFood Penjualan Reguler Spicy Tuna Aglio Olio',
                'menu' => 'Spicy Tuna Aglio Olio',
                'objective' => 'Menu Siang Ala Carte',
                'target' => 'Pekerja Wanita 20-35 Tahun',
                'budget' => 2600000,
                'spend' => 2400000,
                'revenue' => 9000000,
                'impressions' => 90000,
                'clicks' => 3780,
                'orders' => 208,
            ],
            [
                'platform_id' => $grab->id,
                'code' => 'CMP-GB-0222',
                'name' => 'GrabFood Brand Awareness Jangkauan Luas Pasta Nafisa',
                'menu' => 'All Signature Menus',
                'objective' => 'Brand Awareness Jangkauan Luas',
                'target' => 'Non-Targeted Radius 10km (Broad)',
                'budget' => 3200000,
                'spend' => 3000000,
                'revenue' => 5550000,
                'impressions' => 135000,
                'clicks' => 5130,
                'orders' => 163,
            ],
        ]);

        $grabMenus = ['Fettuccine Carbonara', 'Macaroni Schotel Classic', 'Beef Penne Creamy', 'Cheesy Ravioli Bites'];
        for ($i = 5; $i <= 18; $i++) {
            $menuName = $grabMenus[($i - 5) % count($grabMenus)];
            $campaignData[] = [
                'platform_id' => $grab->id,
                'code' => sprintf('AAD-GRB-%02d', $i),
                'name' => "GrabFood {$menuName} Promo #" . ($i - 4),
                'menu' => $menuName,
                'objective' => 'Delivery Promo Radius 5km',
                'target' => 'Pekerja & Rumah Tangga',
                'budget' => 1000000,
                'spend' => rand(350000, 750000),
                'revenue' => rand(1200000, 2700000),
                'impressions' => rand(15000, 35000),
                'clicks' => rand(600, 1600),
                'orders' => rand(25, 60),
            ];
        }

        // Now save all 64 campaigns and generate 30 days of performance records
        $today = Carbon::today();
        $startDate = $today->copy()->subDays(29);

        // Also reference October 2024 dates if needed
        $octStart = Carbon::create(2024, 10, 1);
        $octEnd = Carbon::create(2024, 10, 30);

        foreach ($campaignData as $c) {
            $campaign = Campaign::updateOrCreate(
                ['campaign_code' => $c['code']],
                [
                    'platform_id' => $c['platform_id'],
                    'name' => $c['name'],
                    'product_menu' => $c['menu'],
                    'objective' => $c['objective'],
                    'target_audience' => $c['target'],
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $today->toDateString(),
                    'budget' => $c['budget'],
                    'status' => 'active',
                    'notes' => 'Kampanye terverifikasi sinkronisasi otomatis hub Pasta Nafisa',
                ]
            );

            // Distribute spend, revenue, impressions, clicks, orders over the past 30 days
            $totalSpend = $c['spend'];
            $totalRev = $c['revenue'];
            $totalImp = $c['impressions'];
            $totalClk = $c['clicks'];
            $totalOrd = $c['orders'];

            // Generate daily distribution with peaks on weekends and paydays (25-27)
            for ($d = 0; $d < 30; $d++) {
                $currentDate = $startDate->copy()->addDays($d);
                $dayOfMonth = $currentDate->day;
                $isWeekend = in_array($currentDate->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY]);
                $isPayday = ($dayOfMonth >= 25 && $dayOfMonth <= 27);

                $weight = 1.0;
                if ($isPayday) $weight = 2.4;
                elseif ($isWeekend) $weight = 1.7;
                elseif ($currentDate->dayOfWeek == Carbon::FRIDAY) $weight = 1.3;

                // Base daily proportion
                $baseProp = ($weight / 42.0); // approx sum of weights ~ 42

                $dailySpend = round($totalSpend * $baseProp, 2);
                $dailyRev = round($totalRev * $baseProp, 2);
                $dailyImp = (int) round($totalImp * $baseProp);
                $dailyClk = (int) round($totalClk * $baseProp);
                $dailyOrd = (int) round($totalOrd * $baseProp);

                AdPerformance::updateOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'report_date' => $currentDate->toDateString(),
                    ],
                    [
                        'platform_id' => $campaign->platform_id,
                        'actual_spend' => $dailySpend,
                        'impressions' => $dailyImp,
                        'clicks' => $dailyClk,
                        'orders' => $dailyOrd,
                        'revenue' => $dailyRev,
                        'notes' => 'Sinkronisasi harian otomatis',
                    ]
                );

                // Also populate for October 2024 for retrospective reports
                $octDate = $octStart->copy()->addDays($d);
                AdPerformance::updateOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'report_date' => $octDate->toDateString(),
                    ],
                    [
                        'platform_id' => $campaign->platform_id,
                        'actual_spend' => $dailySpend,
                        'impressions' => $dailyImp,
                        'clicks' => $dailyClk,
                        'orders' => $dailyOrd,
                        'revenue' => $dailyRev,
                        'notes' => 'Sinkronisasi arsip Oktober 2024',
                    ]
                );
            }
        }
    }
}

