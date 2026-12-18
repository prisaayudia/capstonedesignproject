<?php

namespace App\Http\Controllers;

use App\Models\AdPerformance;
use App\Models\BusinessParam;
use App\Models\Campaign;
use App\Models\Platform;
use App\Services\KpiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdvertisingAnalyticsController extends Controller
{
    protected KpiService $kpiService;

    public function __construct(KpiService $kpiService)
    {
        $this->kpiService = $kpiService;
    }

    public function index(Request $request)
    {
        $platformCode = $request->query('platform', 'all');
        $preset = $request->query('period');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $campaignId = $request->query('campaign_id');
        $search = $request->query('search');
        $sortBy = $request->query('sort_by', 'roas_desc');

        // All campaigns for event selector dropdown
        $allCampaigns = Campaign::with('platform')->orderBy('start_date', 'desc')->get();

        $selectedCampaign = null;
        if (!empty($campaignId) && $campaignId !== 'all') {
            $selectedCampaign = Campaign::with('platform')->find($campaignId);
        }

        // If specific campaign selected and dates are empty, default to that campaign active dates
        if ($selectedCampaign && empty($startDate) && empty($endDate) && empty($preset)) {
            $startDate = Carbon::parse($selectedCampaign->start_date)->toDateString();
            $endDate = Carbon::parse($selectedCampaign->end_date)->toDateString();
            $preset = 'custom';
        }

        // Default to '30d' if everything is empty
        if (empty($preset) && (empty($startDate) || empty($endDate))) {
            $preset = '30d';
        } elseif (!empty($startDate) && !empty($endDate)) {
            $preset = 'custom';
        }

        $range = $this->kpiService->resolveDateRange($preset, $startDate, $endDate);
        $platforms = Platform::all();

        $selectedPlatform = null;
        if ($platformCode !== 'all') {
            $selectedPlatform = Platform::where('code', $platformCode)->first();
        }

        // Base query: filter by campaign promo period overlap, platform, and campaign_id
        $perfQuery = AdPerformance::whereHas('campaign', function ($cq) use ($range) {
            $cq->whereDate('start_date', '<=', $range['end_date'])
               ->whereDate('end_date', '>=', $range['start_date']);
        });

        if ($selectedPlatform) {
            $perfQuery->where('platform_id', $selectedPlatform->id);
        }

        if ($selectedCampaign) {
            $perfQuery->where('campaign_id', $selectedCampaign->id);
        }

        // Aggregate 8 KPIs
        $kpi = $this->kpiService->aggregatePerformance($perfQuery);

        // Previous period comparison (100% from DB)
        $prevRange = $this->kpiService->resolvePreviousDateRange($range);
        $prevPerfQuery = AdPerformance::whereHas('campaign', function ($cq) use ($prevRange) {
            $cq->whereDate('start_date', '<=', $prevRange['end_date'])
               ->whereDate('end_date', '>=', $prevRange['start_date']);
        });
        if ($selectedPlatform) {
            $prevPerfQuery->where('platform_id', $selectedPlatform->id);
        }
        if ($selectedCampaign) {
            $prevPerfQuery->where('campaign_id', $selectedCampaign->id);
        }
        $prevKpi = $this->kpiService->aggregatePerformance($prevPerfQuery);
        $comparison = $this->kpiService->calculateComparison($kpi, $prevKpi, $prevRange['label']);

        // Extra real diffs for CPC, CPR, CVR
        $cpcDiff = ($prevKpi['cpc'] > 0) ? round($kpi['cpc'] - $prevKpi['cpc']) : null;
        $cprDiff = ($prevKpi['cpr'] > 0) ? round($kpi['cpr'] - $prevKpi['cpr']) : null;
        $cvrDiff = ($prevKpi['conversion_rate'] > 0) ? round($kpi['conversion_rate'] - $prevKpi['conversion_rate'], 2) : null;

        // Business breakeven ROAS from business_params table (if exists)
        $businessParam = BusinessParam::where('platform_id', $selectedPlatform?->id)->first()
            ?? BusinessParam::whereNull('platform_id')->first();
        $roasBreakeven = $businessParam ? (float) $businessParam->roas_breakeven : null;

        // Weekly Spend vs Revenue (Mg 1, Mg 2, Mg 3, Mg 4)
        $start = Carbon::parse($range['start_date'] ?? $range['start']);
        $monthLabel = $start->translatedFormat('M');
        $weeks = [
            ['label' => "Mg 1 ({$monthLabel})", 'start' => $start->copy()->startOfMonth()->startOfDay()->toDateString(), 'end' => $start->copy()->startOfMonth()->addDays(6)->toDateString()],
            ['label' => "Mg 2 ({$monthLabel})", 'start' => $start->copy()->startOfMonth()->addDays(7)->toDateString(), 'end' => $start->copy()->startOfMonth()->addDays(13)->toDateString()],
            ['label' => "Mg 3 ({$monthLabel})", 'start' => $start->copy()->startOfMonth()->addDays(14)->toDateString(), 'end' => $start->copy()->startOfMonth()->addDays(20)->toDateString()],
            ['label' => "Mg 4 ({$monthLabel})", 'start' => $start->copy()->startOfMonth()->addDays(21)->toDateString(), 'end' => $start->copy()->endOfMonth()->toDateString()],
        ];

        $weeklySpend = [];
        $weeklyRevenue = [];
        $weeklyLabels = [];

        foreach ($weeks as $w) {
            $weeklyLabels[] = $w['label'];
            $wQ = AdPerformance::whereHas('campaign', function ($cq) use ($w) {
                $cq->whereDate('start_date', '<=', $w['end'])
                   ->whereDate('end_date', '>=', $w['start']);
            });
            if ($selectedPlatform) {
                $wQ->where('platform_id', $selectedPlatform->id);
            }
            if ($selectedCampaign) {
                $wQ->where('campaign_id', $selectedCampaign->id);
            }
            $weeklySpend[] = (float) (clone $wQ)->sum('actual_spend');
            $weeklyRevenue[] = (float) (clone $wQ)->sum('revenue');
        }

        // Platform clicks distribution
        $platformClicks = [];
        $totalClicksAll = $kpi['clicks'] > 0 ? $kpi['clicks'] : 1;
        foreach ($platforms as $p) {
            $pQ = AdPerformance::where('platform_id', $p->id)
                ->whereHas('campaign', function ($cq) use ($range) {
                    $cq->whereDate('start_date', '<=', $range['end_date'])
                       ->whereDate('end_date', '>=', $range['start_date']);
                });
            if ($selectedCampaign) {
                $pQ->where('campaign_id', $selectedCampaign->id);
            }
            $pClk = (int) $pQ->sum('clicks');
            $platformClicks[$p->code] = [
                'name' => $p->name,
                'clicks' => $pClk,
                'pct' => round(($pClk / $totalClicksAll) * 100, 1),
                'color' => $p->badge_color,
            ];
        }

        // Campaigns table: filter by promo period overlap, platform, campaign, and search
        $campaignsQuery = Campaign::with(['platform', 'adPerformances'])
            ->whereDate('start_date', '<=', $range['end_date'])
            ->whereDate('end_date', '>=', $range['start_date']);

        if ($selectedPlatform) {
            $campaignsQuery->where('platform_id', $selectedPlatform->id);
        }

        if ($selectedCampaign) {
            $campaignsQuery->where('id', $selectedCampaign->id);
        }

        if (!empty($search)) {
            $campaignsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('campaign_code', 'like', "%{$search}%")
                  ->orWhere('product_menu', 'like', "%{$search}%")
                  ->orWhere('search_query', 'like', "%{$search}%");
            });
        }

        $campaigns = $campaignsQuery->get()->map(function ($c) {
            $spend = (float) $c->adPerformances->sum('actual_spend');
            $revenue = (float) $c->adPerformances->sum('revenue');
            $impressions = (int) $c->adPerformances->sum('impressions');
            $clicks = (int) $c->adPerformances->sum('clicks');
            $orders = (int) $c->adPerformances->sum('orders');

            $c->period_spend = $spend;
            $c->period_revenue = $revenue;
            $c->period_impressions = $impressions;
            $c->period_clicks = $clicks;
            $c->period_orders = $orders;
            $c->period_ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;
            $c->period_cpc = $clicks > 0 ? round($spend / $clicks, 2) : 0.0;
            $c->period_roas = $spend > 0 ? round($revenue / $spend, 2) : 0.0;
            $c->period_cpr = $orders > 0 ? round($spend / $orders, 2) : 0.0;
            return $c;
        });

        // Sorting
        if ($sortBy === 'roas_desc') {
            $campaigns = $campaigns->sortByDesc('period_roas');
        } elseif ($sortBy === 'spend_desc') {
            $campaigns = $campaigns->sortByDesc('period_spend');
        } elseif ($sortBy === 'revenue_desc') {
            $campaigns = $campaigns->sortByDesc('period_revenue');
        } elseif ($sortBy === 'cpr_asc') {
            $campaigns = $campaigns->sortBy('period_cpr');
        }

        $totalBudget = (float) $campaigns->sum('budget');
        $budgetUtilization = $totalBudget > 0 ? round(($kpi['spend'] / $totalBudget) * 100, 1) : null;

        // Paginate collection manually
        $perPage = 10;
        $page = $request->query('page', 1);
        $totalCampaigns = $campaigns->count();
        $paginatedCampaigns = new \Illuminate\Pagination\LengthAwarePaginator(
            $campaigns->forPage($page, $perPage)->values(),
            $totalCampaigns,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('analytics.index', compact(
            'kpi',
            'prevKpi',
            'comparison',
            'cpcDiff',
            'cprDiff',
            'cvrDiff',
            'roasBreakeven',
            'budgetUtilization',
            'range',
            'platforms',
            'platformCode',
            'weeklyLabels',
            'weeklySpend',
            'weeklyRevenue',
            'platformClicks',
            'paginatedCampaigns',
            'search',
            'sortBy',
            'allCampaigns',
            'selectedCampaign',
            'campaignId',
            'startDate',
            'endDate'
        ));
    }
}
