<?php

namespace Tests\Feature;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\Platform;
use App\Models\User;
use App\Services\KpiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PastaNafisaAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected bool $seed = true; // runs DatabaseSeeder (UserSeeder + PlatformSeeder only)

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::where('email', 'admin@pastanafisa.id')->firstOrFail();
    }

    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }

    public function test_user_can_login_with_valid_credentials()
    {
        $response = $this->post('/login', [
            'email' => 'admin@pastanafisa.id',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_user_cannot_login_with_invalid_password()
    {
        $response = $this->post('/login', [
            'email' => 'admin@pastanafisa.id',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_loads_for_authenticated_user()
    {
        $response = $this->actingAs($this->user)->get('/');
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Performa Iklan Pasta Nafisa');
        $response->assertSee('Advertising Spend');
        $response->assertSee('Total Revenue');
    }

    public function test_advertising_analytics_loads_successfully()
    {
        $response = $this->actingAs($this->user)->get('/analytics');
        $response->assertStatus(200);
        $response->assertSee('Kinerja Kampanye Iklan Multi-Saluran');
        $response->assertSee('ROAS');
        $response->assertSee('CTR');
    }

    public function test_advertising_analytics_supports_unified_filter_bar()
    {
        $platform = Platform::first();
        $campaign = Campaign::create([
            'platform_id' => $platform->id,
            'name' => 'Promo Spesial Natal 2026',
            'campaign_code' => 'XMAS-2026',
            'product_menu' => 'Lasagna Keju Panggang',
            'objective' => 'Sales',
            'target_audience' => 'All',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-31',
            'budget' => 2000000,
            'status' => 'active',
        ]);

        AdPerformance::create([
            'campaign_id' => $campaign->id,
            'platform_id' => $platform->id,
            'report_date' => '2026-12-20',
            'actual_spend' => 300000,
            'impressions' => 6000,
            'clicks' => 600,
            'orders' => 50,
            'revenue' => 1500000,
        ]);

        $response = $this->actingAs($this->user)->get('/analytics?' . http_build_query([
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-31',
            'campaign_id' => $campaign->id,
            'platform' => $platform->code,
            'search' => 'Lasagna',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Promo Spesial Natal 2026');
        $response->assertSee('Lasagna Keju Panggang');
    }

    public function test_platform_comparison_loads_successfully()
    {
        $response = $this->actingAs($this->user)->get('/platform-comparison');
        $response->assertStatus(200);
        $response->assertSee('Platform Comparison');
        $response->assertSee('ShopeeFood');
        $response->assertSee('GoFood');
        $response->assertSee('GrabFood');
    }

    public function test_user_can_create_campaign_and_ad_performance()
    {
        $platform = Platform::first();

        $response = $this->actingAs($this->user)->post('/ad-data', [
            'platform_id' => $platform->id,
            'name' => 'Test Campaign Fettuccine Fest',
            'product_menu' => 'Fettuccine Alfredo',
            'objective' => 'Awareness Menu Baru',
            'target_audience' => 'Jabodetabek Foodies',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'budget' => 2500000,
            'report_date' => date('Y-m-d'),
            'actual_spend' => 1500000,
            'impressions' => 45000,
            'clicks' => 2200,
            'orders' => 110,
            'revenue' => 6000000,
            'notes' => 'Testing create campaign',
        ]);

        $response->assertRedirect('/ad-data');
        $this->assertDatabaseHas('campaigns', [
            'name' => 'Test Campaign Fettuccine Fest',
        ]);
    }

    public function test_user_can_create_campaign_without_optional_metrics()
    {
        $platform = Platform::first();

        $response = $this->actingAs($this->user)->post('/ad-data', [
            'platform_id' => $platform->id,
            'name' => 'Test Campaign Tanpa Metrik',
            'product_menu' => 'Lasagna Klasik',
            'objective' => 'Awareness',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'budget' => 2000000,
        ]);

        $response->assertRedirect('/ad-data');
        $this->assertDatabaseHas('campaigns', [
            'name' => 'Test Campaign Tanpa Metrik',
        ]);
        $this->assertDatabaseHas('ad_performances', [
            'actual_spend' => 0,
            'revenue' => 0,
            'clicks' => 0,
        ]);
    }

    public function test_user_can_edit_campaign_and_performance_metrics()
    {
        $platform = Platform::first();
        $campaign = Campaign::create([
            'platform_id' => $platform->id,
            'name' => 'Campaign Edit Test',
            'campaign_code' => 'AAD-TST-001',
            'product_menu' => 'Mac & Cheese',
            'objective' => 'Trial',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'budget' => 1000000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->put("/ad-data/{$campaign->id}", [
            'platform_id' => $platform->id,
            'name' => 'Campaign Edit Test (Updated)',
            'product_menu' => 'Mac & Cheese Supreme',
            'objective' => 'Sales',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-t'),
            'budget' => 1500000,
            'status' => 'active',
            'actual_spend' => 500000,
            'revenue' => 2000000,
            'impressions' => 10000,
            'clicks' => 800,
            'orders' => 40,
        ]);

        $response->assertRedirect('/ad-data');
        $this->assertDatabaseHas('campaigns', [
            'name' => 'Campaign Edit Test (Updated)',
            'product_menu' => 'Mac & Cheese Supreme',
        ]);
        $this->assertDatabaseHas('ad_performances', [
            'campaign_id' => $campaign->id,
            'actual_spend' => 500000,
            'revenue' => 2000000,
            'clicks' => 800,
        ]);
    }

    public function test_clustering_page_loads_with_empty_data()
    {
        // With no campaign data, clustering page should load gracefully
        $response = $this->actingAs($this->user)->get('/clustering');
        $response->assertStatus(200);
        $response->assertSee('Klasterisasi Kampanye Iklan K-Means');
        // Should show empty state message
        $response->assertSee('Belum ada hasil klasterisasi');
    }

    public function test_clustering_page_loads_after_campaigns_created()
    {
        // Create enough campaigns for clustering
        $platform = Platform::first();
        foreach (range(1, 5) as $i) {
            $campaign = Campaign::create([
                'platform_id' => $platform->id,
                'name' => "Test Campaign {$i}",
                'campaign_code' => "TC-00{$i}",
                'product_menu' => 'Pasta Carbonara',
                'objective' => 'Sales',
                'target_audience' => 'All',
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => now()->endOfMonth()->toDateString(),
                'budget' => 1000000 * $i,
                'status' => 'active',
            ]);

            AdPerformance::create([
                'campaign_id' => $campaign->id,
                'platform_id' => $platform->id,
                'report_date' => now()->toDateString(),
                'actual_spend' => 500000 * $i,
                'impressions' => 10000 * $i,
                'clicks' => 500 * $i,
                'orders' => 25 * $i,
                'revenue' => 2000000 * $i,
            ]);
        }

        $response = $this->actingAs($this->user)->get('/clustering');
        $response->assertStatus(200);
        $response->assertSee('Klasterisasi Kampanye Iklan K-Means');
    }

    public function test_reports_page_and_printable_view_work()
    {
        $response = $this->actingAs($this->user)->get('/reports');
        $response->assertStatus(200);
        $response->assertSee('Pusat Laporan &amp; Rekapitulasi Multi-Kanal', false);

        $printResponse = $this->actingAs($this->user)->get('/reports/generate?type=executive&format=view');
        $printResponse->assertStatus(200);
        $printResponse->assertSee('PASTA NAFISA');
    }

    public function test_kpi_service_zero_division_safety()
    {
        $service = new KpiService();
        $metrics = $service->calculateMetrics(0, 0, 0, 0, 0);

        $this->assertEquals(0.0, $metrics['ctr']);
        $this->assertEquals(0.0, $metrics['cpc']);
        $this->assertEquals(0.0, $metrics['roas']);
        $this->assertEquals(0.0, $metrics['cpr']);
        $this->assertEquals(0.0, $metrics['conversion_rate']);
    }

    public function test_user_can_filter_ad_data_by_period_and_search_query()
    {
        $platform = Platform::first();
        $c = Campaign::create([
            'platform_id' => $platform->id,
            'name' => 'Spaghetti Bolognese Hemat',
            'campaign_code' => 'AAD-QRY-999',
            'product_menu' => 'Spaghetti Bolognese',
            'search_query' => 'pasta murah terlaris',
            'objective' => 'Sales',
            'target_audience' => 'All',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'budget' => 500000,
            'status' => 'active',
        ]);

        $responseToday = $this->actingAs($this->user)->get('/ad-data?period=today');
        $responseToday->assertStatus(200);

        $responseSearch = $this->actingAs($this->user)->get('/ad-data?search=pasta+murah');
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee('Spaghetti Bolognese Hemat');
        $responseSearch->assertSee('pasta murah terlaris');
    }

    public function test_dashboard_loads_cleanly_with_all_time_lifetime_overview()
    {
        $platform = Platform::first();
        $campaign = Campaign::create([
            'platform_id' => $platform->id,
            'name' => 'Promo Pasta Nafisa Fresh',
            'campaign_code' => 'FRESH-2026',
            'product_menu' => 'Fusilli Carbonara',
            'objective' => 'Sales',
            'target_audience' => 'All',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
            'budget' => 1000000,
            'status' => 'active',
        ]);

        AdPerformance::create([
            'campaign_id' => $campaign->id,
            'platform_id' => $platform->id,
            'report_date' => now()->startOfMonth()->toDateString(),
            'actual_spend' => 250000,
            'impressions' => 5000,
            'clicks' => 500,
            'orders' => 40,
            'revenue' => 1200000,
        ]);

        // Dashboard automatically loads all-time overview without filter bars
        $res = $this->actingAs($this->user)->get('/');
        $res->assertStatus(200);
        $res->assertSee('Ringkasan Performa Iklan Pasta Nafisa');
        $res->assertSee('Total Akumulasi Keseluruhan (All-Time)');
        $res->assertSee('Buka Analisis Iklan');
    }
}
