<?php

namespace App\Services;

use App\Models\AdPerformance;
use App\Models\BusinessParam;
use App\Models\Campaign;
use App\Models\ClusteringResult;
use App\Models\Platform;
use App\Models\Recommendation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommendationEngineService
{
    public const RULE_VERSION = 'v1.1-platform';

    /**
     * Ensure default business_params exist for each platform and global fallback.
     */
    public function ensureDefaultBusinessParams(): void
    {
        if (BusinessParam::count() > 0) {
            return;
        }

        // Global default (20% commission + 35% HPP -> ROAS impas = 1 / 0.45 = 2.22)
        BusinessParam::create([
            'platform_id' => null,
            'commission_rate' => 0.20,
            'hpp_rate' => 0.35,
            'roas_breakeven' => 2.22,
            'min_spend_threshold' => 10000,
            'min_clicks_threshold' => 10,
            'min_impressions_threshold' => 100,
            'weights' => BusinessParam::defaultWeights(),
        ]);

        foreach (Platform::all() as $platform) {
            BusinessParam::create([
                'platform_id' => $platform->id,
                'commission_rate' => 0.20,
                'hpp_rate' => 0.35,
                'roas_breakeven' => 2.22,
                'min_spend_threshold' => 10000,
                'min_clicks_threshold' => 10,
                'min_impressions_threshold' => 100,
                'weights' => BusinessParam::defaultWeights(),
            ]);
        }
    }

    /**
     * Run the 3-layer recommendation pipeline aggregated PER PLATFORM from real Data Iklan inputs.
     */
    public function generateRecommendations(
        ?ClusteringResult $clusteringResult,
        ?string $periodStart = null,
        ?string $periodEnd = null,
        string $platformCode = 'all'
    ): Collection {
        $startTime = microtime(true);
        $this->ensureDefaultBusinessParams();

        $paramsByPlatform = BusinessParam::all()->keyBy('platform_id');
        $globalParam = $paramsByPlatform->get(null) ?? BusinessParam::first();

        $platformsQuery = Platform::query();
        if ($platformCode !== 'all') {
            $platformsQuery->where('code', $platformCode);
        }
        $platforms = $platformsQuery->get();

        if ($platforms->isEmpty()) {
            Recommendation::where('is_latest', true)->update(['is_latest' => false]);
            return collect();
        }

        // Layer 1: Aggregate Data Iklan (campaigns + ad_performances) per platform
        $rawMetrics = [];
        foreach ($platforms as $platform) {
            $param = $paramsByPlatform->get($platform->id) ?? $globalParam;
            $commission = (float) ($param->commission_rate ?? 0.20);
            $hpp = (float) ($param->hpp_rate ?? 0.35);
            $netMargin = max(0.05, 1.0 - $commission - $hpp);
            $roasBreakeven = (float) ($param->roas_breakeven ?? round(1.0 / $netMargin, 2));

            $campQuery = Campaign::with('adPerformances')->where('platform_id', $platform->id);
            if ($periodStart && $periodEnd) {
                $campQuery->whereDate('start_date', '<=', $periodEnd)
                          ->whereDate('end_date', '>=', $periodStart);
            }
            $campaigns = $campQuery->get();

            // Skip platform if it has no campaigns at all in Data Iklan
            if ($campaigns->isEmpty()) {
                continue;
            }

            $perfs = $campaigns->flatMap->adPerformances;
            if ($periodStart && $periodEnd) {
                $filteredPerfs = $perfs->filter(function ($p) use ($periodStart, $periodEnd) {
                    $d = Carbon::parse($p->report_date)->toDateString();
                    return $d >= $periodStart && $d <= $periodEnd;
                });
                if ($filteredPerfs->isNotEmpty()) {
                    $perfs = $filteredPerfs;
                }
            }

            $spend = (float) $perfs->sum('actual_spend');
            $revenue = (float) $perfs->sum('revenue');
            $impressions = (int) $perfs->sum('impressions');
            $clicks = (int) $perfs->sum('clicks');
            $orders = (int) $perfs->sum('orders');

            $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;
            $cvr = $clicks > 0 ? round(($orders / $clicks) * 100, 2) : 0.0;
            $cpc = $clicks > 0 ? round($spend / $clicks, 0) : 0.0;
            $cpa = $orders > 0 ? round($spend / $orders, 0) : 0.0;
            $roas = $spend > 0 ? round($revenue / $spend, 2) : 0.0;
            $roasRatio = $roasBreakeven > 0 ? round($roas / $roasBreakeven, 2) : 0.0;
            $profit = round(($revenue * $netMargin) - $spend, 0);
            $roi = $spend > 0 ? round(($profit / $spend) * 100, 1) : 0.0;

            $trend = $this->computeTrend($perfs);

            // Representative campaign (highest spend on this platform)
            $primaryCampaign = $campaigns->sortByDesc(fn($c) => $c->adPerformances->sum('actual_spend'))->first();

            $rawMetrics[$platform->id] = [
                'platform' => $platform,
                'campaign' => $primaryCampaign,
                'campaigns_count' => $campaigns->count(),
                'campaign_names' => $campaigns->pluck('name')->filter()->values()->all(),
                'param' => $param,
                'spend' => $spend,
                'revenue' => $revenue,
                'impressions' => $impressions,
                'clicks' => $clicks,
                'orders' => $orders,
                'ctr' => $ctr,
                'cvr' => $cvr,
                'cpc' => $cpc,
                'cpa' => $cpa,
                'roas' => $roas,
                'roas_breakeven' => $roasBreakeven,
                'roas_ratio' => $roasRatio,
                'profit' => $profit,
                'roi' => $roi,
                'trend_pct' => $trend['pct'],
                'trend_label' => $trend['label'],
                'daily_series' => $trend['daily_series'],
                'net_margin' => $netMargin,
            ];
        }

        if (empty($rawMetrics)) {
            Recommendation::where('is_latest', true)->update(['is_latest' => false]);
            return collect();
        }

        $metricsCol = collect($rawMetrics);
        $totalAllSpend = max(1.0, $metricsCol->sum('spend'));

        // Cross-platform benchmarks (for min-max normalization & relative CPA/CTR/CVR)
        $ctrs = $metricsCol->pluck('ctr')->sort()->values();
        $cvrs = $metricsCol->pluck('cvr')->sort()->values();
        $cpas = $metricsCol->where('cpa', '>', 0)->pluck('cpa');
        $spends = $metricsCol->pluck('spend');
        $roasList = $metricsCol->pluck('roas');

        $bench = [
            'median_ctr' => $this->median($ctrs),
            'median_cvr' => $this->median($cvrs),
            'avg_cpa' => $cpas->isNotEmpty() ? (float) $cpas->avg() : 0.0,
            'min_roas_ratio' => (float) $metricsCol->min('roas_ratio'),
            'max_roas_ratio' => (float) $metricsCol->max('roas_ratio'),
            'min_roi' => (float) $metricsCol->min('roi'),
            'max_roi' => (float) $metricsCol->max('roi'),
            'min_ctr' => (float) $metricsCol->min('ctr'),
            'max_ctr' => (float) $metricsCol->max('ctr'),
            'spend_mean' => (float) $spends->avg(),
            'spend_std' => $this->stdDev($spends),
            'roas_mean' => (float) $roasList->avg(),
            'roas_std' => $this->stdDev($roasList),
        ];

        // Layer 2 & 3: Health Score (0-100), Anomaly Flag, Decision Rules, & Proportional Budget Reallocation
        $evaluated = [];
        foreach ($rawMetrics as $platId => $m) {
            $param = $m['param'];
            $weights = $param->weights ?? BusinessParam::defaultWeights();

            $zSpend = $bench['spend_std'] > 0 ? abs($m['spend'] - $bench['spend_mean']) / $bench['spend_std'] : 0.0;
            $zRoas = $bench['roas_std'] > 0 ? abs($m['roas'] - $bench['roas_mean']) / $bench['roas_std'] : 0.0;
            $isAnomaly = ($zSpend > 2.0 || $zRoas > 2.0);

            $cpaRel = ($bench['avg_cpa'] > 0 && $m['cpa'] > 0) ? round($m['cpa'] / $bench['avg_cpa'], 2) : 1.0;
            $budgetShare = round(($m['spend'] / $totalAllSpend) * 100, 1);

            $sRoas = $this->minMaxNorm($m['roas_ratio'], $bench['min_roas_ratio'], $bench['max_roas_ratio'], $m['roas_ratio'] >= 1.3 ? 90 : ($m['roas_ratio'] >= 1.0 ? 65 : 25));
            $sRoi = $this->minMaxNorm($m['roi'], $bench['min_roi'], $bench['max_roi'], $m['roi'] > 0 ? 75 : 20);
            $sCpa = $cpaRel <= 1.0 ? min(100, round(100 - ($cpaRel * 25))) : max(10, round(100 - ($cpaRel * 45)));
            $sCtr = $this->minMaxNorm($m['ctr'], $bench['min_ctr'], $bench['max_ctr'], $m['ctr'] >= $bench['median_ctr'] ? 75 : 40);
            $sTrend = $m['trend_pct'] > 2 ? 90 : ($m['trend_pct'] < -2 ? 30 : 65);

            $healthScore = (int) round(
                ($sRoas * ($weights['roas_ratio'] ?? 0.40)) +
                ($sRoi * ($weights['roi'] ?? 0.25)) +
                ($sCpa * ($weights['cpa_rel'] ?? 0.15)) +
                ($sCtr * ($weights['ctr'] ?? 0.10)) +
                ($sTrend * ($weights['trend'] ?? 0.10))
            );
            $healthScore = max(0, min(100, $healthScore));

            $confidence = ($m['clicks'] >= 100 && $m['orders'] >= 10)
                ? 'Tinggi'
                : (($m['clicks'] >= ($param->min_clicks_threshold ?? 10) && $m['spend'] > 0) ? 'Sedang' : 'Rendah');

            $rule = $this->evaluateDecisionRules($m, $param, $bench);

            // Centroid-aligned segment label per platform
            if ($m['spend'] <= 0 || $rule['status'] === 'Data Belum Cukup') {
                $clusterName = 'Tidak Aktif';
                $clusterLabel = 3;
            } elseif ($m['roas_ratio'] >= 1.3 && $m['ctr'] >= $bench['median_ctr']) {
                $clusterName = 'Bintang';
                $clusterLabel = 0;
            } elseif ($m['roas_ratio'] >= 1.0) {
                $clusterName = 'Potensial';
                $clusterLabel = 1;
            } else {
                $clusterName = 'Boros';
                $clusterLabel = 2;
            }

            $evaluated[$platId] = array_merge($m, [
                'health_score' => $healthScore,
                'status' => $rule['status'],
                'action_title' => $rule['action_title'],
                'priority' => $rule['priority'],
                'confidence' => $confidence,
                'cluster_label' => $clusterLabel,
                'cluster_name' => $clusterName,
                'cpa_rel' => $cpaRel,
                'budget_share' => $budgetShare,
                'is_anomaly' => $isAnomaly,
                'median_ctr' => $bench['median_ctr'],
                'median_cvr' => $bench['median_cvr'],
                'avg_cpa' => round($bench['avg_cpa'], 0),
                'budget_delta_target' => $rule['budget_delta_target'],
            ]);
        }

        // Proportional Budget Reallocation (±20% cap, fixed total)
        $evaluated = $this->simulateBudgetReallocation($evaluated);

        // Persist per-platform recommendations
        Recommendation::where('is_latest', true)->update(['is_latest' => false]);
        $created = collect();

        foreach ($evaluated as $platId => $item) {
            $evidence = [
                'spend' => $item['spend'],
                'revenue' => $item['revenue'],
                'impressions' => $item['impressions'],
                'clicks' => $item['clicks'],
                'orders' => $item['orders'],
                'ctr' => $item['ctr'],
                'cvr' => $item['cvr'],
                'cpc' => $item['cpc'],
                'cpa' => $item['cpa'],
                'cpa_rel' => $item['cpa_rel'],
                'roas' => $item['roas'],
                'roas_breakeven' => $item['roas_breakeven'],
                'roas_ratio' => $item['roas_ratio'],
                'profit' => $item['profit'],
                'roi' => $item['roi'],
                'trend_pct' => $item['trend_pct'],
                'trend_label' => $item['trend_label'],
                'budget_share' => $item['budget_share'],
                'is_anomaly' => $item['is_anomaly'],
                'median_ctr' => $item['median_ctr'],
                'median_cvr' => $item['median_cvr'],
                'avg_cpa' => $item['avg_cpa'],
                'current_budget' => $item['current_budget'],
                'proposed_budget' => $item['proposed_budget'],
                'budget_delta_pct' => $item['budget_delta_pct'],
                'daily_series' => $item['daily_series'],
                'campaigns_count' => $item['campaigns_count'],
                'campaign_names' => $item['campaign_names'],
            ];

            $narrativeData = $this->generateVerifiedNarrative($item, $evidence);

            $rec = Recommendation::create([
                'clustering_result_id' => $clusteringResult?->id,
                'campaign_id' => $item['campaign']->id,
                'platform_id' => $item['platform']->id,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'health_score' => $item['health_score'],
                'status' => $item['status'],
                'action_title' => $item['action_title'],
                'priority' => $item['priority'],
                'confidence' => $item['confidence'],
                'cluster_label' => $item['cluster_label'],
                'cluster_name' => $item['cluster_name'],
                'kpi_evidence' => $evidence,
                'narrative' => $narrativeData['text'],
                'narrative_source' => $narrativeData['source'],
                'rule_version' => self::RULE_VERSION,
                'is_latest' => true,
                'computed_at' => Carbon::now(),
            ]);

            $created->push($rec->load(['campaign.platform', 'platform', 'latestFeedback']));
        }

        if ($clusteringResult) {
            $meta = $clusteringResult->ml_recommendations ?? [];
            $meta['total_pipeline_ms'] = round((microtime(true) - $startTime) * 1000, 1);
            $clusteringResult->update(['ml_recommendations' => $meta]);
        }

        return $created;
    }

    protected function evaluateDecisionRules(array $m, BusinessParam $param, array $bench): array
    {
        $minImpr = $param->min_impressions_threshold ?? 100;
        $minClicks = $param->min_clicks_threshold ?? 10;
        $minSpend = $param->min_spend_threshold ?? 10000;

        if ($m['spend'] <= 0 || ($m['impressions'] < $minImpr && $m['clicks'] < $minClicks)) {
            return [
                'status' => 'Data Belum Cukup',
                'action_title' => 'Tandai "data belum cukup", tanpa aksi anggaran',
                'priority' => 'Info',
                'budget_delta_target' => 0.0,
            ];
        }

        if ($m['roas_ratio'] < 0.7 && $m['profit'] < 0 && $m['spend'] >= $minSpend) {
            return [
                'status' => 'Hentikan',
                'action_title' => 'Hentikan iklan di platform ini dan alihkan anggaran',
                'priority' => 'Tinggi',
                'budget_delta_target' => -0.20,
            ];
        }

        if ($m['roas_ratio'] < 1.0) {
            return [
                'status' => 'Evaluasi',
                'action_title' => 'Kurangi anggaran hingga 20% dan evaluasi',
                'priority' => 'Tinggi',
                'budget_delta_target' => -0.20,
            ];
        }

        if ($m['roas_ratio'] >= 1.3 && $m['profit'] > 0 && $m['trend_pct'] >= 0) {
            return [
                'status' => 'Skala',
                'action_title' => 'Tambah anggaran 10–20%',
                'priority' => 'Tinggi',
                'budget_delta_target' => 0.20,
            ];
        }

        if ($m['ctr'] < $bench['median_ctr']) {
            return [
                'status' => 'Optimasi',
                'action_title' => 'Ubah kreatif visual atau kata kunci iklan',
                'priority' => 'Sedang',
                'budget_delta_target' => 0.0,
            ];
        }

        if ($m['ctr'] >= $bench['median_ctr'] && $m['cvr'] < $bench['median_cvr']) {
            return [
                'status' => 'Optimasi',
                'action_title' => 'Periksa harga, tampilan menu, atau promo',
                'priority' => 'Sedang',
                'budget_delta_target' => 0.0,
            ];
        }

        return [
            'status' => 'Pertahankan',
            'action_title' => 'Pertahankan anggaran dan pantau berkala',
            'priority' => 'Rendah',
            'budget_delta_target' => 0.0,
        ];
    }

    protected function simulateBudgetReallocation(array $evaluated): array
    {
        $totalCurrent = 0.0;
        $rawProposed = [];

        foreach ($evaluated as $id => $item) {
            $curr = $item['spend'] > 0 ? $item['spend'] : 0.0;
            $evaluated[$id]['current_budget'] = round($curr, 0);
            $totalCurrent += $curr;
            $rawProposed[$id] = max(0.0, $curr * (1.0 + ($item['budget_delta_target'] ?? 0.0)));
        }

        $rawSum = array_sum($rawProposed);
        if ($totalCurrent > 0 && $rawSum > 0) {
            $scaleFactor = $totalCurrent / $rawSum;
            foreach ($evaluated as $id => $item) {
                $curr = $item['current_budget'];
                $prop = round($rawProposed[$id] * $scaleFactor, 0);
                if ($curr > 0) {
                    $prop = max(round($curr * 0.80, 0), min(round($curr * 1.20, 0), $prop));
                }
                $evaluated[$id]['proposed_budget'] = $prop;
                $evaluated[$id]['budget_delta_pct'] = $curr > 0 ? round((($prop - $curr) / $curr) * 100, 1) : 0.0;
            }
        } else {
            foreach ($evaluated as $id => $item) {
                $evaluated[$id]['proposed_budget'] = $item['current_budget'];
                $evaluated[$id]['budget_delta_pct'] = 0.0;
            }
        }

        return $evaluated;
    }

    protected function generateVerifiedNarrative(array $item, array $evidence): array
    {
        $disclaimer = ' Saran sistem, keputusan tetap di owner.';
        $templateText = $this->buildTemplateNarrative($item, $evidence) . $disclaimer;

        $apiKey = env('OPENAI_API_KEY');
        if (!empty($apiKey)) {
            try {
                $payload = [
                    'platform' => $item['platform']->name ?? '',
                    'jumlah_kampanye' => $item['campaigns_count'],
                    'klaster' => $item['cluster_name'],
                    'status' => $item['status'],
                    'aksi' => $item['action_title'],
                    'skor_kesehatan' => $item['health_score'],
                    'roas' => $evidence['roas'],
                    'roas_impas' => $evidence['roas_breakeven'],
                    'roi_persen' => $evidence['roi'],
                    'ctr_persen' => $evidence['ctr'],
                    'cvr_persen' => $evidence['cvr'],
                ];

                $response = Http::withToken($apiKey)->timeout(5)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'temperature' => 0.2,
                    'max_tokens' => 140,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Kamu adalah asisten analitik iklan UMKM. Tulis tepat 2 kalimat singkat dalam Bahasa Indonesia yang menjelaskan data JSON berikut tanpa membuat angka baru. Akhiri dengan: "Saran sistem, keputusan tetap di owner."',
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode($payload),
                        ],
                    ],
                ]);

                if ($response->successful()) {
                    $llmText = trim($response->json('choices.0.message.content', ''));
                    if ($llmText !== '' && $this->verifyNarrativeNumbers($llmText, $evidence, $item['health_score'])) {
                        if (!str_contains(strtolower($llmText), 'keputusan tetap di owner')) {
                            $llmText .= $disclaimer;
                        }
                        return ['text' => $llmText, 'source' => 'llm'];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('LLM narrative fallback to template: ' . $e->getMessage());
            }
        }

        return ['text' => $templateText, 'source' => 'template'];
    }

    protected function verifyNarrativeNumbers(string $text, array $evidence, int $healthScore): bool
    {
        preg_match_all('/\d+(?:[.,]\d+)?/', $text, $matches);
        if (empty($matches[0])) {
            return true;
        }

        $allowed = [
            (float) $healthScore,
            (float) ($evidence['campaigns_count'] ?? 1),
            (float) $evidence['roas'],
            (float) $evidence['roas_breakeven'],
            (float) $evidence['roi'],
            (float) $evidence['ctr'],
            (float) $evidence['cvr'],
            10.0,
            20.0,
            100.0,
        ];

        foreach ($matches[0] as $numStr) {
            $val = (float) str_replace(',', '.', $numStr);
            $matched = false;
            foreach ($allowed as $a) {
                if (abs($val - $a) < 0.05) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        return true;
    }

    protected function buildTemplateNarrative(array $item, array $evidence): string
    {
        $plat = $item['platform']->name ?? 'Platform';
        $count = $item['campaigns_count'];
        $roas = number_format($evidence['roas'], 2, ',', '.');
        $impas = number_format($evidence['roas_breakeven'], 2, ',', '.');
        $roi = number_format($evidence['roi'], 1, ',', '.');

        return match ($item['status']) {
            'Skala' => "Platform {$plat} ({$count} kampanye) masuk klaster {$item['cluster_name']} dengan ROAS {$roas}x (di atas impas {$impas}x) dan ROI {$roi}%. Disarankan {$item['action_title']} untuk memaksimalkan omzet.",
            'Hentikan' => "Platform {$plat} ({$count} kampanye) berada di klaster {$item['cluster_name']} dengan ROAS {$roas}x (jauh di bawah impas {$impas}x) dan ROI {$roi}%. Disarankan {$item['action_title']} agar tidak membebani anggaran.",
            'Evaluasi' => "Platform {$plat} ({$count} kampanye) mencatat ROAS {$roas}x yang masih di bawah titik impas {$impas}x. Disarankan {$item['action_title']} sebelum menambah biaya iklan.",
            'Optimasi' => "Platform {$plat} ({$count} kampanye) sudah melewati impas ({$roas}x vs {$impas}x), namun CTR ({$evidence['ctr']}%) atau CVR ({$evidence['cvr']}%) masih di bawah median. Disarankan {$item['action_title']}.",
            'Data Belum Cukup' => "Platform {$plat} ({$count} kampanye) belum memiliki cukup tayangan dan klik untuk dievaluasi secara akurat. Biarkan berjalan hingga ambang data terpenuhi sebelum mengambil keputusan anggaran.",
            default => "Platform {$plat} ({$count} kampanye) berkinerja stabil di klaster {$item['cluster_name']} dengan ROAS {$roas}x (impas {$impas}x) dan ROI {$roi}%. Disarankan {$item['action_title']}.",
        };
    }

    protected function computeTrend(Collection $perfs): array
    {
        $sorted = $perfs->sortBy('report_date')->values();
        $dailySeries = $sorted->map(function ($p) {
            $sp = (float) $p->actual_spend;
            $rv = (float) $p->revenue;
            return [
                'date' => Carbon::parse($p->report_date)->format('d M'),
                'spend' => $sp,
                'revenue' => $rv,
                'roas' => $sp > 0 ? round($rv / $sp, 2) : 0.0,
            ];
        })->values()->all();

        if ($sorted->count() < 2) {
            return ['pct' => 0.0, 'label' => 'Stabil', 'daily_series' => $dailySeries];
        }

        $latestDate = Carbon::parse($sorted->last()->report_date);
        $last7Start = $latestDate->copy()->subDays(6)->toDateString();
        $prev7Start = $latestDate->copy()->subDays(13)->toDateString();
        $prev7End = $latestDate->copy()->subDays(7)->toDateString();

        $last7 = $sorted->filter(fn($p) => Carbon::parse($p->report_date)->toDateString() >= $last7Start);
        $prev7 = $sorted->filter(function ($p) use ($prev7Start, $prev7End) {
            $d = Carbon::parse($p->report_date)->toDateString();
            return $d >= $prev7Start && $d <= $prev7End;
        });

        if ($prev7->isEmpty()) {
            return ['pct' => 0.0, 'label' => 'Stabil', 'daily_series' => $dailySeries];
        }

        $last7Spend = (float) $last7->sum('actual_spend');
        $last7Roas = $last7Spend > 0 ? ((float) $last7->sum('revenue') / $last7Spend) : 0.0;
        $prev7Spend = (float) $prev7->sum('actual_spend');
        $prev7Roas = $prev7Spend > 0 ? ((float) $prev7->sum('revenue') / $prev7Spend) : 0.0;

        $pct = $prev7Roas > 0 ? round((($last7Roas - $prev7Roas) / $prev7Roas) * 100, 1) : 0.0;
        $label = $pct > 2 ? 'Naik' : ($pct < -2 ? 'Turun' : 'Stabil');

        return ['pct' => $pct, 'label' => $label, 'daily_series' => $dailySeries];
    }

    protected function minMaxNorm(float $val, float $min, float $max, float $fallback = 50.0): float
    {
        if ($max <= $min) {
            return $fallback;
        }
        return round((($val - $min) / ($max - $min)) * 100, 1);
    }

    protected function median(Collection $sortedValues): float
    {
        $count = $sortedValues->count();
        if ($count === 0) {
            return 0.0;
        }
        $mid = intdiv($count, 2);
        if ($count % 2 === 1) {
            return (float) $sortedValues->get($mid);
        }
        return ((float) $sortedValues->get($mid - 1) + (float) $sortedValues->get($mid)) / 2.0;
    }

    protected function stdDev(Collection $values): float
    {
        $count = $values->count();
        if ($count < 2) {
            return 0.0;
        }
        $mean = (float) $values->avg();
        $variance = $values->reduce(fn($carry, $v) => $carry + (($v - $mean) ** 2), 0.0) / $count;
        return sqrt($variance);
    }
}
