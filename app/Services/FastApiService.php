<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\ClusteringDetail;
use App\Models\ClusteringResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class FastApiService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.fastapi.url', env('FASTAPI_URL', 'http://127.0.0.1:8001'));
    }

    /**
     * Check if the FastAPI service is healthy and reachable.
     */
    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(2)->get("{$this->baseUrl}/health");
            return $response->successful() && ($response->json('status') === 'healthy' || $response->json('status') === 'ok');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Prepare feature dataset for campaigns.
     */
    public function prepareCampaignDataset(): array
    {
        $campaigns = Campaign::with(['adPerformances', 'platform'])->get();
        $dataset = [];

        foreach ($campaigns as $camp) {
            $spend = (float) $camp->adPerformances->sum('actual_spend');
            $revenue = (float) $camp->adPerformances->sum('revenue');
            $impressions = (int) $camp->adPerformances->sum('impressions');
            $clicks = (int) $camp->adPerformances->sum('clicks');
            $orders = (int) $camp->adPerformances->sum('orders');

            $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;
            $cpc = $clicks > 0 ? round($spend / $clicks, 2) : 0.0;
            $roas = $spend > 0 ? round($revenue / $spend, 2) : 0.0;
            $cpr = $orders > 0 ? round($spend / $orders, 2) : 0.0;

            $dataset[] = [
                'campaign_id' => $camp->id,
                'campaign_code' => $camp->campaign_code,
                'name' => $camp->name,
                'platform' => $camp->platform->name ?? 'Unknown',
                'spend' => $spend,
                'revenue' => $revenue,
                'impressions' => $impressions,
                'clicks' => $clicks,
                'orders' => $orders,
                'ctr' => $ctr,
                'cpc' => $cpc,
                'cpr' => $cpr,
                'roas' => $roas,
            ];
        }

        return $dataset;
    }

    /**
     * Execute K-Means clustering with given K.
     */
    public function runClustering(int $k = 3): array
    {
        $dataset = $this->prepareCampaignDataset();

        if (count($dataset) < $k) {
            throw new \Exception("Jumlah data kampanye (" . count($dataset) . ") lebih sedikit dari jumlah K ({$k}).");
        }

        $resultPayload = null;

        // 1. First try HTTP FastAPI
        if ($this->isHealthy()) {
            try {
                $response = Http::timeout(10)->post("{$this->baseUrl}/cluster", [
                    'k' => $k,
                    'campaigns' => $dataset,
                ]);

                if ($response->successful()) {
                    $resultPayload = $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning("FastAPI HTTP request failed: " . $e->getMessage());
            }
        }

        // 2. If FastAPI HTTP server is not running, run Python script directly via CLI
        if (!$resultPayload) {
            $resultPayload = $this->runPythonCli($dataset, $k);
        }

        // 3. Save result to database
        return $this->saveClusteringResult($resultPayload, $k);
    }

    /**
     * Fallback direct execution using the Python virtual environment CLI.
     */
    protected function runPythonCli(array $dataset, int $k): array
    {
        $pythonBin = base_path('ml_service/venv/bin/python');
        if (!file_exists($pythonBin)) {
            $pythonBin = 'python3';
        }

        $scriptPath = base_path('ml_service/cluster_cli.py');
        $inputJson = json_encode(['k' => $k, 'campaigns' => $dataset]);

        $process = new Process([$pythonBin, $scriptPath, $inputJson]);
        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception("Eksekusi Python gagal: " . $process->getErrorOutput());
        }

        $output = $process->getOutput();
        $json = json_decode($output, true);

        if (!$json || !isset($json['clusters'])) {
            throw new \Exception("Format output Python tidak valid: " . substr($output, 0, 200));
        }

        return $json;
    }

    /**
     * Persist clustering results to database.
     */
    protected function saveClusteringResult(array $data, int $k): array
    {
        // Unmark previous latest
        ClusteringResult::where('is_latest', true)->update(['is_latest' => false]);

        $result = ClusteringResult::create([
            'run_at' => Carbon::now(),
            'k_value' => $k,
            'features_used' => [
                'spend', 'revenue', 'impressions', 'clicks', 'orders', 'ctr', 'cpc', 'cpr', 'roas'
            ],
            'inertia' => $data['inertia'] ?? 0,
            'silhouette_score' => $data['silhouette_score'] ?? 0,
            'total_campaigns' => count($data['clusters'] ?? []),
            'clusters_summary' => $data['clusters_summary'] ?? [],
            'elbow_scores' => $data['elbow_scores'] ?? [],
            'is_latest' => true,
            'notes' => 'K-Means Clustering dieksekusi dengan StandardScaler dan Scikit-learn',
        ]);

        foreach ($data['clusters'] as $item) {
            ClusteringDetail::create([
                'clustering_result_id' => $result->id,
                'campaign_id' => $item['campaign_id'],
                'cluster_label' => $item['cluster_label'],
                'cluster_name' => $item['cluster_name'],
                'distance_to_centroid' => $item['distance_to_centroid'] ?? 0,
                'features_values' => $item['features'] ?? [],
                'action_recommendation' => $item['action_recommendation'] ?? 'Tinjau Kampanye',
            ]);
        }

        return [
            'result_id' => $result->id,
            'result' => $result->load('details.campaign.platform'),
            'data' => $data,
        ];
    }
}

