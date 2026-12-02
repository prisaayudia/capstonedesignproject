<?php

namespace App\Http\Controllers;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\Platform;
use App\Services\KpiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdDataController extends Controller
{
    protected KpiService $kpiService;

    public function __construct(KpiService $kpiService)
    {
        $this->kpiService = $kpiService;
    }

    public function index(Request $request)
    {
        $platformId = $request->query('platform_id');
        $search = $request->query('search');
        $status = $request->query('status');
        $period = $request->query('period', 'all');

        $range = null;
        if ($period !== 'all') {
            $range = $this->kpiService->resolveDateRange($period);
        }

        $query = Campaign::query();

        // Eager load platform and filtered or all ad performances
        $query->with(['platform', 'adPerformances' => function ($q) use ($range) {
            if ($range) {
                $q->whereHas('campaign', function ($cq) use ($range) {
                    $cq->whereDate('start_date', '<=', $range['end_date'])
                       ->whereDate('end_date', '>=', $range['start_date']);
                });
            }
        }]);

        // Filter by platform
        if (!empty($platformId)) {
            $query->where('platform_id', $platformId);
        }

        // Filter by status
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Filter by date period: only show campaigns whose promo period overlaps the selected range
        if ($range) {
            $query->where(function ($q) use ($range) {
                $q->whereDate('start_date', '<=', $range['end_date'])
                  ->whereDate('end_date', '>=', $range['start_date']);
            });
        }

        // Filter by keyword / search query
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('campaign_code', 'like', "%{$search}%")
                  ->orWhere('product_menu', 'like', "%{$search}%")
                  ->orWhere('search_query', 'like', "%{$search}%")
                  ->orWhere('objective', 'like', "%{$search}%");
            });
        }

        $campaigns = $query->orderBy('id', 'desc')->paginate(12)->withQueryString();
        $platforms = Platform::all();

        return view('ad_data.index', compact('campaigns', 'platforms', 'platformId', 'search', 'status', 'period', 'range'));
    }

    public function create()
    {
        $platforms = Platform::where('status', 'active')->get();
        return view('ad_data.create', compact('platforms'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'platform_id' => 'required|exists:platforms,id',
            'name' => 'required|string|max:255',
            'product_menu' => 'required|string|max:255',
            'objective' => 'required|string|max:255',
            'target_audience' => 'nullable|string|max:255',
            'search_query' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'budget' => 'required|numeric|min:0',
            'report_date' => 'nullable|date',
            'actual_spend' => 'nullable|numeric|min:0',
            'impressions' => 'nullable|integer|min:0',
            'clicks' => 'nullable|integer|min:0',
            'orders' => 'nullable|integer|min:0',
            'revenue' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ], [
            'platform_id.required' => 'Pilih platform iklan.',
            'name.required' => 'Nama kampanye wajib diisi.',
            'product_menu.required' => 'Nama produk/menu yang diiklankan wajib diisi.',
            'start_date.required' => 'Tanggal mulai kampanye wajib diisi.',
            'end_date.required' => 'Tanggal berakhir kampanye wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
            'budget.required' => 'Anggaran kampanye wajib diisi.',
        ]);

        DB::beginTransaction();
        try {
            // Generate campaign code
            $platform = Platform::findOrFail($validated['platform_id']);
            $prefix = match($platform->code) {
                'shopeefood' => 'SPF',
                'gofood' => 'GFD',
                'grabfood' => 'GRB',
                default => 'AD',
            };
            $code = 'AAD-' . $prefix . '-' . sprintf('%03d', rand(100, 999));

            $campaign = Campaign::create([
                'platform_id' => $validated['platform_id'],
                'campaign_code' => $code,
                'name' => $validated['name'],
                'product_menu' => $validated['product_menu'],
                'objective' => $validated['objective'],
                'target_audience' => $validated['target_audience'] ?? null,
                'search_query' => $validated['search_query'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'budget' => $validated['budget'],
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create initial ad performance record (defaults to 0 if optional metrics are not filled)
            $reportDate = !empty($validated['report_date']) 
                ? Carbon::parse($validated['report_date'])->toDateString() 
                : Carbon::parse($validated['start_date'])->toDateString();

            AdPerformance::create([
                'campaign_id' => $campaign->id,
                'platform_id' => $campaign->platform_id,
                'report_date' => $reportDate,
                'actual_spend' => (float) ($validated['actual_spend'] ?? 0),
                'impressions' => (int) ($validated['impressions'] ?? 0),
                'clicks' => (int) ($validated['clicks'] ?? 0),
                'orders' => (int) ($validated['orders'] ?? 0),
                'revenue' => (float) ($validated['revenue'] ?? 0),
                'notes' => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return redirect()->route('ad-data.index')
                ->with('success', "Kampanye '{$campaign->name}' dan data performa berhasil disimpan ke database!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage());
        }
    }

    public function edit(Campaign $campaign)
    {
        $platforms = Platform::where('status', 'active')->get();
        $latestPerf = $campaign->adPerformances()->latest('report_date')->first();

        return view('ad_data.edit', compact('campaign', 'platforms', 'latestPerf'));
    }

    public function update(Request $request, Campaign $campaign)
    {
        $validated = $request->validate([
            'platform_id' => 'required|exists:platforms,id',
            'name' => 'required|string|max:255',
            'product_menu' => 'required|string|max:255',
            'objective' => 'required|string|max:255',
            'target_audience' => 'nullable|string|max:255',
            'search_query' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'budget' => 'required|numeric|min:0',
            'status' => 'required|in:active,paused,completed',
            'notes' => 'nullable|string',
            'report_date' => 'nullable|date',
            'actual_spend' => 'nullable|numeric|min:0',
            'impressions' => 'nullable|integer|min:0',
            'clicks' => 'nullable|integer|min:0',
            'orders' => 'nullable|integer|min:0',
            'revenue' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $campaign->update([
                'platform_id' => $validated['platform_id'],
                'name' => $validated['name'],
                'product_menu' => $validated['product_menu'],
                'objective' => $validated['objective'],
                'target_audience' => $validated['target_audience'] ?? null,
                'search_query' => $validated['search_query'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'budget' => $validated['budget'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update or create corresponding performance record
            $perf = $campaign->adPerformances()->latest('report_date')->first();
            $reportDate = !empty($validated['report_date']) 
                ? Carbon::parse($validated['report_date'])->toDateString() 
                : ($perf ? $perf->report_date : Carbon::parse($validated['start_date'])->toDateString());

            $perfData = [
                'platform_id' => $campaign->platform_id,
                'report_date' => $reportDate,
                'actual_spend' => (float) ($validated['actual_spend'] ?? ($perf ? $perf->actual_spend : 0)),
                'impressions' => (int) ($validated['impressions'] ?? ($perf ? $perf->impressions : 0)),
                'clicks' => (int) ($validated['clicks'] ?? ($perf ? $perf->clicks : 0)),
                'orders' => (int) ($validated['orders'] ?? ($perf ? $perf->orders : 0)),
                'revenue' => (float) ($validated['revenue'] ?? ($perf ? $perf->revenue : 0)),
                'notes' => $validated['notes'] ?? null,
            ];

            if ($perf) {
                $perf->update($perfData);
            } else {
                $perfData['campaign_id'] = $campaign->id;
                AdPerformance::create($perfData);
            }

            DB::commit();

            return redirect()->route('ad-data.index')
                ->with('success', "Data kampanye '{$campaign->name}' dan metrik performa berhasil diperbarui.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    public function destroy(Campaign $campaign)
    {
        $name = $campaign->name;
        $campaign->delete();

        return redirect()->route('ad-data.index')
            ->with('success', "Kampanye '{$name}' berhasil dihapus.");
    }

    public function exportCsv(Request $request)
    {
        $period = $request->query('period', 'all');
        $range = null;
        if ($period !== 'all') {
            $range = $this->kpiService->resolveDateRange($period);
        }

        $campaigns = Campaign::with(['platform', 'adPerformances' => function ($q) use ($range) {
            if ($range) {
                $q->whereBetween('report_date', [$range['start'], $range['end']]);
            }
        }])->get();

        $filename = "data_iklan_pasta_nafisa_" . date('Ymd_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = ['ID', 'Kode Kampanye', 'Nama Kampanye', 'Platform', 'Menu Produk', 'Kata Kunci (Query)', 'Tujuan', 'Anggaran (IDR)', 'Biaya Iklan (IDR)', 'Tayangan', 'Klik', 'Pesanan', 'Pendapatan (IDR)', 'CTR (%)', 'ROAS', 'Status'];

        $callback = function() use ($campaigns, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($campaigns as $c) {
                $spend = (float) $c->adPerformances->sum('actual_spend');
                $revenue = (float) $c->adPerformances->sum('revenue');
                $impressions = (int) $c->adPerformances->sum('impressions');
                $clicks = (int) $c->adPerformances->sum('clicks');
                $orders = (int) $c->adPerformances->sum('orders');
                $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0;
                $roas = $spend > 0 ? round($revenue / $spend, 2) : 0;

                fputcsv($file, [
                    $c->id,
                    $c->campaign_code,
                    $c->name,
                    $c->platform->name ?? '',
                    $c->product_menu,
                    $c->search_query ?? '-',
                    $c->objective,
                    $c->budget,
                    $spend,
                    $impressions,
                    $clicks,
                    $orders,
                    $revenue,
                    $ctr . '%',
                    $roas,
                    $c->status,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
