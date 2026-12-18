<?php

namespace App\Http\Controllers;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\ClusteringResult;
use App\Models\Platform;
use App\Models\Recommendation;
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
        $filtered = $this->resolveFilteredReportData($request);

        $archives = ReportArchive::orderBy('generated_at', 'desc')->paginate(5);
        $platforms = Platform::all();
        $allCampaigns = Campaign::with('platform')->orderBy('start_date', 'desc')->get();

        return view('reports.index', [
            'kpi' => $filtered['kpi'],
            'range' => $filtered['range'],
            'preset' => $filtered['preset'],
            'platformCode' => $filtered['platformCode'],
            'campaignId' => $filtered['campaignId'],
            'campaigns' => $filtered['campaigns'],
            'platformData' => $filtered['platformData'],
            'archives' => $archives,
            'platforms' => $platforms,
            'allCampaigns' => $allCampaigns,
        ]);
    }

    /**
     * Generate or download unified printable PDF view or CSV report with filters.
     */
    public function generate(Request $request)
    {
        $format = $request->query('format', 'view'); // view, pdf, csv
        $filtered = $this->resolveFilteredReportData($request);

        $range = $filtered['range'];
        $kpi = $filtered['kpi'];
        $platformData = $filtered['platformData'];
        $topCampaigns = $filtered['campaigns'];
        $platformCode = $filtered['platformCode'];

        $latestClustering = ClusteringResult::where('is_latest', true)->first();
        $recommendations = Recommendation::where('is_latest', true)
            ->with(['platform', 'campaign'])
            ->when($platformCode !== 'all', fn($q) => $q->whereHas('platform', fn($pq) => $pq->where('code', $platformCode)))
            ->get();

        $docTitle = 'Laporan Terpadu Kinerja Iklan Multi-Kanal Pasta Nafisa';
        $reportType = 'unified';
        $platformLabel = $platformCode === 'all' ? 'Semua Platform' : ucfirst($platformCode);
        $nowWib = Carbon::now('Asia/Jakarta');

        if ($format === 'csv') {
            $csvContent = $this->buildReportCsvContent($topCampaigns);
            $fileSize = $this->formatBytes(strlen($csvContent));

            ReportArchive::create([
                'document_name' => "{$docTitle} ({$platformLabel}) - " . $nowWib->translatedFormat('d M Y, H.i') . '.csv',
                'document_code' => 'RPT-' . $nowWib->format('Ym') . '-' . sprintf('%04d', rand(100, 9999)),
                'category' => 'Laporan Terpadu',
                'period_data' => $range['label'] . " ({$platformLabel})",
                'created_by' => auth()->user()->name ?? 'Nafisa Admin',
                'file_size' => $fileSize,
                'format' => 'CSV',
                'generated_at' => Carbon::now(),
                'status' => 'Tersedia',
            ]);

            $filename = str_replace(' ', '_', strtolower($docTitle)) . '_' . $nowWib->format('Ymd_His') . '.csv';
            return response($csvContent, 200, [
                'Content-type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ]);
        }

        $renderedHtml = view('reports.print', compact(
            'docTitle',
            'reportType',
            'range',
            'kpi',
            'platformData',
            'topCampaigns',
            'latestClustering',
            'recommendations',
            'platformCode'
        ))->render();

        ReportArchive::create([
            'document_name' => "{$docTitle} ({$platformLabel}) - " . $nowWib->translatedFormat('d M Y, H.i') . '.pdf',
            'document_code' => 'RPT-' . $nowWib->format('Ym') . '-' . sprintf('%04d', rand(100, 9999)),
            'category' => 'Laporan Terpadu',
            'period_data' => $range['label'] . " ({$platformLabel})",
            'created_by' => auth()->user()->name ?? 'Nafisa Admin',
            'file_size' => $this->formatBytes(strlen($renderedHtml)),
            'format' => 'PDF',
            'generated_at' => Carbon::now(),
            'status' => 'Tersedia',
        ]);

        return response($renderedHtml);
    }

    public function destroyArchive(ReportArchive $archive)
    {
        $archive->delete();
        return back()->with('success', 'Riwayat dokumen berhasil dihapus.');
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    protected function buildReportCsvContent($campaigns): string
    {
        $columns = ['Kode Kampanye', 'Nama Kampanye', 'Platform', 'Menu', 'Tanggal Mulai', 'Tanggal Selesai', 'Spend (IDR)', 'Revenue (IDR)', 'Pesanan', 'CTR (%)', 'ROAS', 'CPR (IDR)'];
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $columns);

        foreach ($campaigns as $c) {
            fputcsv($handle, [
                $c->campaign_code,
                $c->name,
                $c->platform->name ?? '',
                $c->product_menu,
                $c->start_date ? Carbon::parse($c->start_date)->format('Y-m-d') : '',
                $c->end_date ? Carbon::parse($c->end_date)->format('Y-m-d') : '',
                $c->spend,
                $c->revenue,
                $c->orders,
                $c->ctr . '%',
                $c->roas,
                $c->cpr,
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);
        return $content ?: '';
    }

    protected function resolveFilteredReportData(Request $request): array
    {
        $preset = $request->query('period', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $platformCode = $request->query('platform', 'all');
        $campaignId = $request->query('campaign_id', 'all');

        if (!empty($startDate) && !empty($endDate)) {
            $preset = 'custom';
            $range = $this->kpiService->resolveDateRange('custom', $startDate, $endDate);
        } elseif ($preset !== 'all') {
            $range = $this->kpiService->resolveDateRange($preset);
        } else {
            $minDate = Campaign::min('start_date');
            $maxDate = Campaign::max('end_date');
            $range = [
                'preset' => 'all',
                'label' => 'Semua Periode (All-Time)',
                'start_date' => $minDate ? Carbon::parse($minDate)->toDateString() : Carbon::now()->startOfMonth()->toDateString(),
                'end_date' => $maxDate ? Carbon::parse($maxDate)->toDateString() : Carbon::now()->endOfMonth()->toDateString(),
                'start' => $minDate ? Carbon::parse($minDate)->startOfDay()->toDateTimeString() : Carbon::now()->startOfMonth()->toDateTimeString(),
                'end' => $maxDate ? Carbon::parse($maxDate)->endOfDay()->toDateTimeString() : Carbon::now()->endOfMonth()->toDateTimeString(),
            ];
        }

        $selectedPlatform = $platformCode !== 'all' ? Platform::where('code', $platformCode)->first() : null;
        $selectedCampaignId = (!empty($campaignId) && $campaignId !== 'all') ? (int) $campaignId : null;

        $perfQuery = AdPerformance::query();
        if ($preset !== 'all') {
            $perfQuery->whereHas('campaign', function ($cq) use ($range) {
                $cq->whereDate('start_date', '<=', $range['end_date'])
                   ->whereDate('end_date', '>=', $range['start_date']);
            });
        }
        if ($selectedPlatform) {
            $perfQuery->where('platform_id', $selectedPlatform->id);
        }
        if ($selectedCampaignId) {
            $perfQuery->where('campaign_id', $selectedCampaignId);
        }

        $kpi = $this->kpiService->aggregatePerformance($perfQuery);

        $platformData = $this->comparisonService->getComparisonData(
            $range['start_date'],
            $range['end_date'],
            $platformCode,
            $selectedCampaignId
        );

        $campaignsQuery = Campaign::with(['platform', 'adPerformances']);
        if ($preset !== 'all') {
            $campaignsQuery->whereDate('start_date', '<=', $range['end_date'])
                           ->whereDate('end_date', '>=', $range['start_date']);
        }
        if ($selectedPlatform) {
            $campaignsQuery->where('platform_id', $selectedPlatform->id);
        }
        if ($selectedCampaignId) {
            $campaignsQuery->where('id', $selectedCampaignId);
        }

        $campaigns = $campaignsQuery->get()->map(function ($camp) {
            $spend = (float) $camp->adPerformances->sum('actual_spend');
            $revenue = (float) $camp->adPerformances->sum('revenue');
            $orders = (int) $camp->adPerformances->sum('orders');
            $clicks = (int) $camp->adPerformances->sum('clicks');
            $impressions = (int) $camp->adPerformances->sum('impressions');
            $camp->spend = $spend;
            $camp->revenue = $revenue;
            $camp->orders = $orders;
            $camp->clicks = $clicks;
            $camp->impressions = $impressions;
            $camp->ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0;
            $camp->roas = $spend > 0 ? round($revenue / $spend, 2) : 0;
            $camp->cpr = $orders > 0 ? round($spend / $orders, 0) : 0;
            return $camp;
        })->sortByDesc('roas')->values();

        return compact('range', 'preset', 'platformCode', 'campaignId', 'kpi', 'platformData', 'campaigns');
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

        $columns = ['Kode Kampanye', 'Nama Kampanye', 'Platform', 'Menu', 'Tanggal Mulai', 'Tanggal Selesai', 'Spend (IDR)', 'Revenue (IDR)', 'Pesanan', 'CTR (%)', 'ROAS', 'CPR (IDR)'];

        $callback = function () use ($campaigns, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($campaigns as $c) {
                fputcsv($file, [
                    $c->campaign_code,
                    $c->name,
                    $c->platform->name ?? '',
                    $c->product_menu,
                    $c->start_date ? Carbon::parse($c->start_date)->format('Y-m-d') : '',
                    $c->end_date ? Carbon::parse($c->end_date)->format('Y-m-d') : '',
                    $c->spend,
                    $c->revenue,
                    $c->orders,
                    $c->ctr . '%',
                    $c->roas,
                    $c->cpr,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
