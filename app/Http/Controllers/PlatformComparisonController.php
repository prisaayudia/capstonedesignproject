<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Platform;
use App\Services\KpiService;
use App\Services\PlatformComparisonService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PlatformComparisonController extends Controller
{
    protected PlatformComparisonService $comparisonService;
    protected KpiService $kpiService;

    public function __construct(PlatformComparisonService $comparisonService, KpiService $kpiService)
    {
        $this->comparisonService = $comparisonService;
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
        $filterPlatforms = Platform::all();

        $data = $this->comparisonService->getComparisonData(
            $range['start_date'] ?? $range['start'],
            $range['end_date'] ?? $range['end'],
            $platformCode,
            $selectedCampaign?->id,
            $search
        );

        return view('platform_comparison.index', [
            'range' => $range,
            'preset' => $preset,
            'platformCode' => $platformCode,
            'campaignId' => $campaignId,
            'search' => $search,
            'allCampaigns' => $allCampaigns,
            'selectedCampaign' => $selectedCampaign,
            'filterPlatforms' => $filterPlatforms,
            'platforms' => $data['platforms'],
            'overall' => $data['overall'],
            'weekly_trend' => $data['weekly_trend'],
            'strategic_summary' => $data['strategic_summary'],
            'top_platform' => $data['top_platform'],
        ]);
    }
}

