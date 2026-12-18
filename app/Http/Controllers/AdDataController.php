<?php

namespace App\Http\Controllers;

use App\Models\AdPerformance;
use App\Models\Campaign;
use App\Models\Platform;
use App\Services\AdImportParserService;
use App\Services\KpiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdDataController extends Controller
{
    protected KpiService $kpiService;
    protected AdImportParserService $importParser;

    public function __construct(KpiService $kpiService, AdImportParserService $importParser)
    {
        $this->kpiService = $kpiService;
        $this->importParser = $importParser;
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

    /**
     * Parse uploaded CSV or Excel file and return auto-calculated metrics & dates via JSON.
     */
    public function parseFile(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|max:10240',
        ], [
            'import_file.required' => 'Pilih file CSV atau Excel terlebih dahulu.',
            'import_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('import_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return response()->json([
                'message' => 'Format file harus berupa CSV (.csv) atau Excel (.xlsx / .xls).',
            ], 422);
        }

        try {
            $parsed = $this->importParser->parseUploadedFile($file);
            return response()->json($parsed);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Download sample CSV template matching ad platform export columns.
     */
    public function downloadSampleCsv()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_iklan_pasta_nafisa.csv"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Daily/Monthly/Yearly',
                'Daily/Monthly/Yearly',
                'Advertiser Budget',
                'Local Ad Spend',
                'Ad Generated Sales',
                'Impressions',
                'Clicks',
                'Ad Generated Orders',
            ]);
            fputcsv($handle, ['Daily', '2026-12-01', 1000000, 150000, 620000, 4200, 210, 14]);
            fputcsv($handle, ['Daily', '2026-12-02', 1000000, 175000, 740000, 4800, 245, 17]);
            fputcsv($handle, ['Daily', '2026-12-03', 1000000, 160000, 690000, 4500, 230, 15]);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $numericFields = ['budget', 'actual_spend', 'revenue', 'impressions', 'clicks', 'orders'];
        $merged = [];
        foreach ($numericFields as $field) {
            if ($request->has($field) && $request->input($field) !== null && $request->input($field) !== '') {
                $norm = KpiService::parseFormattedNumber($request->input($field));
                if (in_array($field, ['impressions', 'clicks', 'orders'], true) && is_numeric($norm)) {
                    $norm = (string) (int) round((float) $norm);
                }
                $merged[$field] = $norm;
            }
        }
        if (!empty($merged)) {
            $request->merge($merged);
        }

        $hasImport = $request->hasFile('import_file') || $request->boolean('use_imported_file');

        $parsed = null;
        if ($request->hasFile('import_file')) {
            $ext = strtolower($request->file('import_file')->getClientOriginalExtension());
            if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
                return back()->withInput()->withErrors(['import_file' => 'Format file harus berupa CSV (.csv) atau Excel (.xlsx / .xls).']);
            }
            try {
                $parsed = $this->importParser->parseUploadedFile($request->file('import_file'));
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['import_file' => 'Gagal membaca file impor: ' . $e->getMessage()]);
            }
        }

        $reqRule = $hasImport ? 'nullable' : 'required';

        $validated = $request->validate([
            'platform_id' => $hasImport ? 'nullable|exists:platforms,id' : 'required|exists:platforms,id',
            'name' => "{$reqRule}|string|max:255",
            'product_menu' => "{$reqRule}|string|max:255",
            'objective' => "{$reqRule}|string|max:255",
            'target_audience' => 'nullable|string|max:255',
            'search_query' => 'nullable|string|max:255',
            'start_date' => "{$reqRule}|date",
            'end_date' => 'nullable|date' . (!$hasImport ? '|required|after_or_equal:start_date' : ''),
            'budget' => "{$reqRule}|numeric|min:0",
            'report_date' => 'nullable|date',
            'actual_spend' => 'nullable|numeric|min:0',
            'impressions' => 'nullable|integer|min:0',
            'clicks' => 'nullable|integer|min:0',
            'orders' => 'nullable|integer|min:0',
            'revenue' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'import_file' => 'nullable|file|max:10240',
        ], [
            'platform_id.required' => 'Pilih platform iklan.',
            'name.required' => 'Nama kampanye wajib diisi.',
            'product_menu.required' => 'Nama produk/menu yang diiklankan wajib diisi.',
            'start_date.required' => 'Tanggal mulai kampanye wajib diisi.',
            'end_date.required' => 'Tanggal berakhir kampanye wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
            'budget.required' => 'Anggaran kampanye wajib diisi.',
        ]);

        // Auto-populate metrics, dates, and campaign metadata when imported from CSV/Excel
        if ($parsed !== null) {
            $allEmptyOrZero = empty($validated['actual_spend'])
                && empty($validated['revenue'])
                && empty($validated['impressions'])
                && empty($validated['clicks'])
                && empty($validated['orders']);

            if ($allEmptyOrZero) {
                $validated['actual_spend'] = $parsed['totals']['actual_spend'] ?? 0;
                $validated['revenue'] = $parsed['totals']['revenue'] ?? 0;
                $validated['impressions'] = $parsed['totals']['impressions'] ?? 0;
                $validated['clicks'] = $parsed['totals']['clicks'] ?? 0;
                $validated['orders'] = $parsed['totals']['orders'] ?? 0;
            }
            if (
                (!isset($validated['budget']) || $validated['budget'] === '' || $validated['budget'] === null)
                && !empty($parsed['totals']['budget'])
            ) {
                $validated['budget'] = $parsed['totals']['budget'];
            }
            if (!empty($parsed['start_date']) && (empty($validated['start_date']) || $allEmptyOrZero)) {
                $validated['start_date'] = $parsed['start_date'];
            }
            if (!empty($parsed['end_date']) && (empty($validated['end_date']) || $allEmptyOrZero)) {
                $validated['end_date'] = $parsed['end_date'];
            }
            if (!empty($parsed['report_date']) && (empty($validated['report_date']) || $allEmptyOrZero)) {
                $validated['report_date'] = $parsed['report_date'];
            }
        }

        if ($hasImport) {
            $validated['platform_id'] = $validated['platform_id']
                ?? Platform::where('status', 'active')->value('id')
                ?? Platform::value('id');
            $platformTmp = Platform::find($validated['platform_id']);
            $platformLabel = $platformTmp?->name ?? 'Multi-Platform';

            $validated['start_date'] = !empty($validated['start_date'])
                ? Carbon::parse($validated['start_date'])->toDateString()
                : Carbon::today()->toDateString();
            $validated['end_date'] = !empty($validated['end_date'])
                ? Carbon::parse($validated['end_date'])->toDateString()
                : $validated['start_date'];

            if ($validated['end_date'] < $validated['start_date']) {
                $validated['end_date'] = $validated['start_date'];
            }

            if (empty($validated['name'])) {
                $rawFileName = $parsed['file_name'] ?? ($request->file('import_file')?->getClientOriginalName() ?? '');
                $cleanTitle = trim(ucwords(str_replace(['_', '-'], ' ', pathinfo($rawFileName, PATHINFO_FILENAME))));
                $dateSpan = Carbon::parse($validated['start_date'])->format('d M Y') . ' - ' . Carbon::parse($validated['end_date'])->format('d M Y');
                $validated['name'] = $cleanTitle !== ''
                    ? "Impor {$platformLabel} - {$cleanTitle}"
                    : "Impor Iklan {$platformLabel} ({$dateSpan})";
            }

            if (empty($validated['product_menu'])) {
                $validated['product_menu'] = "Seluruh Menu ({$platformLabel})";
            }
            if (empty($validated['objective'])) {
                $validated['objective'] = 'Impor Laporan Performa Iklan';
            }
            if (!isset($validated['budget']) || $validated['budget'] === '' || $validated['budget'] === null) {
                $validated['budget'] = (float) (!empty($parsed['totals']['budget']) ? $parsed['totals']['budget'] : ($validated['actual_spend'] ?? 0));
            }
        }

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
        $numericFields = ['budget', 'actual_spend', 'revenue', 'impressions', 'clicks', 'orders'];
        $merged = [];
        foreach ($numericFields as $field) {
            if ($request->has($field) && $request->input($field) !== null && $request->input($field) !== '') {
                $norm = KpiService::parseFormattedNumber($request->input($field));
                if (in_array($field, ['impressions', 'clicks', 'orders'], true) && is_numeric($norm)) {
                    $norm = (string) (int) round((float) $norm);
                }
                $merged[$field] = $norm;
            }
        }
        if (!empty($merged)) {
            $request->merge($merged);
        }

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

        // Server-side fallback: if user submitted with an import file and metrics were empty/0, parse directly
        if ($request->hasFile('import_file')) {
            $ext = strtolower($request->file('import_file')->getClientOriginalExtension());
            if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
                return back()->withInput()->withErrors(['import_file' => 'Format file harus berupa CSV (.csv) atau Excel (.xlsx / .xls).']);
            }
            $allEmptyOrZero = empty($validated['actual_spend'])
                && empty($validated['revenue'])
                && empty($validated['impressions'])
                && empty($validated['clicks'])
                && empty($validated['orders']);

            if ($allEmptyOrZero) {
                try {
                    $parsed = $this->importParser->parseUploadedFile($request->file('import_file'));
                    $validated['actual_spend'] = $parsed['totals']['actual_spend'] ?? 0;
                    $validated['revenue'] = $parsed['totals']['revenue'] ?? 0;
                    $validated['impressions'] = $parsed['totals']['impressions'] ?? 0;
                    $validated['clicks'] = $parsed['totals']['clicks'] ?? 0;
                    $validated['orders'] = $parsed['totals']['orders'] ?? 0;
                    if (!empty($parsed['start_date'])) {
                        $validated['start_date'] = $parsed['start_date'];
                    }
                    if (!empty($parsed['end_date'])) {
                        $validated['end_date'] = $parsed['end_date'];
                    }
                    if (!empty($parsed['report_date'])) {
                        $validated['report_date'] = $parsed['report_date'];
                    }
                } catch (\Throwable $e) {
                    return back()->withInput()->withErrors(['import_file' => 'Gagal membaca file impor: ' . $e->getMessage()]);
                }
            }
        }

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
