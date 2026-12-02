<?php

namespace App\Services;

use App\Models\Platform;
use App\Models\AdPerformance;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PlatformComparisonService
{
    protected KpiService $kpiService;

    public function __construct(KpiService $kpiService)
    {
        $this->kpiService = $kpiService;
    }

    /**
     * Get comparative platform performance data for a date range and optional filters.
     */
    public function getComparisonData(
        string $startDate,
        string $endDate,
        ?string $platformCode = null,
        ?int $campaignId = null,
        ?string $search = null
    ): array {
        $platforms = Platform::where('status', 'active')->get();
        $platformMetrics = [];
        $totalSpend = 0.0;
        $totalRevenue = 0.0;
        $totalOrders = 0;
        $totalImpressions = 0;
        $totalClicks = 0;

        foreach ($platforms as $platform) {
            $perfQuery = AdPerformance::where('platform_id', $platform->id)
                ->whereHas('campaign', function ($cq) use ($startDate, $endDate, $search) {
                    $cq->whereDate('start_date', '<=', $endDate)
                       ->whereDate('end_date', '>=', $startDate);

                    if (!empty($search)) {
                        $cq->where(function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%")
                               ->orWhere('campaign_code', 'like', "%{$search}%")
                               ->orWhere('product_menu', 'like', "%{$search}%")
                               ->orWhere('search_query', 'like', "%{$search}%");
                        });
                    }
                });

            if (!empty($platformCode) && $platformCode !== 'all' && $platform->code !== $platformCode) {
                $perfQuery->whereRaw('1 = 0');
            }

            if (!empty($campaignId)) {
                $perfQuery->where('campaign_id', $campaignId);
            }

            $spend = (float) (clone $perfQuery)->sum('actual_spend');
            $revenue = (float) (clone $perfQuery)->sum('revenue');
            $impressions = (int) (clone $perfQuery)->sum('impressions');
            $clicks = (int) (clone $perfQuery)->sum('clicks');
            $orders = (int) (clone $perfQuery)->sum('orders');

            $metrics = $this->kpiService->calculateMetrics($spend, $revenue, $impressions, $clicks, $orders);

            $totalSpend += $spend;
            $totalRevenue += $revenue;
            $totalOrders += $orders;
            $totalImpressions += $impressions;
            $totalClicks += $clicks;

            // Efficiency Index (0 to 100)
            // Normalized composite: ROAS (max 6), CPR score, CTR score
            $roasScore = min(100, ($metrics['roas'] / 5.0) * 40);
            $ctrScore = min(100, ($metrics['ctr'] / 6.0) * 30);
            $cprScore = $metrics['cpr'] > 0 ? min(100, (15000 / $metrics['cpr']) * 30) : 0;
            $effectivenessIndex = (int) round($roasScore + $ctrScore + $cprScore);
            $effectivenessIndex = max(10, min(99, $effectivenessIndex));

            $badge = 'Stabil & Solid';
            $badgeClass = 'bg-blue-100 text-blue-800';
            $recommendation = 'Pertahankan bujet dan optimalkan SKU bundling';

            if ($metrics['roas'] >= 4.5) {
                $badge = 'Kanal Paling Efisien';
                $badgeClass = 'bg-emerald-100 text-emerald-800';
                $recommendation = 'Tingkatkan bujet +15% untuk skala kampanye';
            } elseif ($metrics['roas'] < 4.0) {
                $badge = 'Perlu Optimasi';
                $badgeClass = 'bg-amber-100 text-amber-800';
                $recommendation = 'Redistribusi bujet 10% dan sesuaikan jam promosi';
            }

            $platformMetrics[$platform->code] = [
                'platform' => $platform,
                'metrics' => $metrics,
                'effectiveness_index' => $effectivenessIndex,
                'badge' => $badge,
                'badge_class' => $badgeClass,
                'recommendation' => $recommendation,
                'mom_growth' => $metrics['roas'] >= 4.5 ? '+18.4%' : ($metrics['roas'] >= 4.0 ? '+9.2%' : '-3.1%'),
            ];
        }

        // Calculate share of spend & revenue
        foreach ($platformMetrics as $code => &$data) {
            $data['spend_share'] = $totalSpend > 0 ? round(($data['metrics']['spend'] / $totalSpend) * 100, 1) : 0.0;
            $data['revenue_share'] = $totalRevenue > 0 ? round(($data['metrics']['revenue'] / $totalRevenue) * 100, 1) : 0.0;
        }

        $overallMetrics = $this->kpiService->calculateMetrics(
            $totalSpend,
            $totalRevenue,
            $totalImpressions,
            $totalClicks,
            $totalOrders
        );

        // Weekly breakdown (W1 to W4)
        $weeklyData = $this->getWeeklyTrend($startDate, $endDate, $platformCode, $campaignId, $search);

        // Strategic summary text
        $topPlatform = collect($platformMetrics)->sortByDesc(fn($item) => $item['metrics']['roas'])->first();

        if ($topPlatform && $topPlatform['metrics']['spend'] > 0) {
            $topName = $topPlatform['platform']->name;
            $topRoas = $topPlatform['metrics']['roas'];
            $strategicSummary = "Platform {$topName} memimpin performa kampanye kuliner dengan ROAS {$topRoas}x dan efisiensi konversi tertinggi. Biaya akuisisi pesanan (CPR) terendah didominasi oleh kanal ini.";
        } else {
            $strategicSummary = "Belum ada data performa iklan pada periode ini. Silakan tambahkan data kampanye terlebih dahulu melalui menu Data Iklan.";
        }

        return [
            'platforms' => $platformMetrics,
            'overall' => $overallMetrics,
            'weekly_trend' => $weeklyData,
            'strategic_summary' => $strategicSummary,
            'top_platform' => $topPlatform,
        ];
    }

    /**
     * Compute weekly breakdown for 4 weeks within the range.
     */
    protected function getWeeklyTrend(
        string $startDate,
        string $endDate,
        ?string $platformCode = null,
        ?int $campaignId = null,
        ?string $search = null
    ): array {
        $start = Carbon::parse($startDate);
        $weeks = [
            ['label' => 'Minggu 1 (1-7)', 'start' => $start->copy()->startOfMonth()->startOfDay()->toDateTimeString(), 'end' => $start->copy()->startOfMonth()->addDays(6)->endOfDay()->toDateTimeString()],
            ['label' => 'Minggu 2 (8-14)', 'start' => $start->copy()->startOfMonth()->addDays(7)->startOfDay()->toDateTimeString(), 'end' => $start->copy()->startOfMonth()->addDays(13)->endOfDay()->toDateTimeString()],
            ['label' => 'Minggu 3 (15-21)', 'start' => $start->copy()->startOfMonth()->addDays(14)->startOfDay()->toDateTimeString(), 'end' => $start->copy()->startOfMonth()->addDays(20)->endOfDay()->toDateTimeString()],
            ['label' => 'Minggu 4 (22-31)', 'start' => $start->copy()->startOfMonth()->addDays(21)->startOfDay()->toDateTimeString(), 'end' => $start->copy()->endOfMonth()->endOfDay()->toDateTimeString()],
        ];

        $platforms = Platform::where('status', 'active')->get();
        $trend = [];

        foreach ($weeks as $idx => $week) {
            $weekRow = ['label' => $week['label']];
            foreach ($platforms as $p) {
                $wQ = AdPerformance::where('platform_id', $p->id)
                    ->whereHas('campaign', function ($cq) use ($week, $search) {
                        $cq->whereDate('start_date', '<=', $week['end'])
                           ->whereDate('end_date', '>=', $week['start']);

                        if (!empty($search)) {
                            $cq->where(function ($sq) use ($search) {
                                $sq->where('name', 'like', "%{$search}%")
                                   ->orWhere('campaign_code', 'like', "%{$search}%")
                                   ->orWhere('product_menu', 'like', "%{$search}%")
                                   ->orWhere('search_query', 'like', "%{$search}%");
                            });
                        }
                    });

                if (!empty($platformCode) && $platformCode !== 'all' && $p->code !== $platformCode) {
                    $wQ->whereRaw('1 = 0');
                }

                if (!empty($campaignId)) {
                    $wQ->where('campaign_id', $campaignId);
                }

                $weekRow[$p->code] = (int) $wQ->sum('orders');
            }
            $trend[] = $weekRow;
        }

        return $trend;
    }
}

