<?php

namespace App\Http\Controllers;

use App\Models\Platform;
use App\Services\ForecastingService;
use App\Services\KpiService;
use Illuminate\Http\Request;

class ForecastingController extends Controller
{
    protected ForecastingService $forecastingService;

    public function __construct(ForecastingService $forecastingService)
    {
        $this->forecastingService = $forecastingService;
    }

    /**
     * Render the Forecasting simulation page with initial/query parameters.
     */
    public function index(Request $request)
    {
        $platforms = Platform::all();
        $validPlatformCodes = array_merge(['all'], $platforms->pluck('code')->map(fn($c) => strtolower($c))->all());

        $defaultSpend = $this->forecastingService->defaultPlannedSpend();
        $plannedSpend = (float) $request->query('planned_spend', $defaultSpend);
        if ($plannedSpend <= 0) {
            $plannedSpend = $defaultSpend;
        }

        $platformCode = strtolower((string) $request->query('platform', 'all'));
        if (!in_array($platformCode, $validPlatformCodes, true)) {
            $platformCode = 'all';
        }

        $horizonDays = max(1, min(365, (int) $request->query('horizon_days', 30)));
        $historyWindow = (string) $request->query('history_window', 'all');
        if (!in_array($historyWindow, ['all', '30d', '90d'], true)) {
            $historyWindow = 'all';
        }

        $forecastData = $this->forecastingService->forecast(
            $plannedSpend,
            $platformCode,
            $horizonDays,
            $historyWindow
        );

        return view('forecasting.index', compact(
            'platforms',
            'plannedSpend',
            'platformCode',
            'horizonDays',
            'historyWindow',
            'forecastData'
        ));
    }

    /**
     * Run forecasting calculation from form submit or AJAX JSON request.
     */
    public function predict(Request $request)
    {
        if ($request->has('planned_spend') && $request->input('planned_spend') !== null && $request->input('planned_spend') !== '') {
            $request->merge([
                'planned_spend' => KpiService::parseFormattedNumber($request->input('planned_spend')),
            ]);
        }

        $platformCodes = Platform::pluck('code')->map(fn($c) => strtolower($c))->all();
        $allowedPlatforms = implode(',', array_merge(['all'], $platformCodes));

        $validated = $request->validate([
            'planned_spend' => 'required|numeric|gt:0',
            'platform' => "required|in:{$allowedPlatforms}",
            'horizon_days' => 'required|integer|min:1|max:365',
            'history_window' => 'nullable|in:all,30d,90d',
        ], [
            'planned_spend.required' => 'Nominal biaya iklan wajib diisi.',
            'planned_spend.numeric' => 'Nominal biaya iklan harus berupa angka.',
            'planned_spend.gt' => 'Nominal biaya iklan harus lebih besar dari Rp 0.',
            'platform.in' => 'Platform yang dipilih tidak valid.',
            'horizon_days.min' => 'Durasi minimal 1 hari.',
            'horizon_days.max' => 'Durasi maksimal 365 hari.',
        ]);

        $plannedSpend = (float) $validated['planned_spend'];
        $platformCode = strtolower($validated['platform']);
        $horizonDays = (int) $validated['horizon_days'];
        $historyWindow = $validated['history_window'] ?? 'all';

        $forecastData = $this->forecastingService->forecast(
            $plannedSpend,
            $platformCode,
            $horizonDays,
            $historyWindow
        );

        if ($request->expectsJson()) {
            return response()->json($forecastData);
        }

        return redirect()->route('forecasting.index', [
            'planned_spend' => $plannedSpend,
            'platform' => $platformCode,
            'horizon_days' => $horizonDays,
            'history_window' => $historyWindow,
        ]);
    }
}
