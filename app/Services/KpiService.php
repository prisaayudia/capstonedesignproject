<?php

namespace App\Services;

use App\Models\AdPerformance;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KpiService
{
    /**
     * Resolve date range from string preset or custom dates.
     */
    public function resolveDateRange(?string $preset = '30d', ?string $startDate = null, ?string $endDate = null): array
    {
        $today = Carbon::today();

        switch ($preset) {
            case 'today':
            case 'hari_ini':
                $start = $today->copy();
                $end = $today->copy();
                $label = 'Hari Ini (' . $today->translatedFormat('d M Y') . ')';
                break;

            case '7d':
            case '7_hari':
                $start = $today->copy()->subDays(6);
                $end = $today->copy();
                $label = '7 Hari Terakhir';
                break;

            case 'this_month':
            case 'bulan_ini':
                $start = $today->copy()->startOfMonth();
                $end = $today->copy()->endOfMonth();
                $label = 'Bulan Ini (' . $today->translatedFormat('F Y') . ')';
                break;

            case 'last_month':
            case 'bulan_lalu':
                $start = $today->copy()->subMonth()->startOfMonth();
                $end = $today->copy()->subMonth()->endOfMonth();
                $label = 'Bulan Lalu (' . $start->translatedFormat('F Y') . ')';
                break;

            case 'custom':
            case 'kustom':
                $start = $startDate ? Carbon::parse($startDate) : $today->copy()->subDays(29);
                $end = $endDate ? Carbon::parse($endDate) : $today->copy();
                $label = $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y');
                break;

            case '30d':
            case '30_hari':
            default:
                $start = $today->copy()->subDays(29);
                $end = $today->copy();
                $label = '30 Hari Terakhir';
                break;
        }

        return [
            'start' => $start->startOfDay()->toDateTimeString(),
            'end' => $end->endOfDay()->toDateTimeString(),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'start_carbon' => $start,
            'end_carbon' => $end,
            'label' => $label,
            'preset' => $preset,
        ];
    }

    /**
     * Calculate core KPIs from raw metrics.
     */
    public function calculateMetrics(
        float $spend,
        float $revenue,
        int $impressions,
        int $clicks,
        int $orders,
        float $budget = 0
    ): array {
        $ctr = $impressions > 0 ? ($clicks / $impressions) * 100 : 0.0;
        $cpc = $clicks > 0 ? $spend / $clicks : 0.0;
        $roas = $spend > 0 ? $revenue / $spend : 0.0;
        $cpr = $orders > 0 ? $spend / $orders : 0.0;
        $conversionRate = $clicks > 0 ? ($orders / $clicks) * 100 : 0.0;
        $aov = $orders > 0 ? $revenue / $orders : 0.0;
        $budgetUtilization = $budget > 0 ? ($spend / $budget) * 100 : 0.0;
        $netProfit = $revenue - $spend;
        $cpm = $impressions > 0 ? ($spend / $impressions) * 1000 : 0.0;

        return [
            'spend' => round($spend, 2),
            'revenue' => round($revenue, 2),
            'impressions' => $impressions,
            'clicks' => $clicks,
            'orders' => $orders,
            'budget' => round($budget, 2),
            'ctr' => round($ctr, 2),
            'cpc' => round($cpc, 2),
            'roas' => round($roas, 2),
            'cpr' => round($cpr, 2),
            'conversion_rate' => round($conversionRate, 2),
            'aov' => round($aov, 2),
            'budget_utilization' => round($budgetUtilization, 2),
            'net_profit' => round($netProfit, 2),
            'cpm' => round($cpm, 2),
        ];
    }

    /**
     * Aggregate KPIs for a given query or filter.
     */
    public function aggregatePerformance(Builder $query): array
    {
        $spend = (float) (clone $query)->sum('actual_spend');
        $revenue = (float) (clone $query)->sum('revenue');
        $impressions = (int) (clone $query)->sum('impressions');
        $clicks = (int) (clone $query)->sum('clicks');
        $orders = (int) (clone $query)->sum('orders');

        return $this->calculateMetrics($spend, $revenue, $impressions, $clicks, $orders);
    }

    /**
     * Resolve the previous period date range of equivalent duration.
     */
    public function resolvePreviousDateRange(array $currentRange): array
    {
        $start = ($currentRange['start_carbon'] ?? Carbon::parse($currentRange['start']))->copy();
        $end = ($currentRange['end_carbon'] ?? Carbon::parse($currentRange['end']))->copy();
        $preset = $currentRange['preset'] ?? '30d';

        switch ($preset) {
            case 'this_month':
            case 'bulan_ini':
                $prevStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
                $prevEnd = $start->copy()->subMonthNoOverflow()->endOfMonth();
                $label = 'vs bln lalu';
                break;

            case 'last_month':
            case 'bulan_lalu':
                $prevStart = $start->copy()->subMonthsNoOverflow(2)->startOfMonth();
                $prevEnd = $start->copy()->subMonthsNoOverflow(2)->endOfMonth();
                $label = 'vs 2 bln lalu';
                break;

            case 'today':
            case 'hari_ini':
                $prevStart = $start->copy()->subDay()->startOfDay();
                $prevEnd = $start->copy()->subDay()->endOfDay();
                $label = 'vs kemarin';
                break;

            case '7d':
            case '7_hari':
                $diffDays = 7;
                $prevEnd = $start->copy()->subDay()->endOfDay();
                $prevStart = $prevEnd->copy()->subDays($diffDays - 1)->startOfDay();
                $label = 'vs 7 hr lalu';
                break;

            case '30d':
            case '30_hari':
            default:
                $diffDays = max(1, (int) round($start->diffInDays($end)) + 1);
                $prevEnd = $start->copy()->subDay()->endOfDay();
                $prevStart = $prevEnd->copy()->subDays($diffDays - 1)->startOfDay();
                $label = in_array($preset, ['30d', '30_hari']) ? 'vs 30 hr lalu' : 'vs periode lalu';
                break;
        }

        return [
            'start' => $prevStart->startOfDay()->toDateTimeString(),
            'end' => $prevEnd->endOfDay()->toDateTimeString(),
            'start_date' => $prevStart->toDateString(),
            'end_date' => $prevEnd->toDateString(),
            'start_carbon' => $prevStart,
            'end_carbon' => $prevEnd,
            'label' => $label,
        ];
    }

    /**
     * Calculate comparison percentages between current and previous period.
     */
    public function calculateComparison(array $currentKpi, array $previousKpi, string $periodLabel = 'vs periode lalu'): array
    {
        $metrics = ['spend', 'revenue', 'impressions', 'clicks', 'orders', 'roas', 'ctr'];
        $comparison = [];

        foreach ($metrics as $metric) {
            $curr = (float) ($currentKpi[$metric] ?? 0);
            $prev = (float) ($previousKpi[$metric] ?? 0);

            if ($prev == 0.0) {
                // If previous was 0 and current is 0, change is 0.0%
                // If current > 0, it indicates 100% new data growth
                $pct = $curr > 0 ? 100.0 : 0.0;
            } else {
                $pct = round((($curr - $prev) / abs($prev)) * 100, 1);
            }

            $comparison[$metric] = [
                'current' => $curr,
                'previous' => $prev,
                'change' => $pct,
                'direction' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat'),
                'label' => $periodLabel,
            ];
        }

        return $comparison;
    }

    /**
     * Format currency to Indonesian Rupiah representation.
     */
    public static function formatRupiah(float $amount, bool $compact = false): string
    {
        if ($compact) {
            if ($amount >= 1000000000) {
                return 'Rp ' . number_format($amount / 1000000000, 2, ',', '.') . ' M';
            }
            if ($amount >= 1000000) {
                return 'Rp ' . number_format($amount / 1000000, 1, ',', '.') . 'jt';
            }
            if ($amount >= 1000) {
                return 'Rp ' . number_format($amount / 1000, 0, ',', '.') . 'rb';
            }
        }

        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Normalize Indonesian/English formatted numeric inputs (e.g. "150000,50", "1.500.000,25", "150.000")
     * before framework numeric validation while leaving genuinely non-numeric strings intact.
     */
    public static function parseFormattedNumber(mixed $val): mixed
    {
        if ($val === null || $val === '' || is_int($val) || is_float($val)) {
            return $val;
        }
        if (!is_string($val)) {
            return $val;
        }

        $str = trim($val);
        $str = str_ireplace(['rp', 'idr', ' '], '', $str);
        $str = trim($str);

        if ($str === '' || !preg_match('/^-?[0-9.,]+$/', $str) || !preg_match('/\d/', $str)) {
            return $val;
        }

        $hasDot = str_contains($str, '.');
        $hasComma = str_contains($str, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            $parts = explode(',', $str);
            $intDigits = ltrim($parts[0], '-');
            if (count($parts) > 2 || (strlen($intDigits) <= 3 && strlen($parts[1]) === 3 && (int) $intDigits >= 1)) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace(',', '.', $str);
            }
        } elseif ($hasDot) {
            $parts = explode('.', $str);
            $intDigits = ltrim($parts[0], '-');
            if (count($parts) > 2 || (strlen($intDigits) <= 3 && strlen($parts[1]) === 3 && (int) $intDigits >= 1)) {
                $str = str_replace('.', '', $str);
            }
        }

        return is_numeric($str) ? (string) $str : $val;
    }

    /**
     * Format numbers with thousand separators.
     */
    public static function formatNumber(float|int $num, int $decimals = 0): string
    {
        return number_format($num, $decimals, ',', '.');
    }
}

