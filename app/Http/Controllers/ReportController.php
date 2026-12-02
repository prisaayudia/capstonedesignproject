<?php

namespace App\Http\Controllers;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\ClusteringResult;
use App\Models\Platform;
use App\Models\ReportArchive;
use App\Services\KpiService;
use App\Services\PlatformComparisonService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected KpiService $kpiService;
    protected PlatformComparisonService $comparisonService;

    public function __construct(KpiService $kpiService, PlatformComparisonService $comparisonService)
    {
        $this->kpiService = $kpiService;
        $this->comparisonService = $comparisonService;
    }

    public function index(Request $request)
    {
        $preset = $request->query('period', '30d');
        $range = $this->kpiService->resolveDateRange($preset);

        $kpi = $this->kpiService->aggregatePerformance(
            AdPerformance::whereHas('campaign', function ($cq) use ($range) {
                $cq->whereDate('start_date', '<=', $range['end_date'])
                   ->whereDate('end_date', '>=', $range['start_date']);
            })
        );

        $archives = ReportArchive::orderBy('generated_at', 'desc')->paginate(5);
        $platforms = Platform::all();

        return view('reports.index', compact('kpi', 'range', 'archives', 'platforms'));
    }

    /**
     * Generate or download printable executive report view.
     */
    public function generate(Request $request)
    {
        $reportType = $request->query('type', 'executive');
        $format = $request->query('format', 'view'); // view, print, csv
        $preset = $request->query('period', '30d');
        $range = $this->kpiService->resolveDateRange($preset);

        $kpi = $this->kpiService->aggregatePerformance(
            AdPerformance::whereHas('campaign', function ($cq) use ($range) {
                $cq->whereDate('start_date', '<=', $range['end_date'])
                   ->whereDate('end_date', '>=', $range['start_date']);
            })
        );

        $platformData = $this->comparisonService->getComparisonData($range['start_date'], $range['end_date']);

        $topCampaigns = Campaign::with(['platform', 'adPerformances'])
            ->whereDate('start_date', '<=', $range['end_date'])
            ->whereDate('end_date', '>=', $range['start_date'])
            ->get()
            ->map(function ($camp) {
                $spend = (float) $camp->adPerformances->sum('actual_spend');
                $revenue = (float) $camp->adPerformances->sum('revenue');
                $orders = (int) $camp->adPerformances->sum('orders');
                $camp->spend = $spend;
                $camp->revenue = $revenue;
                $camp->orders = $orders;
                $camp->roas = $spend > 0 ? round($revenue / $spend, 2) : 0;
                $camp->cpr = $orders > 0 ? round($spend / $orders, 0) : 0;
                return $camp;
            })
            ->filter(fn($c) => $c->spend > 0)
            ->sortByDesc('roas')
            ->values();

        $latestClustering = ClusteringResult::where('is_latest', true)->first();

        // Save entry into report archives
        $docTitles = [
            'executive' => 'Laporan Eksekutif & Kinerja Iklan Multi-Kanal',
            'platform' => 'Laporan Perbandingan & Atribusi Platform',
            'campaign' => 'Laporan Audit Manajemen Kampanye',
            'clustering' => 'Laporan Klasterisasi & Preskriptif K-Means',
            'custom' => 'Laporan Kustom Multi-Dimensi',
        ];

        $docTitle = $docTitles[$reportType] ?? 'Laporan Kinerja Pemasaran Pasta Nafisa';

        ReportArchive::create([
            'document_name' => "{$docTitle} - " . Carbon::now()->translatedFormat('F Y') . ($format === 'csv' ? '.csv' : '.pdf'),
            'document_code' => 'RPT-' . date('Ym') . '-' . sprintf('%04d', rand(100, 9999)),
            'category' => ucfirst($reportType),
            'period_data' => $range['label'],
            'created_by' => auth()->user()->name ?? 'Nafisa Admin',
            'file_size' => $format === 'csv' ? '820 KB' : '2.8 MB',
            'format' => strtoupper($format === 'view' ? 'PDF' : $format),
            'generated_at' => Carbon::now(),
            'status' => 'Tersedia',
        ]);

        if ($format === 'csv') {
            return $this->exportReportCsv($topCampaigns, $docTitle);
        }

        return view('reports.print', compact(
            'docTitle',
            'reportType',
            'range',
            'kpi',
            'platformData',
            'topCampaigns',
            'latestClustering'
        ));
    }

    protected function exportReportCsv($campaigns, $title)
    {
        $filename = str_replace(' ', '_', strtolower($title)) . '_' . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = ['Kode Kampanye', 'Nama Kampanye', 'Platform', 'Menu', 'Spend (IDR)', 'Revenue (IDR)', 'Pesanan', 'ROAS', 'CPR (IDR)'];

        $callback = function() use ($campaigns, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($campaigns as $c) {
                fputcsv($file, [
                    $c->campaign_code,
                    $c->name,
                    $c->platform->name ?? '',
                    $c->product_menu,
                    $c->spend,
                    $c->revenue,
                    $c->orders,
                    $c->roas,
                    $c->cpr,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}

