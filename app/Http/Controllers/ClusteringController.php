<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\ClusteringDetail;
use App\Models\ClusteringResult;
use App\Services\FastApiService;
use Illuminate\Http\Request;

class ClusteringController extends Controller
{
    protected FastApiService $fastApiService;

    public function __construct(FastApiService $fastApiService)
    {
        $this->fastApiService = $fastApiService;
    }

    public function index(Request $request)
    {
        $k = (int) $request->query('k', 3);
        $clusterFilter = $request->query('cluster_filter', 'all');
        $search = $request->query('search');

        // Check if latest clustering result exists
        $latestResult = ClusteringResult::where('is_latest', true)->first();

        // Count available campaigns before attempting auto-clustering
        $campaignCount = Campaign::count();

        // Only auto-run clustering if there is no existing result AND enough campaigns exist (min K)
        if (!$latestResult && $campaignCount >= $k) {
            try {
                $run = $this->fastApiService->runClustering($k);
                $latestResult = $run['result'];
            } catch (\Throwable $e) {
                // If ML service is unavailable, fall through to empty state
                $latestResult = null;
            }
        }

        // Fetch details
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

        // Prepare Scatter Plot data (CPR vs ROAS)
        $scatterDatasets = [];
        $clusterColors = [
            0 => ['bg' => '#10B981', 'border' => '#059669', 'label' => 'High Performance'],
            1 => ['bg' => '#F59E0B', 'border' => '#D97706', 'label' => 'Medium Performance'],
            2 => ['bg' => '#EF4444', 'border' => '#DC2626', 'label' => 'Low Performance'],
            3 => ['bg' => '#8B5CF6', 'border' => '#7C3AED', 'label' => 'Cluster 4'],
            4 => ['bg' => '#3B82F6', 'border' => '#2563EB', 'label' => 'Cluster 5'],
        ];

        foreach ($allDetails->groupBy('cluster_label') as $cLabel => $items) {
            $color = $clusterColors[$cLabel] ?? ['bg' => '#6B7280', 'border' => '#4B5563', 'label' => "Cluster {$cLabel}"];
            $points = [];

            foreach ($items as $item) {
                $feats = $item->features_values ?? [];
                $cpr = $feats['cpr'] ?? 0;
                $roas = $feats['roas'] ?? 0;

                $points[] = [
                    'x' => (float) $cpr,
                    'y' => (float) $roas,
                    'name' => $item->campaign->name ?? 'Kampanye',
                    'spend' => $feats['spend'] ?? 0,
                    'platform' => $item->campaign->platform->name ?? '',
                ];
            }

            $scatterDatasets[] = [
                'label' => $items->first()->cluster_name ?? $color['label'],
                'data' => $points,
                'backgroundColor' => $color['bg'],
                'borderColor' => $color['border'],
                'pointRadius' => 6,
                'pointHoverRadius' => 8,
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
                $donutColors[] = $clusterColors[$cIdx]['bg'] ?? '#6B7280';
            }
        }

        $fastApiOnline = $this->fastApiService->isHealthy();

        return view('clustering.index', compact(
            'latestResult',
            'details',
            'allDetails',
            'k',
            'clusterFilter',
            'search',
            'scatterDatasets',
            'donutLabels',
            'donutData',
            'donutColors',
            'totalClusterSpend',
            'fastApiOnline',
            'campaignCount'
        ));
    }

    /**
     * Trigger new clustering run.
     */
    public function run(Request $request)
    {
        $k = (int) $request->input('k', 3);
        $k = max(2, min(5, $k));

        // Guard: need at least K campaigns to cluster
        $campaignCount = Campaign::count();
        if ($campaignCount < $k) {
            return redirect()->route('clustering.index', ['k' => $k])
                ->with('error', "Minimal {$k} kampanye diperlukan untuk klasterisasi K={$k}. Saat ini hanya ada {$campaignCount} kampanye. Silakan tambah data iklan terlebih dahulu.");
        }

        try {
            $this->fastApiService->runClustering($k);
            return redirect()->route('clustering.index', ['k' => $k])
                ->with('success', "Klasterisasi K-Means (K={$k}) berhasil dieksekusi menggunakan Scikit-learn!");
        } catch (\Throwable $e) {
            return redirect()->route('clustering.index', ['k' => $k])
                ->with('error', 'Gagal menjalankan klasterisasi: ' . $e->getMessage());
        }
    }

    /**
     * Export clustering result to CSV.
     */
    public function exportCsv()
    {
        $latestResult = ClusteringResult::where('is_latest', true)->first();
        if (!$latestResult) {
            return back()->with('error', 'Belum ada hasil klasterisasi untuk diunduh.');
        }

        $details = $latestResult->details()->with('campaign.platform')->get();
        $filename = "kmeans_clustering_result_k{$latestResult->k_value}_" . date('Ymd_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = ['ID Kampanye', 'Kode', 'Nama Kampanye', 'Platform', 'Klaster', 'Biaya (Spend)', 'Omzet (Revenue)', 'Pesanan', 'CTR (%)', 'CPC (IDR)', 'CPR (Cost/Pesanan)', 'ROAS', 'Jarak ke Centroid', 'Rekomendasi Tindakan'];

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

