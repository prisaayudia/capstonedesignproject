<?php

namespace App\Http\Controllers;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\Platform;
use App\Services\KpiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected KpiService $kpiService;

    public function __construct(KpiService $kpiService)
    {
        $this->kpiService = $kpiService;
    }

    public function index(Request $request)
    {
        // Dashboard menampilkan Total Akumulasi Keseluruhan (All-Time Lifetime Overview)
        $range = [
            'label' => 'Total Akumulasi Keseluruhan (All-Time)',
            'preset' => 'all',
        ];

        // Core Aggregate KPIs (Seluruh Riwayat Data Iklan Tanpa Filter)
        $perfQuery = AdPerformance::query();
        $kpi = $this->kpiService->aggregatePerformance($perfQuery);

        // Tren Pertumbuhan Dinamis (30 Hari Terakhir vs 30 Hari Sebelumnya) untuk indikator arah
        $current30Range = $this->kpiService->resolveDateRange('30d');
        $prev30Range = $this->kpiService->resolvePreviousDateRange($current30Range);

        $curr30Query = AdPerformance::whereHas('campaign', function ($cq) use ($current30Range) {
            $cq->whereDate('start_date', '<=', $current30Range['end_date'])
               ->whereDate('end_date', '>=', $current30Range['start_date']);
        });
        $prev30Query = AdPerformance::whereHas('campaign', function ($cq) use ($prev30Range) {
            $cq->whereDate('start_date', '<=', $prev30Range['end_date'])
               ->whereDate('end_date', '>=', $prev30Range['start_date']);
        });

        $curr30Kpi = $this->kpiService->aggregatePerformance($curr30Query);
        $prev30Kpi = $this->kpiService->aggregatePerformance($prev30Query);
        $comparison = $this->kpiService->calculateComparison($curr30Kpi, $prev30Kpi, 'tren 30 hr');

        // Data tren bulanan untuk Grafik Kinerja (Model A: Sumbu X: 12 Bulan Penuh Jan - Des, Sumbu Y: Kombinasi ROAS 3 Platform)
        $records = AdPerformance::with(['platform', 'campaign'])->get();

        // Tentukan tahun acuan data (berdasarkan data terbaru atau tahun sekarang)
        $latestRecordDate = $records->map(function ($item) {
            return $item->campaign && $item->campaign->start_date 
                ? Carbon::parse($item->campaign->start_date) 
                : Carbon::parse($item->report_date);
        })->max();

        $activeYear = $latestRecordDate ? $latestRecordDate->year : Carbon::now()->year;

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $chartDates = [];
        $chartSpend = [];
        $chartRevenue = [];
        $chartGofood = [];
        $chartGrabfood = [];
        $chartShopeefood = [];
        $chartGofoodRoas = [];
        $chartGrabfoodRoas = [];
        $chartShopeefoodRoas = [];
        $chartPlatformDetails = [];

        for ($m = 1; $m <= 12; $m++) {
            $monthLabel = $monthNames[$m];
            $chartDates[] = $monthLabel;

            // Ambil item yang berada di tahun dan bulan ini
            $mItems = $records->filter(function ($item) use ($activeYear, $m) {
                $date = $item->campaign && $item->campaign->start_date 
                    ? Carbon::parse($item->campaign->start_date) 
                    : Carbon::parse($item->report_date);
                return $date->year == $activeYear && $date->month == $m;
            });

            $mSpend = (float) $mItems->sum('actual_spend');
            $mRev = (float) $mItems->sum('revenue');
            $chartSpend[] = $mSpend;
            $chartRevenue[] = $mRev;

            $gfItems = $mItems->filter(fn($i) => ($i->platform->code ?? '') === 'gofood');
            $grbItems = $mItems->filter(fn($i) => ($i->platform->code ?? '') === 'grabfood');
            $spfItems = $mItems->filter(fn($i) => ($i->platform->code ?? '') === 'shopeefood');

            $gfSpend = (float) $gfItems->sum('actual_spend');
            $gfRev = (float) $gfItems->sum('revenue');
            $gfRoas = $gfSpend > 0 ? round($gfRev / $gfSpend, 2) : 0.0;

            $grbSpend = (float) $grbItems->sum('actual_spend');
            $grbRev = (float) $grbItems->sum('revenue');
            $grbRoas = $grbSpend > 0 ? round($grbRev / $grbSpend, 2) : 0.0;

            $spfSpend = (float) $spfItems->sum('actual_spend');
            $spfRev = (float) $spfItems->sum('revenue');
            $spfRoas = $spfSpend > 0 ? round($spfRev / $spfSpend, 2) : 0.0;

            $chartGofood[] = $gfSpend;
            $chartGrabfood[] = $grbSpend;
            $chartShopeefood[] = $spfSpend;

            $chartGofoodRoas[] = $gfRoas;
            $chartGrabfoodRoas[] = $grbRoas;
            $chartShopeefoodRoas[] = $spfRoas;

            $chartPlatformDetails[] = [
                'month_name' => $monthLabel . ' ' . $activeYear,
                'gofood' => [
                    'spend' => $gfSpend,
                    'revenue' => $gfRev,
                    'roas' => $gfRoas,
                ],
                'grabfood' => [
                    'spend' => $grbSpend,
                    'revenue' => $grbRev,
                    'roas' => $grbRoas,
                ],
                'shopeefood' => [
                    'spend' => $spfSpend,
                    'revenue' => $spfRev,
                    'roas' => $spfRoas,
                ],
                'total' => [
                    'spend' => $mSpend,
                    'revenue' => $mRev,
                    'roas' => $mSpend > 0 ? round($mRev / $mSpend, 2) : 0.0,
                ],
            ];
        }

        // Distribusi & Breakdown Platform (Seluruh Riwayat Platform)
        $platforms = Platform::with('adPerformances')->get();

        $platformSummary = [];
        $totalSpendAll = $kpi['spend'] > 0 ? $kpi['spend'] : 1;

        foreach ($platforms as $p) {
            $pSpend = (float) $p->adPerformances->sum('actual_spend');
            $pRev = (float) $p->adPerformances->sum('revenue');
            $pOrders = (int) $p->adPerformances->sum('orders');
            $pRoas = $pSpend > 0 ? round($pRev / $pSpend, 2) : 0.0;
            $pShare = round(($pSpend / $totalSpendAll) * 100, 1);

            $platformSummary[$p->code] = [
                'platform' => $p,
                'spend' => $pSpend,
                'revenue' => $pRev,
                'orders' => $pOrders,
                'roas' => $pRoas,
                'spend_share' => $pShare,
            ];
        }

        // Data Perbandingan 3 Platform (Sumbu X: Platform GoFood, GrabFood, ShopeeFood; Sumbu Y: Biaya Iklan vs Pendapatan Iklan)
        $chartPlatformNames = ['GoFood', 'GrabFood', 'ShopeeFood'];
        $chartPlatformCodes = ['gofood', 'grabfood', 'shopeefood'];
        $chartPlatformSpend = [];
        $chartPlatformRevenue = [];
        $chartPlatformRoas = [];
        $chartPlatformProfit = [];

        foreach ($chartPlatformCodes as $code) {
            $plat = $platforms->firstWhere('code', $code);
            $pSpend = $plat ? (float) $plat->adPerformances->sum('actual_spend') : 0.0;
            $pRev = $plat ? (float) $plat->adPerformances->sum('revenue') : 0.0;
            $pRoas = $pSpend > 0 ? round($pRev / $pSpend, 2) : 0.0;
            $pProfit = $pRev - $pSpend;

            $chartPlatformSpend[] = $pSpend;
            $chartPlatformRevenue[] = $pRev;
            $chartPlatformRoas[] = $pRoas;
            $chartPlatformProfit[] = $pProfit;
        }

        // Top Performing Campaigns Sepanjang Waktu
        $topCampaigns = Campaign::with(['platform', 'adPerformances'])
            ->get()
            ->map(function ($camp) {
                $spend = (float) $camp->adPerformances->sum('actual_spend');
                $revenue = (float) $camp->adPerformances->sum('revenue');
                $orders = (int) $camp->adPerformances->sum('orders');
                $roas = $spend > 0 ? round($revenue / $spend, 2) : 0.0;

                $camp->period_spend = $spend;
                $camp->period_revenue = $revenue;
                $camp->period_orders = $orders;
                $camp->period_roas = $roas;
                return $camp;
            })
            ->filter(fn($c) => $c->period_spend > 0)
            ->sortByDesc('period_roas')
            ->take(5);

        return view('dashboard.index', compact(
            'kpi',
            'comparison',
            'range',
            'activeYear',
            'chartDates',
            'chartSpend',
            'chartRevenue',
            'chartGofood',
            'chartGrabfood',
            'chartShopeefood',
            'chartGofoodRoas',
            'chartGrabfoodRoas',
            'chartShopeefoodRoas',
            'chartPlatformDetails',
            'chartPlatformNames',
            'chartPlatformSpend',
            'chartPlatformRevenue',
            'chartPlatformRoas',
            'chartPlatformProfit',
            'platformSummary',
            'topCampaigns'
        ));
    }
}
