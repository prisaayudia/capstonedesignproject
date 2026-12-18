<?php

namespace Tests\Feature;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\Platform;
use App\Models\User;
use App\Services\KpiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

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
        $response->assertSee('Kinerja Kampanye Iklan Multi-Platform');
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
        $res->assertSee('Performa Platform Iklan');
        $res->assertSee('Buka Analisis Iklan');
    }

    public function test_role_based_access_control_for_admin_and_owner()
    {
        $owner = User::factory()->create([
            'role' => 'Owner',
        ]);

        // Owner can view Dashboard, Analytics, Platform Comparison, Clustering, Reports, Profile, and Data Iklan (read-only)
        $this->actingAs($owner)->get('/')->assertStatus(200);
        $this->actingAs($owner)->get('/analytics')->assertStatus(200);
        $this->actingAs($owner)->get('/platform-comparison')->assertStatus(200);
        $this->actingAs($owner)->get('/clustering')->assertStatus(200);
        $this->actingAs($owner)->get('/reports')->assertStatus(200);
        $this->actingAs($owner)->get('/settings')->assertStatus(200);
        $this->actingAs($owner)->get('/ad-data')->assertStatus(200)->assertSee('Mode Lihat (Owner)');

        // Owner CANNOT create/edit/delete Data Iklan or manage user accounts
        $this->actingAs($owner)->get('/ad-data/create')->assertStatus(403);
        $this->actingAs($owner)->post('/ad-data', [])->assertStatus(403);
        $this->actingAs($owner)->get('/users')->assertStatus(403);

        // Admin CAN access Kelola Pengguna and Tambah Data Iklan
        $this->actingAs($this->user)->get('/users')->assertStatus(200)->assertSee('Kelola Akun Pengguna');
        $this->actingAs($this->user)->get('/ad-data/create')->assertStatus(200);

        // Both Admin and Owner can access Panduan & Edukasi (/guide)
        $this->actingAs($this->user)->get('/guide')->assertStatus(200)->assertSee('Materi Panduan Penggunaan');
        $this->actingAs($owner)->get('/guide')->assertStatus(200)->assertSee('Materi Panduan Penggunaan');

        // Both Admin and Owner can access Forecasting (/forecasting)
        $this->actingAs($this->user)->get('/forecasting')->assertStatus(200)->assertSee('Forecasting Keluaran Biaya Iklan');
        $this->actingAs($owner)->get('/forecasting')->assertStatus(200)->assertSee('Forecasting Keluaran Biaya Iklan');
    }

    public function test_forecasting_validates_inputs_and_handles_empty_historical_data()
    {
        $resEmpty = $this->actingAs($this->user)->get('/forecasting');
        $resEmpty->assertStatus(200);
        $resEmpty->assertSee('Belum ada data historis iklan untuk Forecasting');

        // Invalid planned_spend <= 0 rejected
        $badSpend = $this->actingAs($this->user)->post('/forecasting/predict', [
            'planned_spend' => 0,
            'platform' => 'all',
            'horizon_days' => 30,
        ]);
        $badSpend->assertSessionHasErrors('planned_spend');

        // Negative planned_spend rejected
        $negSpend = $this->actingAs($this->user)->post('/forecasting/predict', [
            'planned_spend' => -50000,
            'platform' => 'all',
            'horizon_days' => 30,
        ]);
        $negSpend->assertSessionHasErrors('planned_spend');

        // Invalid platform rejected
        $badPlat = $this->actingAs($this->user)->post('/forecasting/predict', [
            'planned_spend' => 1000000,
            'platform' => 'invalid_channel',
            'horizon_days' => 30,
        ]);
        $badPlat->assertSessionHasErrors('platform');
    }

    public function test_forecasting_prediction_returns_consistent_metrics_and_supports_cli_fallback()
    {
        $platforms = Platform::all();
        foreach ($platforms as $idx => $platform) {
            foreach (range(1, 6) as $day) {
                $campaign = Campaign::create([
                    'platform_id' => $platform->id,
                    'name' => "Forecast Camp {$platform->code} {$day}",
                    'campaign_code' => "FC-{$idx}-{$day}",
                    'product_menu' => 'Pasta Carbonara',
                    'objective' => 'Sales',
                    'target_audience' => 'All',
                    'start_date' => now()->subDays(20)->toDateString(),
                    'end_date' => now()->subDays(19)->toDateString(),
                    'budget' => 200000 * $day,
                    'status' => 'active',
                ]);

                $spend = 100000 * $day;
                $mult = match (strtolower($platform->code)) {
                    'shopeefood' => 4.2,
                    'gofood' => 3.5,
                    default => 2.6,
                };
                $revenue = round($spend * $mult * pow($day, -0.08), 2);

                AdPerformance::create([
                    'campaign_id' => $campaign->id,
                    'platform_id' => $platform->id,
                    'report_date' => now()->subDays($day)->toDateString(),
                    'actual_spend' => $spend,
                    'impressions' => 4000 * $day,
                    'clicks' => 200 * $day,
                    'orders' => (int) round($revenue / 45000),
                    'revenue' => $revenue,
                ]);
            }
        }

        // Page renders full forecast report, curve chart, and cross-platform table
        $page = $this->actingAs($this->user)->get('/forecasting?planned_spend=3000000&platform=all&horizon_days=30');
        $page->assertStatus(200);
        $page->assertSee('Kurva Respons Biaya Iklan vs Estimasi Omzet');
        $page->assertSee('Alokasi Optimal Multi-Platform');

        // JSON predict verifies exact mathematical formulas and CLI fallback
        $plannedSpend = 3000000.0;
        $jsonRes = $this->actingAs($this->user)->postJson('/forecasting/predict', [
            'planned_spend' => $plannedSpend,
            'platform' => 'all',
            'horizon_days' => 30,
            'history_window' => 'all',
        ]);

        $jsonRes->assertStatus(200);
        $data = $jsonRes->json();

        $this->assertTrue($data['has_historical_data']);
        $this->assertContains($data['execution_source'], ['python_cli', 'fastapi']);

        $pf = $data['primary_forecast'];
        $bp = $data['business_param'];

        $expectedRoas = round($pf['predicted_revenue'] / $plannedSpend, 2);
        $expectedProfit = round(($pf['predicted_revenue'] * $bp['net_margin']) - $plannedSpend, 2);

        $this->assertEquals($expectedRoas, $pf['predicted_roas']);
        $this->assertEquals($expectedProfit, $pf['predicted_net_profit']);
        $this->assertGreaterThan(0, $pf['predicted_orders']);
        $this->assertGreaterThan(0, $pf['predicted_impressions']);
        $this->assertGreaterThan(0, $pf['predicted_clicks']);
        $this->assertCount(9, $data['curve']);
        $this->assertCount(3, $data['platform_comparisons']);

        // Form submit redirects cleanly with query parameters preserved
        $postRedirect = $this->actingAs($this->user)->post('/forecasting/predict', [
            'planned_spend' => 1500000,
            'platform' => 'shopeefood',
            'horizon_days' => 14,
            'history_window' => 'all',
        ]);
        $postRedirect->assertRedirect('/forecasting?planned_spend=1500000&platform=shopeefood&horizon_days=14&history_window=all');
    }

    public function test_admin_can_parse_csv_and_xlsx_files_on_ad_data_create()
    {
        // 1. Sample CSV template download works for Admin & blocks Owner
        $owner = User::factory()->create(['role' => 'Owner']);
        $this->actingAs($owner)->get('/ad-data/sample-template')->assertStatus(403);
        $this->actingAs($owner)->postJson('/ad-data/parse-file', [])->assertStatus(403);

        $tpl = $this->actingAs($this->user)->get('/ad-data/sample-template');
        $tpl->assertStatus(200);

        // 2. Create page shows CSV/Excel upload panel
        $this->actingAs($this->user)->get('/ad-data/create')
            ->assertStatus(200)
            ->assertSee('Impor File CSV / Excel')
            ->assertSee('Local Ad Spend')
            ->assertSee('Ad Generated Sales')
            ->assertSee('Ad Generated Orders');

        // 3. Semicolon-delimited CSV with duplicate Daily/Monthly/Yearly columns, Rupiah format, & Total footer row
        $csvContent = implode("\n", [
            'Daily/Monthly/Yearly;Daily/Monthly/Yearly;Local Ad Spend;Ad Generated Sales;Impressions;Clicks;Ad Generated Orders',
            'Daily;2026-12-01;Rp 150.000;Rp 620.000;4200;210;14',
            'Daily;2026-12-02;Rp 175.000;Rp 740.000;4800;245;17',
            'Daily;2026-12-03;Rp 160.000;Rp 690.000;4500;230;15',
            'Total;;Rp 485.000;Rp 2.050.000;13500;685;46',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('shopee_ads_export.csv', $csvContent);
        $csvRes = $this->actingAs($this->user)->postJson('/ad-data/parse-file', [
            'import_file' => $csvFile,
        ]);

        $csvRes->assertStatus(200);
        $csvData = $csvRes->json();
        $this->assertEquals(3, $csvData['row_count']); // Total row must NOT be double counted
        $this->assertEquals('Daily', $csvData['period_granularity']);
        $this->assertEquals('2026-12-01', $csvData['start_date']);
        $this->assertEquals('2026-12-03', $csvData['end_date']);
        $this->assertEquals(485000.0, $csvData['totals']['actual_spend']);
        $this->assertEquals(2050000.0, $csvData['totals']['revenue']);
        $this->assertEquals(13500, $csvData['totals']['impressions']);
        $this->assertEquals(685, $csvData['totals']['clicks']);
        $this->assertEquals(46, $csvData['totals']['orders']);
        $this->assertEquals(round((2050000 / 485000), 2), $csvData['kpis']['roas']);

        // 4. Real OOXML (.xlsx) archive upload parses cleanly
        $xlsxPath = tempnam(sys_get_temp_dir(), 'test_ads_') . '.xlsx';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        $strings = [
            'Daily/Monthly/Yearly',
            'Local Ad Spend',
            'Ad Generated Sales',
            'Impressions',
            'Clicks',
            'Ad Generated Orders',
            'Monthly',
            '2026-11',
            '2026-12',
        ];
        $ssXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($strings) . '" uniqueCount="' . count($strings) . '">'
            . implode('', array_map(fn($s) => '<si><t>' . htmlspecialchars($s, ENT_XML1) . '</t></si>', $strings))
            . '</sst>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . '<row r="1">'
            . '<c r="A1" t="s"><v>0</v></c>'
            . '<c r="B1" t="s"><v>0</v></c>'
            . '<c r="C1" t="s"><v>1</v></c>'
            . '<c r="D1" t="s"><v>2</v></c>'
            . '<c r="E1" t="s"><v>3</v></c>'
            . '<c r="F1" t="s"><v>4</v></c>'
            . '<c r="G1" t="s"><v>5</v></c>'
            . '</row>'
            . '<row r="2">'
            . '<c r="A2" t="s"><v>6</v></c>'
            . '<c r="B2" t="s"><v>7</v></c>'
            . '<c r="C2"><v>250000</v></c>'
            . '<c r="D2"><v>1000000</v></c>'
            . '<c r="E2"><v>5000</v></c>'
            . '<c r="F2"><v>300</v></c>'
            . '<c r="G2"><v>25</v></c>'
            . '</row>'
            . '<row r="3">'
            . '<c r="A3" t="s"><v>6</v></c>'
            . '<c r="B3" t="s"><v>8</v></c>'
            . '<c r="C3"><v>350000</v></c>'
            . '<c r="D3"><v>1400000</v></c>'
            . '<c r="E3"><v>7000</v></c>'
            . '<c r="F3"><v>400</v></c>'
            . '<c r="G3"><v>35</v></c>'
            . '</row>'
            . '</sheetData></worksheet>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', $ssXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $xlsxUpload = new UploadedFile(
            $xlsxPath,
            'monthly_report.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $xlsxRes = $this->actingAs($this->user)->postJson('/ad-data/parse-file', [
            'import_file' => $xlsxUpload,
        ]);
        @unlink($xlsxPath);

        $xlsxRes->assertStatus(200);
        $xlsxData = $xlsxRes->json();
        $this->assertEquals(2, $xlsxData['row_count']);
        $this->assertEquals('Monthly', $xlsxData['period_granularity']);
        $this->assertEquals('2026-11-01', $xlsxData['start_date']);
        $this->assertEquals('2026-12-31', $xlsxData['end_date']);
        $this->assertEquals(600000.0, $xlsxData['totals']['actual_spend']);
        $this->assertEquals(2400000.0, $xlsxData['totals']['revenue']);
        $this->assertEquals(12000, $xlsxData['totals']['impressions']);
        $this->assertEquals(700, $xlsxData['totals']['clicks']);
        $this->assertEquals(60, $xlsxData['totals']['orders']);

        // 5. Direct form store with CSV file fallback populates metrics automatically
        $platform = Platform::first();
        $directCsv = UploadedFile::fake()->createWithContent('direct_submit.csv', $csvContent);
        $storeRes = $this->actingAs($this->user)->post('/ad-data', [
            'platform_id' => $platform->id,
            'name' => 'Promo Import CSV Otomatis',
            'product_menu' => 'Lasagna Spesial',
            'objective' => 'Sales',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'budget' => 1000000,
            'import_file' => $directCsv,
        ]);

        $storeRes->assertRedirect('/ad-data');
        $importedCampaign = Campaign::where('name', 'Promo Import CSV Otomatis')->firstOrFail();
        $this->assertEquals('2026-12-01', $importedCampaign->start_date->toDateString());
        $this->assertEquals('2026-12-03', $importedCampaign->end_date->toDateString());
        $this->assertDatabaseHas('ad_performances', [
            'actual_spend' => 485000,
            'revenue' => 2050000,
            'impressions' => 13500,
            'clicks' => 685,
            'orders' => 46,
        ]);

        // 6. Upload CSV-only WITHOUT filling any other fields succeeds cleanly
        $onlyCsv = UploadedFile::fake()->createWithContent('laporan_gofood_desember.csv', $csvContent);
        $csvOnlyRes = $this->actingAs($this->user)->post('/ad-data', [
            'import_file' => $onlyCsv,
        ]);

        $csvOnlyRes->assertRedirect('/ad-data');
        $autoCampaign = Campaign::where('name', 'like', '%Laporan Gofood Desember%')->firstOrFail();
        $this->assertEquals('2026-12-01', $autoCampaign->start_date->toDateString());
        $this->assertEquals('2026-12-03', $autoCampaign->end_date->toDateString());
        $this->assertEquals(485000.0, (float) $autoCampaign->budget);
        $this->assertDatabaseHas('ad_performances', [
            'campaign_id' => $autoCampaign->id,
            'actual_spend' => 485000,
            'revenue' => 2050000,
            'impressions' => 13500,
            'clicks' => 685,
            'orders' => 46,
        ]);

        // 7. CSV containing Advertiser Budget column takes campaign start-to-end budget (NOT summed across rows) & shows in /ad-data
        $csvWithBudget = implode("\n", [
            'Daily/Monthly/Yearly,Daily/Monthly/Yearly,Advertiser Budget,Local Ad Spend,Ad Generated Sales,Impressions,Clicks,Ad Generated Orders',
            'Daily,2026-12-01,1000000,150000,620000,4200,210,14',
            'Daily,2026-12-02,1000000,175000,740000,4800,245,17',
            'Daily,2026-12-03,1250000,160000,690000,4500,230,15',
        ]);
        $parseBudgetRes = $this->actingAs($this->user)->postJson('/ad-data/parse-file', [
            'import_file' => UploadedFile::fake()->createWithContent('budget_export.csv', $csvWithBudget),
        ]);
        $parseBudgetRes->assertStatus(200);
        $this->assertTrue($parseBudgetRes->json('has_budget_column'));
        $this->assertEquals(1250000.0, $parseBudgetRes->json('totals.budget'));

        $storeBudgetRes = $this->actingAs($this->user)->post('/ad-data', [
            'import_file' => UploadedFile::fake()->createWithContent('kampanye_dengan_budget.csv', $csvWithBudget),
        ]);
        $storeBudgetRes->assertRedirect('/ad-data');
        $budgetCampaign = Campaign::where('name', 'like', '%Kampanye Dengan Budget%')->firstOrFail();
        $this->assertEquals(1250000.0, (float) $budgetCampaign->budget);

        $indexRes = $this->actingAs($this->user)->get('/ad-data');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Anggaran Iklan');
        $indexRes->assertSee('(advertiser budget)');
        $indexRes->assertSee('Rp 1.250.000');

        // 8. Export containing both USD & IDR (Ad Spend USD vs Local Ad Spend IDR) prioritizes IDR & ignores USD
        $csvMultiCurrency = implode("\n", [
            'Daily/Monthly/Yearly,Daily/Monthly/Yearly,Ad Spend (USD),Local Ad Spend,Ad Generated Sales (USD),Ad Generated Sales,Impressions,Clicks,Ad Generated Orders,Advertiser Budget (USD),Advertiser Budget (IDR)',
            'Daily,2026-12-01,$10.00,160000,$40.00,640000,3000,150,12,$62.50,1000000',
            'Daily,2026-12-02,$12.50,200000,$50.00,800000,3500,175,15,$62.50,1000000',
        ]);
        $mcRes = $this->actingAs($this->user)->postJson('/ad-data/parse-file', [
            'import_file' => UploadedFile::fake()->createWithContent('grabfood_multi_currency.csv', $csvMultiCurrency),
        ]);
        $mcRes->assertStatus(200);
        $this->assertEquals(2, $mcRes->json('row_count'));
        $this->assertEquals(360000.0, $mcRes->json('totals.actual_spend'));
        $this->assertEquals(1440000.0, $mcRes->json('totals.revenue'));
        $this->assertEquals(1000000.0, $mcRes->json('totals.budget'));

        // 9. Duplicate Local Ad Spend columns with USD vs IDR sub-header row picks IDR column cleanly
        $csvSubHeader = implode("\n", [
            'Daily/Monthly/Yearly,Daily/Monthly/Yearly,Local Ad Spend,Local Ad Spend,Ad Generated Sales,Impressions,Clicks,Ad Generated Orders',
            'Period,Date,USD,IDR,IDR,Count,Count,Count',
            'Daily,2026-12-05,9.50,152000,608000,2800,140,11',
            'Daily,2026-12-06,10.00,160000,640000,3200,160,12',
        ]);
        $subRes = $this->actingAs($this->user)->postJson('/ad-data/parse-file', [
            'import_file' => UploadedFile::fake()->createWithContent('sub_header_currency.csv', $csvSubHeader),
        ]);
        $subRes->assertStatus(200);
        $this->assertEquals(2, $subRes->json('row_count'));
        $this->assertEquals(312000.0, $subRes->json('totals.actual_spend'));
        $this->assertEquals(1248000.0, $subRes->json('totals.revenue'));
    }

    public function test_manual_numeric_inputs_support_free_comma_decimals_and_no_number_spinners()
    {
        $platform = Platform::first();

        // Create view and Forecasting view render without native <input type="number"> spinner inputs
        $this->actingAs($this->user)->get('/ad-data/create')
            ->assertStatus(200)
            ->assertDontSee('<input type="number"', false);
        $this->actingAs($this->user)->get('/forecasting')
            ->assertStatus(200)
            ->assertDontSee('<input type="number"', false);

        // Comma decimals & dot thousand separators accepted cleanly when saving campaign
        $storeRes = $this->actingAs($this->user)->post('/ad-data', [
            'platform_id' => $platform->id,
            'name' => 'Manual Input Koma Test',
            'product_menu' => 'Spaghetti Carbonara',
            'objective' => 'Sales',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'budget' => '1.500.000,50',
            'actual_spend' => '150000,75',
            'revenue' => '625.000,25',
            'impressions' => '4.500',
            'clicks' => '225',
            'orders' => '15',
        ]);

        $storeRes->assertRedirect('/ad-data');
        $camp = Campaign::where('name', 'Manual Input Koma Test')->firstOrFail();
        $this->assertEquals(1500000.50, (float) $camp->budget);
        $this->assertDatabaseHas('ad_performances', [
            'campaign_id' => $camp->id,
            'actual_spend' => 150000.75,
            'revenue' => 625000.25,
            'impressions' => 4500,
            'clicks' => 225,
            'orders' => 15,
        ]);

        // Forecasting also supports comma decimals & still rejects non-numeric text
        $badForecast = $this->actingAs($this->user)->post('/forecasting/predict', [
            'planned_spend' => 'abc',
            'platform' => 'all',
            'horizon_days' => 30,
        ]);
        $badForecast->assertSessionHasErrors('planned_spend');

        $okForecast = $this->actingAs($this->user)->postJson('/forecasting/predict', [
            'planned_spend' => '2.500.000,50',
            'platform' => 'all',
            'horizon_days' => 30,
        ]);
        $okForecast->assertStatus(200);
        $this->assertEquals(2500000.50, $okForecast->json('inputs.planned_spend'));
    }
}
