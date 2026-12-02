<?php

namespace Tests\Unit;

use App\Services\KpiService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    public function test_kpi_service_calculates_comparison_percentages(): void
    {
        $kpiService = new KpiService();
        $current = [
            'spend' => 1200000,
            'revenue' => 6000000,
            'impressions' => 15000,
            'clicks' => 1200,
            'orders' => 150,
            'roas' => 5.0,
            'ctr' => 8.0,
        ];
        $previous = [
            'spend' => 1000000,
            'revenue' => 5000000,
            'impressions' => 10000,
            'clicks' => 1000,
            'orders' => 100,
            'roas' => 5.0,
            'ctr' => 10.0,
        ];

        $comparison = $kpiService->calculateComparison($current, $previous, 'vs bln lalu');

        $this->assertEquals(20.0, $comparison['spend']['change']);
        $this->assertEquals(20.0, $comparison['revenue']['change']);
        $this->assertEquals(50.0, $comparison['impressions']['change']);
        $this->assertEquals(20.0, $comparison['clicks']['change']);
        $this->assertEquals(50.0, $comparison['orders']['change']);
        $this->assertEquals(0.0, $comparison['roas']['change']);
        $this->assertEquals(-20.0, $comparison['ctr']['change']);
    }

    public function test_kpi_service_handles_zero_previous_gracefully(): void
    {
        $kpiService = new KpiService();
        $current = ['spend' => 500000, 'revenue' => 2000000];
        $previous = ['spend' => 0, 'revenue' => 0];

        $comparison = $kpiService->calculateComparison($current, $previous);

        $this->assertEquals(100.0, $comparison['spend']['change']);
        $this->assertEquals(100.0, $comparison['revenue']['change']);
    }
}
