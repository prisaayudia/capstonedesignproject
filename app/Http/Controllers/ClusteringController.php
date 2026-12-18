<?php

namespace App\Http\Controllers;

use App\Models\BusinessParam;
use App\Models\Campaign;
use App\Models\ClusteringDetail;
use App\Models\ClusteringResult;
use App\Models\Platform;
use App\Models\Recommendation;
use App\Models\RecommendationFeedback;
use App\Services\FastApiService;
use App\Services\KpiService;
use App\Services\RecommendationEngineService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ClusteringController extends Controller
{
    protected FastApiService $fastApiService;
    protected RecommendationEngineService $recommendationEngine;
    protected KpiService $kpiService;

    public function __construct(
        FastApiService $fastApiService,
        RecommendationEngineService $recommendationEngine,
        KpiService $kpiService
    ) {
        $this->fastApiService = $fastApiService;
        $this->recommendationEngine = $recommendationEngine;
        $this->kpiService = $kpiService;
    }

    public function index(Request $request)
    {
        $kInput = $request->query('k', '0');
        $k = (int) $kInput; // 0 = auto via Silhouette Score, 2..5 = explicit
        $platformCode = $request->query('platform', 'all');
        $preset = $request->query('period', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $clusterFilter = $request->query('cluster_filter', 'all');
        $search = $request->query('search');

        $periodStart = null;
        $periodEnd = null;
        if ($preset !== 'all' || (!empty($startDate) && !empty($endDate))) {
            $effectivePreset = (!empty($startDate) && !empty($endDate)) ? 'custom' : $preset;
            $range = $this->kpiService->resolveDateRange($effectivePreset, $startDate, $endDate);
            $periodStart = $range['start_date'] ?? $range['start'];
            $periodEnd = $range['end_date'] ?? $range['end'];
        } else {
            $range = ['label' => 'Semua Periode (All-Time)', 'preset' => 'all', 'start_date' => '', 'end_date' => ''];
        }

        $this->recommendationEngine->ensureDefaultBusinessParams();
        $latestResult = ClusteringResult::where('is_latest', true)->first();
        $campaignCount = Campaign::count();

        // Check if Data Iklan (campaigns or ad_performances) has changed since last recommendation calculation
        $latestRec = Recommendation::where('is_latest', true)->first();
        $latestDataTs = collect([
            Campaign::max('updated_at'),
            \App\Models\AdPerformance::max('updated_at'),
        ])->filter()->max();

        $needsRefresh = !$latestRec
            || ($latestDataTs && $latestRec->computed_at && Carbon::parse($latestDataTs)->gt($latestRec->computed_at))
            || $latestRec->rule_version !== RecommendationEngineService::RULE_VERSION
            || (($latestRec->period_start?->toDateString() ?? null) !== $periodStart)
            || (($latestRec->period_end?->toDateString() ?? null) !== $periodEnd);

        // Auto-run clustering + recommendations whenever Data Iklan is newly inputted/updated or period changes
        if ((!$latestResult || $needsRefresh) && $campaignCount >= 2) {
            try {
                $run = $this->fastApiService->runClustering($k);
                $latestResult = $run['result'];
                $this->recommendationEngine->generateRecommendations($latestResult, $periodStart, $periodEnd, 'all');
            } catch (\Throwable $e) {
                $this->recommendationEngine->generateRecommendations($latestResult, $periodStart, $periodEnd, 'all');
            }
        } elseif ($needsRefresh && $campaignCount >= 1) {
            $this->recommendationEngine->generateRecommendations($latestResult, $periodStart, $periodEnd, 'all');
        }

        // Load latest recommendations sorted by priority (Tinggi -> Sedang -> Rendah -> Info)
        $recQuery = Recommendation::where('is_latest', true)
            ->with(['campaign.platform', 'platform', 'latestFeedback']);

        if ($platformCode !== 'all') {
            $recQuery->whereHas('platform', fn($q) => $q->where('code', $platformCode));
        }

        if (!empty($search)) {
            $recQuery->whereHas('campaign', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('campaign_code', 'like', "%{$search}%");
            });
        }

        $priorityOrder = ['Tinggi' => 1, 'Sedang' => 2, 'Rendah' => 3, 'Info' => 4];
        $recommendations = $recQuery->get()->sortBy(function ($r) use ($priorityOrder) {
            return [
                $priorityOrder[$r->priority] ?? 9,
                -$r->health_score,
            ];
        })->values();

        // Summary counts per status + average health score
        $statusCounts = [
            'Skala' => $recommendations->where('status', 'Skala')->count(),
            'Pertahankan' => $recommendations->where('status', 'Pertahankan')->count(),
            'Optimasi' => $recommendations->where('status', 'Optimasi')->count(),
            'Evaluasi' => $recommendations->where('status', 'Evaluasi')->count(),
            'Hentikan' => $recommendations->where('status', 'Hentikan')->count(),
            'Data Belum Cukup' => $recommendations->where('status', 'Data Belum Cukup')->count(),
        ];
        $avgHealthScore = $recommendations->isNotEmpty() ? (int) round($recommendations->avg('health_score')) : 0;

        // Fetch details for K-Means table & charts
        $detailsQuery = ClusteringDetail::with(['campaign.platform']);
        if ($latestResult) {
            $detailsQuery->where('clustering_result_id', $latestResult->id);
        }
        if ($clusterFilter !== 'all') {
            $detailsQuery->where('cluster_label', (int) $clusterFilter);
        }
        if (!empty($search)) {
            $detailsQuery->whereHas('campaign', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('campaign_code', 'like', "%{$search}%");
            });
        }

        $details = $detailsQuery->paginate(10)->withQueryString();
        $allDetails = $latestResult ? $latestResult->details()->with('campaign.platform')->get() : collect();

        // Scatter Plot: ROAS (X) vs CPA (Y) colored by cluster
        $scatterDatasets = [];
        $clusterPalette = [
            'Bintang' => ['bg' => '#10B981', 'border' => '#059669'],
            'Potensial' => ['bg' => '#F59E0B', 'border' => '#D97706'],
            'Boros' => ['bg' => '#EF4444', 'border' => '#DC2626'],
            'Tidak Aktif' => ['bg' => '#6B7280', 'border' => '#4B5563'],
        ];
        $fallbackColors = [
            0 => ['bg' => '#10B981', 'border' => '#059669'],
            1 => ['bg' => '#F59E0B', 'border' => '#D97706'],
            2 => ['bg' => '#EF4444', 'border' => '#DC2626'],
            3 => ['bg' => '#8B5CF6', 'border' => '#7C3AED'],
            4 => ['bg' => '#3B82F6', 'border' => '#2563EB'],
        ];

        foreach ($allDetails->groupBy('cluster_label') as $cLabel => $items) {
            $cName = $items->first()->cluster_name ?? "Klaster {$cLabel}";
            $color = $clusterPalette[$cName] ?? ($fallbackColors[$cLabel] ?? ['bg' => '#6B7280', 'border' => '#4B5563']);
            $points = [];

            foreach ($items as $item) {
                $feats = $item->features_values ?? [];
                $points[] = [
                    'x' => (float) ($feats['roas'] ?? 0),
                    'y' => (float) ($feats['cpr'] ?? 0),
                    'name' => $item->campaign->name ?? 'Kampanye',
                    'spend' => $feats['spend'] ?? 0,
                    'platform' => $item->campaign->platform->name ?? '',
                ];
            }

            $scatterDatasets[] = [
                'label' => $cName,
                'data' => $points,
                'backgroundColor' => $color['bg'],
                'borderColor' => $color['border'],
                'pointRadius' => 7,
                'pointHoverRadius' => 9,
            ];
        }

        // Donut spend distribution
        $donutLabels = [];
        $donutData = [];
        $donutColors = [];
        $totalClusterSpend = 0.0;

        if ($latestResult && !empty($latestResult->clusters_summary)) {
            foreach ($latestResult->clusters_summary as $cSum) {
                $lbl = $cSum['cluster_name'] ?? 'Klaster';
                $donutLabels[] = $lbl . " ({$cSum['count']} Iklan)";
                $sp = (float) ($cSum['total_spend'] ?? 0);
                $donutData[] = $sp;
                $totalClusterSpend += $sp;

                $cIdx = $cSum['cluster_label'] ?? 0;
                $cColor = $clusterPalette[$lbl]['bg'] ?? ($fallbackColors[$cIdx]['bg'] ?? '#6B7280');
                $donutColors[] = $cColor;
            }
        }

        // Budget simulation totals
        $totalCurrentBudget = $recommendations->sum(fn($r) => $r->kpi_evidence['current_budget'] ?? 0);
        $totalProposedBudget = $recommendations->sum(fn($r) => $r->kpi_evidence['proposed_budget'] ?? 0);

        $platforms = Platform::all();
        $businessParam = BusinessParam::first();
        $fastApiOnline = $this->fastApiService->isHealthy();

        return view('clustering.index', compact(
            'latestResult',
            'details',
            'allDetails',
            'recommendations',
            'statusCounts',
            'avgHealthScore',
            'totalCurrentBudget',
            'totalProposedBudget',
            'platforms',
            'platformCode',
            'range',
            'preset',
            'k',
            'clusterFilter',
            'search',
            'scatterDatasets',
            'donutLabels',
            'donutData',
            'donutColors',
            'totalClusterSpend',
            'businessParam',
            'fastApiOnline',
            'campaignCount'
        ));
    }

    /**
     * Trigger "Hitung ulang" (K-Means + 3-Layer Recommendation Engine).
     */
    public function run(Request $request)
    {
        $k = (int) $request->input('k', 0); // 0 = auto via Silhouette
        if ($k !== 0) {
            $k = max(2, min(5, $k));
        }

        $platformCode = $request->input('platform', 'all');
        $preset = $request->input('period', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $periodStart = null;
        $periodEnd = null;
        if ($preset !== 'all' || (!empty($startDate) && !empty($endDate))) {
            $effectivePreset = (!empty($startDate) && !empty($endDate)) ? 'custom' : $preset;
            $range = $this->kpiService->resolveDateRange($effectivePreset, $startDate, $endDate);
            $periodStart = $range['start_date'] ?? $range['start'];
            $periodEnd = $range['end_date'] ?? $range['end'];
        }

        $campaignsQuery = Campaign::query();
        if ($platformCode !== 'all') {
            $campaignsQuery->whereHas('platform', fn($q) => $q->where('code', $platformCode));
        }
        if ($periodStart && $periodEnd) {
            $campaignsQuery->whereDate('start_date', '<=', $periodEnd)
                           ->whereDate('end_date', '>=', $periodStart);
        }
        $filteredIds = $campaignsQuery->pluck('id')->all();

        if (count($filteredIds) < 2) {
            return redirect()->route('clustering.index', [
                'k' => $k,
                'platform' => $platformCode,
                'period' => $preset,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ])->with('error', "Minimal 2 kampanye diperlukan pada filter terpilih untuk menghitung ulang klaster & rekomendasi (saat ini: " . count($filteredIds) . ").");
        }

        try {
            $run = $this->fastApiService->runClustering($k, $filteredIds);
            $latestResult = $run['result'];
            $recs = $this->recommendationEngine->generateRecommendations($latestResult, $periodStart, $periodEnd, $platformCode);

            $sil = number_format((float) $latestResult->silhouette_score, 3);
            $ms = $latestResult->ml_recommendations['total_pipeline_ms'] ?? ($latestResult->ml_recommendations['processing_time_ms'] ?? 0);
            $sec = number_format($ms / 1000, 2);

            return redirect()->route('clustering.index', [
                'k' => $k,
                'platform' => $platformCode,
                'period' => $preset,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ])->with('success', "Rekomendasi & K-Means (K={$latestResult->k_value}, Silhouette={$sil}) berhasil dihitung ulang untuk {$recs->count()} kampanye dalam {$sec} detik!");
        } catch (\Throwable $e) {
            return redirect()->route('clustering.index', ['k' => $k])
                ->with('error', 'Gagal menghitung ulang rekomendasi: ' . $e->getMessage());
        }
    }

    /**
     * Store owner feedback ("Diterima / Ditolak / Ditunda") on a recommendation.
     */
    public function storeFeedback(Request $request, Recommendation $recommendation)
    {
        $validated = $request->validate([
            'decision' => 'required|in:Diterima,Ditolak,Ditunda',
            'notes' => 'nullable|string|max:500',
        ]);

        RecommendationFeedback::create([
            'recommendation_id' => $recommendation->id,
            'user_id' => auth()->id(),
            'decision' => $validated['decision'],
            'notes' => $validated['notes'] ?? null,
            'decided_at' => Carbon::now(),
        ]);

        return back()->with('success', "Keputusan '{$validated['decision']}' untuk kampanye {$recommendation->campaign->name} berhasil disimpan.");
    }

    /**
     * Export clustering & recommendation result to CSV.
     */
    public function exportCsv()
    {
        $latestResult = ClusteringResult::where('is_latest', true)->first();
        if (!$latestResult) {
            return back()->with('error', 'Belum ada hasil klasterisasi untuk diunduh.');
        }

        $details = $latestResult->details()->with('campaign.platform')->get();
        $filename = "kmeans_recommendations_k{$latestResult->k_value}_" . date('Ymd_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = ['ID Kampanye', 'Kode', 'Nama Kampanye', 'Platform', 'Klaster', 'Biaya (Spend)', 'Omzet (Revenue)', 'Pesanan', 'CTR (%)', 'CPC (IDR)', 'CPA (Cost/Pesanan)', 'ROAS', 'Jarak ke Centroid', 'Rekomendasi Tindakan'];

        $callback = function() use ($details, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($details as $d) {
                $feats = $d->features_values ?? [];
                fputcsv($file, [
                    $d->campaign_id,
                    $d->campaign->campaign_code ?? '',
                    $d->campaign->name ?? '',
                    $d->campaign->platform->name ?? '',
                    $d->cluster_name,
                    $feats['spend'] ?? 0,
                    $feats['revenue'] ?? 0,
                    $feats['orders'] ?? 0,
                    ($feats['ctr'] ?? 0) . '%',
                    $feats['cpc'] ?? 0,
                    $feats['cpr'] ?? 0,
                    $feats['roas'] ?? 0,
                    $d->distance_to_centroid,
                    $d->action_recommendation,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
