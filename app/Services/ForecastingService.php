<?php

namespace App\Services;

use App\Models\AdPerformance;
use App\Models\BusinessParam;
use App\Models\Platform;
use Carbon\Carbon;

class ForecastingService
{
    protected FastApiService $fastApiService;
    protected RecommendationEngineService $recommendationEngine;

    public function __construct(
        FastApiService $fastApiService,
        RecommendationEngineService $recommendationEngine
    ) {
        $this->fastApiService = $fastApiService;
        $this->recommendationEngine = $recommendationEngine;
    }

    /**
     * Suggest an initial planned spend from historical total/average or default Rp 3.000.000.
     */
    public function defaultPlannedSpend(): float
    {
        $avgCampaignSpend = (float) AdPerformance::where('actual_spend', '>', 0)->sum('actual_spend');
        $campaignCount = (int) AdPerformance::where('actual_spend', '>', 0)->distinct('campaign_id')->count('campaign_id');

        if ($avgCampaignSpend > 0 && $campaignCount > 0) {
            $suggested = round(($avgCampaignSpend / $campaignCount) / 50000) * 50000;
            return max(500000.0, min(50000000.0, $suggested > 0 ? $suggested : 3000000.0));
        }

        return 3000000.0;
    }

    /**
     * Build historical ad performance dataset and execute diminishing-returns forecasting.
     */
    public function forecast(
        float $plannedSpend,
        string $platformCode = 'all',
        int $horizonDays = 30,
        string $historyWindow = 'all'
    ): array {
        $this->recommendationEngine->ensureDefaultBusinessParams();
        $businessParam = BusinessParam::whereNull('platform_id')->first() ?? BusinessParam::first();

        $commissionRate = (float) ($businessParam->commission_rate ?? 0.20);
        $hppRate = (float) ($businessParam->hpp_rate ?? 0.35);
        $netMargin = max(0.05, 1.0 - $commissionRate - $hppRate);
        $roasBreakeven = (float) ($businessParam->roas_breakeven ?? round(1.0 / $netMargin, 2));

        $platforms = Platform::all(['id', 'name', 'code', 'badge_color', 'bg_color']);
        $platformMeta = $platforms->map(fn($p) => [
            'code' => strtolower($p->code),
            'name' => $p->name,
        ])->values()->all();

        $perfQuery = AdPerformance::with(['platform', 'campaign']);
        if ($historyWindow === '30d') {
            $perfQuery->whereDate('report_date', '>=', Carbon::today()->subDays(29)->toDateString());
        } elseif ($historyWindow === '90d') {
            $perfQuery->whereDate('report_date', '>=', Carbon::today()->subDays(89)->toDateString());
        }

        $performances = $perfQuery->get();
        $perfCountsByCampaign = $performances->groupBy('campaign_id')->map->count();

        $historicalRecords = [];
        foreach ($performances as $perf) {
            $pCode = strtolower($perf->platform->code ?? '');
            if ($pCode === '') {
                continue;
            }

            $durationDays = 1;
            $campaignCount = (int) ($perfCountsByCampaign[$perf->campaign_id] ?? 1);
            if ($campaignCount === 1 && $perf->campaign && $perf->campaign->start_date && $perf->campaign->end_date) {
                $durationDays = max(1, Carbon::parse($perf->campaign->start_date)->diffInDays(Carbon::parse($perf->campaign->end_date)) + 1);
            }

            $historicalRecords[] = [
                'platform_code' => $pCode,
                'report_date' => $perf->report_date ? Carbon::parse($perf->report_date)->toDateString() : '',
                'spend' => (float) $perf->actual_spend,
                'revenue' => (float) $perf->revenue,
                'impressions' => (int) $perf->impressions,
                'clicks' => (int) $perf->clicks,
                'orders' => (int) $perf->orders,
                'duration_days' => $durationDays,
            ];
        }

        $payload = [
            'planned_spend' => round($plannedSpend, 2),
            'platform' => strtolower($platformCode),
            'horizon_days' => max(1, min(365, $horizonDays)),
            'net_margin' => round($netMargin, 4),
            'roas_breakeven' => round($roasBreakeven, 2),
            'platforms' => $platformMeta,
            'historical_records' => $historicalRecords,
        ];

        $result = $this->fastApiService->runForecasting($payload);

        $result['business_param'] = [
            'commission_rate' => $commissionRate,
            'hpp_rate' => $hppRate,
            'net_margin' => $netMargin,
            'roas_breakeven' => $roasBreakeven,
        ];
        $result['history_window'] = $historyWindow;

        return $result;
    }
}
