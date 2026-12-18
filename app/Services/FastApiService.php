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
     * Prepare feature dataset for campaigns (optionally filtered by campaign IDs).
     */
    public function prepareCampaignDataset(?array $campaignIds = null): array
    {
        $query = Campaign::with(['adPerformances', 'platform']);
        if ($campaignIds !== null) {
            $query->whereIn('id', $campaignIds);
        }
        $campaigns = $query->get();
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
     * Execute K-Means clustering with given K (0 = auto via Silhouette Score).
     */
    public function runClustering(int $k = 0, ?array $campaignIds = null): array
    {
        $dataset = $this->prepareCampaignDataset($campaignIds);
        $minRequired = $k > 0 ? $k : 2;

        if (count($dataset) < $minRequired) {
            throw new \Exception("Jumlah data kampanye (" . count($dataset) . ") lebih sedikit dari minimal ({$minRequired}).");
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
     * Execute diminishing-returns ad spend forecasting via FastAPI or Python CLI fallback.
     */
    public function runForecasting(array $payload): array
    {
        if ($this->isHealthy()) {
            try {
                $response = Http::timeout(10)->post("{$this->baseUrl}/forecast", $payload);
                if ($response->successful()) {
                    $json = $response->json();
                    if (is_array($json) && isset($json['primary_forecast'])) {
                        $json['execution_source'] = 'fastapi';
                        return $json;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("FastAPI /forecast HTTP request failed: " . $e->getMessage());
            }
        }

        $json = $this->runForecastCli($payload);
        $json['execution_source'] = 'python_cli';
        return $json;
    }

    /**
     * Execute forecast_cli.py directly using the configured Python binary and stdin payload.
     */
    protected function runForecastCli(array $payload): array
    {
        $pythonBin = base_path('ml_service/venv/bin/python');
        if (!file_exists($pythonBin)) {
            $pythonBin = 'python3';
        }

        $scriptPath = base_path('ml_service/forecast_cli.py');
        $inputJson = json_encode($payload);

        $process = new Process([$pythonBin, $scriptPath]);
        $process->setInput($inputJson);
        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception("Eksekusi Forecasting Python gagal: " . ($process->getErrorOutput() ?: $process->getOutput()));
        }

        $output = $process->getOutput();
        $json = json_decode($output, true);

        if (!is_array($json) || !isset($json['primary_forecast'])) {
            throw new \Exception("Format output Forecasting Python tidak valid: " . substr($output, 0, 200));
        }

        return $json;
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

        $actualK = (int) ($data['k'] ?? ($k > 0 ? $k : 2));

        $result = ClusteringResult::create([
            'run_at' => Carbon::now(),
            'k_value' => $actualK,
            'features_used' => [
                'spend', 'revenue', 'impressions', 'clicks', 'orders', 'ctr', 'cpc', 'cpr', 'roas'
            ],
            'inertia' => $data['inertia'] ?? 0,
            'silhouette_score' => $data['silhouette_score'] ?? 0,
            'total_campaigns' => count($data['clusters'] ?? []),
            'clusters_summary' => $data['clusters_summary'] ?? [],
            'elbow_scores' => $data['elbow_scores'] ?? [],
            'ml_recommendations' => [
                'processing_time_ms' => $data['processing_time_ms'] ?? 0,
                'k_auto_selected' => $data['k_auto_selected'] ?? false,
            ],
            'is_latest' => true,
            'notes' => 'K-Means Clustering (StandardScaler & Scikit-learn) + 3-Layer Prescriptive Engine',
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

