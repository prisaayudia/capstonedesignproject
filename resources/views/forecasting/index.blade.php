@extends('layouts.app')

@section('title', 'Forecasting Biaya Iklan')
@section('header-title', 'Forecasting Hasil & Proyeksi Biaya Iklan')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Forecasting</span>
@endsection

@section('header-actions')
    <a href="{{ route('clustering.index') }}"
        class="px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-diagram-project text-[#741C25]"></i>
        <span>Lihat Rekomendasi</span>
    </a>
@endsection

@section('content')
    @php
        $pf = $forecastData['primary_forecast'] ?? [];
        $ms = $forecastData['model_summary'] ?? [];
        $bp = $forecastData['business_param'] ?? [];
        $hasData = (bool) ($forecastData['has_historical_data'] ?? false);
        $roasBreakeven = (float) ($bp['roas_breakeven'] ?? 2.22);
        $netMarginPct = (int) round(($bp['net_margin'] ?? 0.45) * 100);

        $toneBadge = match ($pf['feasibility_tone'] ?? 'gray') {
            'emerald' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'amber' => 'bg-amber-100 text-amber-800 border-amber-200',
            'rose' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };
    @endphp

    <!-- TOP BANNER -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <h2 class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
            Forecasting Keluaran Biaya Iklan Multi-Platform
        </h2>
    </div>

    <!-- PANEL INPUT BIAYA IKLAN -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs" x-data="{
            spend: {{ json_encode(old('planned_spend', $plannedSpend == floor($plannedSpend) ? (int) $plannedSpend : $plannedSpend)) }},
            setPreset(val, formEl) {
                this.spend = val;
                this.$nextTick(() => formEl && formEl.submit());
            }
        }">
        <form method="POST" action="{{ route('forecasting.predict') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                <!-- 1. Biaya Iklan yang Ditentukan (Span 4) -->
                <div class="lg:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-wallet text-[#741C25] mr-1"></i>
                        Biaya Iklan Ditentukan (Rp)
                        <span class="text-[10px] text-gray-700 font-normal italic lowercase">(planned spend)</span>
                    </label>
                    <input type="text" inputmode="decimal" name="planned_spend" x-model="spend" required
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-extrabold text-gray-900 focus:bg-white focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]"
                        placeholder="Masukkan nominal biaya iklan">
                </div>

                <!-- 2. Target Platform (Span 3) -->
                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-store text-[#741C25] mr-1"></i>
                        Platform Target
                        <span class="text-[10px] text-gray-700 font-normal italic lowercase">(channel)</span>
                    </label>
                    <select name="platform"
                        class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:bg-white focus:ring-1 focus:ring-[#741C25]">
                        <option value="all" {{ $platformCode === 'all' ? 'selected' : '' }}>Semua Platform (Alokasi Optimal)</option>
                        @foreach($platforms as $p)
                            <option value="{{ strtolower($p->code) }}" {{ $platformCode === strtolower($p->code) ? 'selected' : '' }}>
                                {{ $p->name }} (Fokus 100%)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 3. Durasi Kampanye (Span 2) -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-regular fa-calendar text-[#741C25] mr-1"></i>
                        Durasi
                        <span class="text-[10px] text-gray-700 font-normal italic lowercase">(horizon)</span>
                    </label>
                    <select name="horizon_days"
                        class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:bg-white focus:ring-1 focus:ring-[#741C25]">
                        @foreach([7 => '7 Hari (1 Minggu)', 14 => '14 Hari (2 Minggu)', 30 => '30 Hari (1 Bulan)', 60 => '60 Hari (2 Bulan)', 90 => '90 Hari (3 Bulan)'] as $days => $label)
                            <option value="{{ $days }}" {{ (int) $horizonDays === $days ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Basis Historis (Span 2) -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-database text-[#741C25] mr-1"></i>
                        Basis Data
                        <span class="text-[10px] text-gray-700 font-normal italic lowercase">(history)</span>
                    </label>
                    <select name="history_window"
                        class="w-full px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:bg-white focus:ring-1 focus:ring-[#741C25]">
                        <option value="all" {{ $historyWindow === 'all' ? 'selected' : '' }}>Semua Data</option>
                        <option value="90d" {{ $historyWindow === '90d' ? 'selected' : '' }}>90 Hari Terakhir</option>
                        <option value="30d" {{ $historyWindow === '30d' ? 'selected' : '' }}>30 Hari Terakhir</option>
                    </select>
                </div>

                <!-- 5. Tombol Hitung (Span 1 or full mobile) -->
                <div class="lg:col-span-1">
                    <button type="submit"
                        class="w-full py-2.5 px-3 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <i class="fa-solid fa-calculator"></i>
                        <span>Prediksi</span>
                    </button>
                </div>
            </div>

            <!-- Preset Nominal Cepat & Info Harian -->
            <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-gray-700 mr-1">Preset Cepat Biaya:</span>
                    @foreach([500000 => 'Rp 500rb', 1000000 => 'Rp 1 Juta', 3000000 => 'Rp 3 Juta', 5000000 => 'Rp 5 Juta', 10000000 => 'Rp 10 Juta'] as $val => $lbl)
                        <button type="button" @click="setPreset({{ $val }}, $el.closest('form'))"
                            :class="window.parseFlexibleNum(spend) === {{ $val }} ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                            class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors cursor-pointer">
                            {{ $lbl }}
                        </button>
                    @endforeach
                </div>
                <div class="text-[11px] text-gray-700">
                    Laju belanja rencana:
                    <strong class="text-gray-800" x-text="'Rp ' + Math.round(window.parseFlexibleNum(spend) / {{ max(1, (int) $horizonDays) }}).toLocaleString('id-ID') + ' / hari'"></strong>
                    ({{ $horizonDays }} hari)
                </div>
            </div>
        </form>
    </div>

    @if(!$hasData)
        <!-- EMPTY HISTORICAL DATA STATE -->
        <div class="bg-white rounded-2xl p-10 border border-[#F2E4E4] text-center shadow-xs">
            <div class="w-16 h-16 bg-red-50 text-[#741C25] rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-chart-area"></i>
            </div>
            <h3 class="text-base font-bold text-gray-900 mb-1">Belum ada data historis iklan untuk Forecasting</h3>
            <p class="text-xs text-gray-700 max-w-lg mx-auto mb-5 leading-relaxed">
                Sistem memprediksi omzet dan pesanan berdasarkan riwayat kampanye pada menu <strong>Data Iklan</strong> yang memiliki biaya iklan aktual (&gt; Rp 0).
                Tambahkan minimal 1 data performa kampanye (disarankan 5+ catatan per platform) agar kurva prediksi bekerja optimal.
            </p>
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('ad-data.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold transition-colors">
                    <i class="fa-solid fa-plus"></i>
                    <span>Input Data Iklan Sekarang</span>
                </a>
            @else
                <a href="{{ route('ad-data.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-xl text-xs font-bold transition-colors">
                    <i class="fa-regular fa-eye"></i>
                    <span>Lihat Data Iklan</span>
                </a>
            @endif
        </div>
    @else
        <!-- 4 KARTU RINGKASAN HASIL PREDIKSI -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Estimasi Pendapatan -->
            <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider">Estimasi Omzet</div>
                    <i class="fa-solid fa-sack-dollar text-emerald-600/60 text-sm"></i>
                </div>
                <div class="text-[10px] text-gray-700 font-normal italic lowercase mb-1">(predicted gross revenue)</div>
                <div class="text-xl font-black text-gray-900 tracking-tight">
                    {{ \App\Services\KpiService::formatRupiah($pf['predicted_revenue'] ?? 0) }}
                </div>
                <div class="mt-2 pt-2 border-t border-gray-100 text-[11px] text-gray-700">
                    Rentang: <strong class="text-gray-700">{{ \App\Services\KpiService::formatRupiah($pf['revenue_conservative'] ?? 0, true) }}</strong>
                    &ndash;
                    <strong class="text-emerald-700">{{ \App\Services\KpiService::formatRupiah($pf['revenue_optimistic'] ?? 0, true) }}</strong>
                </div>
            </div>

            <!-- 2. Estimasi Pesanan, Tayangan & Klik -->
            <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider">Estimasi Pesanan</div>
                    <i class="fa-solid fa-bag-shopping text-purple-600/60 text-sm"></i>
                </div>
                <div class="text-[10px] text-gray-700 font-normal italic lowercase mb-1">(predicted orders &amp; traffic)</div>
                <div class="text-xl font-black text-gray-900 tracking-tight">
                    {{ number_format($pf['predicted_orders'] ?? 0, 0, ',', '.') }}
                    <span class="text-xs font-semibold text-gray-700">porsi</span>
                </div>
                <div class="mt-2 pt-2 border-t border-gray-100 text-[11px] text-gray-700 flex flex-wrap gap-x-2">
                    <span>Tayang: <strong class="text-gray-700">{{ number_format($pf['predicted_impressions'] ?? 0, 0, ',', '.') }}</strong></span>
                    <span>&bull;</span>
                    <span>Klik: <strong class="text-gray-700">{{ number_format($pf['predicted_clicks'] ?? 0, 0, ',', '.') }}</strong></span>
                </div>
            </div>

            <!-- 3. Estimasi Laba Bersih & ROI -->
            <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider">Estimasi Laba Bersih</div>
                    <i class="fa-solid fa-coins text-amber-600/70 text-sm"></i>
                </div>
                <div class="text-[10px] text-gray-700 font-normal italic lowercase mb-1">(predicted net profit &amp; roi)</div>
                <div class="text-xl font-black {{ ($pf['predicted_net_profit'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' }} tracking-tight">
                    {{ ($pf['predicted_net_profit'] ?? 0) >= 0 ? '+' : '' }}{{ \App\Services\KpiService::formatRupiah($pf['predicted_net_profit'] ?? 0) }}
                </div>
                <div class="mt-2 pt-2 border-t border-gray-100 text-[11px] flex items-center justify-between">
                    <span class="text-gray-700">ROI Iklan ({{ $netMarginPct }}% margin):</span>
                    <strong class="{{ ($pf['predicted_roi'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ ($pf['predicted_roi'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($pf['predicted_roi'] ?? 0, 1, ',', '.') }}%
                    </strong>
                </div>
            </div>

            <!-- 4. Prediksi ROAS & Status Kelayakan -->
            <div class="bg-[#FFF1ED] rounded-2xl p-4 border border-red-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <div class="text-[11px] font-bold text-[#741C25] uppercase tracking-wider">Prediksi ROAS</div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $toneBadge }}">
                        {{ $pf['feasibility_status'] ?? '-' }}
                    </span>
                </div>
                <div class="text-[10px] text-gray-700 font-normal italic lowercase mb-1">(predicted roas vs break-even)</div>
                <div class="text-xl font-black text-[#741C25] tracking-tight flex items-baseline gap-2">
                    <span>{{ number_format($pf['predicted_roas'] ?? 0, 2, ',', '.') }}x</span>
                    <span class="text-[11px] font-semibold text-gray-600">
                        (Impas {{ number_format($roasBreakeven, 2, ',', '.') }}x)
                    </span>
                </div>
                <div class="mt-2 pt-2 border-t border-red-200/60 text-[11px] text-gray-700 flex items-center justify-between">
                    <span>CPR: <strong>Rp {{ number_format($pf['predicted_cpr'] ?? 0, 0, ',', '.') }}</strong></span>
                    <span>CTR {{ number_format($pf['predicted_ctr'] ?? 0, 1) }}% &bull; CVR {{ number_format($pf['predicted_cvr'] ?? 0, 1) }}%</span>
                </div>
            </div>
        </div>

        <!-- GRAFIK KURVA PROYEKSI & ALOKASI OPTIMAL + TRANSPARANSI MODEL -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Curve Chart (2/3) -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 tracking-tight">
                            Kurva Respons Biaya Iklan vs Estimasi Omzet &amp; Laba
                        </h3>
                        <p class="text-xs text-gray-700">
                            Simulasi titik jenuh (<em class="text-gray-700">diminishing returns</em>) dari Rp 0 hingga 2&times; anggaran yang ditentukan ({{ $ms['mode_label'] ?? '' }})
                        </p>
                    </div>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="spendCurveChart"></canvas>
                </div>
            </div>

            <!-- Optimal Allocation + Model Stats (1/3) -->
            <div class="space-y-4">
                <!-- Rekomendasi Pembagian Anggaran -->
                <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
                    <h3 class="text-sm font-bold text-gray-900 mb-1">Saran Pembagian Anggaran Optimal</h3>
                    <p class="text-[11px] text-gray-700 mb-3">
                        Proporsi pembagian {{ \App\Services\KpiService::formatRupiah($plannedSpend) }} lintas platform untuk memaksimalkan laba bersih:
                    </p>

                    <div class="space-y-2.5">
                        @foreach($forecastData['optimal_allocation']['breakdown'] ?? [] as $alloc)
                            @php
                                $barColor = match ($alloc['code']) {
                                    'shopeefood' => '#EE4D2D',
                                    'gofood' => '#00AA13',
                                    'grabfood' => '#00B14F',
                                    default => '#741C25',
                                };
                            @endphp
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-bold text-gray-800">{{ $alloc['name'] }}</span>
                                    <span class="font-semibold text-gray-700">
                                        {{ number_format($alloc['share_pct'] ?? 0, 1) }}%
                                        <span class="text-gray-700 font-normal">({{ \App\Services\KpiService::formatRupiah($alloc['allocated_spend'] ?? 0, true) }})</span>
                                    </span>
                                </div>
                                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ min(100, $alloc['share_pct'] ?? 0) }}%; background-color: {{ $barColor }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Transparansi & Evaluasi Model -->
                <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs space-y-2.5 text-xs">
                    <h3 class="text-sm font-bold text-gray-900">Transparansi Model Prediksi</h3>
                    <div class="space-y-1.5 text-gray-600">
                        <div class="flex justify-between gap-2 py-1 border-b border-gray-50">
                            <span>Metode:</span>
                            <strong class="text-gray-900 text-right">{{ $ms['method'] ?? '-' }}</strong>
                        </div>
                        <div class="flex justify-between gap-2 py-1 border-b border-gray-50">
                            <span>Elastisitas Kurva (&beta;):</span>
                            <strong class="text-gray-900">{{ number_format($ms['beta'] ?? 0.85, 2) }}</strong>
                        </div>
                        <div class="flex justify-between gap-2 py-1 border-b border-gray-50">
                            <span>Akurasi Historis (R&sup2; / MAPE):</span>
                            <strong class="text-gray-900">
                                {{ isset($ms['r2_score']) ? number_format($ms['r2_score'], 2) : '-' }}
                                /
                                {{ isset($ms['mape']) ? number_format($ms['mape'], 1) . '%' : '-' }}
                            </strong>
                        </div>
                        <div class="flex justify-between gap-2 py-1">
                            <span>MAE Harian:</span>
                            <strong class="text-gray-900">
                                {{ isset($ms['mae']) ? \App\Services\KpiService::formatRupiah($ms['mae'], true) : '-' }}
                            </strong>
                        </div>
                    </div>
                    <p class="text-[11px] text-gray-700 bg-gray-50 p-2.5 rounded-lg border border-gray-100 leading-relaxed">
                        <strong>Catatan:</strong> {{ $ms['confidence_reason'] ?? '' }} Angka di atas adalah estimasi statistik dari data historis; keputusan bujet akhir tetap berada pada Owner/Admin.
                    </p>
                </div>
            </div>
        </div>

        <!-- TABEL KOMPARASI PROYEKSI PER PLATFORM -->
        <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
            <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">
                        Perbandingan Proyeksi Jika Biaya Ditempatkan per Platform
                    </h3>
                    <p class="text-xs text-gray-700">
                        Simulasi keluaran apabila {{ \App\Services\KpiService::formatRupiah($plannedSpend) }} dijalankan 100% di satu platform vs skenario Alokasi Optimal ({{ $horizonDays }} hari)
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FFF9F9] border-b border-[#F2E4E4] text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Skenario / Platform</th>
                            <th class="py-3 px-3 text-center">Sampel Data</th>
                            <th class="py-3 px-3 text-right">Estimasi Omzet</th>
                            <th class="py-3 px-3 text-right">Rentang Bawah &ndash; Atas</th>
                            <th class="py-3 px-3 text-right">Pesanan</th>
                            <th class="py-3 px-3 text-right">CPR</th>
                            <th class="py-3 px-3 text-right">Prediksi ROAS</th>
                            <th class="py-3 px-4 text-right">Laba Bersih</th>
                            <th class="py-3 px-4 text-center">Kelayakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @foreach($forecastData['platform_comparisons'] ?? [] as $row)
                            @php
                                $fc = $row['forecast'] ?? [];
                                $m = $row['model'] ?? [];
                                $rowTone = match ($fc['feasibility_tone'] ?? 'gray') {
                                    'emerald' => 'bg-emerald-100 text-emerald-800',
                                    'amber' => 'bg-amber-100 text-amber-800',
                                    'rose' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-gray-100 text-gray-600',
                                };
                            @endphp
                            <tr class="hover:bg-red-50/30 transition-colors">
                                <td class="py-3.5 px-4 font-bold text-gray-900">
                                    {{ $row['name'] }} (100%)
                                    <span class="block text-[10px] font-normal text-gray-700">Keyakinan: {{ $m['confidence'] ?? '-' }}</span>
                                </td>
                                <td class="py-3.5 px-3 text-center">{{ $m['sample_count'] ?? 0 }} baris</td>
                                <td class="py-3.5 px-3 text-right font-bold text-gray-900">
                                    {{ \App\Services\KpiService::formatRupiah($fc['predicted_revenue'] ?? 0) }}
                                </td>
                                <td class="py-3.5 px-3 text-right text-[11px] text-gray-700 whitespace-nowrap">
                                    {{ \App\Services\KpiService::formatRupiah($fc['revenue_conservative'] ?? 0, true) }} &ndash;
                                    {{ \App\Services\KpiService::formatRupiah($fc['revenue_optimistic'] ?? 0, true) }}
                                </td>
                                <td class="py-3.5 px-3 text-right font-semibold">
                                    {{ number_format($fc['predicted_orders'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    Rp {{ number_format($fc['predicted_cpr'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3 text-right font-black text-[#741C25]">
                                    {{ number_format($fc['predicted_roas'] ?? 0, 2, ',', '.') }}x
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold {{ ($fc['predicted_net_profit'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ ($fc['predicted_net_profit'] ?? 0) >= 0 ? '+' : '' }}{{ \App\Services\KpiService::formatRupiah($fc['predicted_net_profit'] ?? 0) }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap {{ $rowTone }}">
                                        {{ $fc['feasibility_status'] ?? '-' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach

                        @php $opt = $forecastData['optimal_allocation']['forecast'] ?? []; @endphp
                        @if(!empty($opt['has_data']))
                            <tr class="bg-[#FFF1ED]/70 font-bold text-gray-900 border-t-2 border-[#741C25]/20">
                                <td class="py-3.5 px-4 text-[#741C25]">
                                    <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Alokasi Optimal Multi-Platform
                                </td>
                                <td class="py-3.5 px-3 text-center text-gray-600">Gabungan</td>
                                <td class="py-3.5 px-3 text-right">{{ \App\Services\KpiService::formatRupiah($opt['predicted_revenue'] ?? 0) }}</td>
                                <td class="py-3.5 px-3 text-right text-[11px] text-gray-600 whitespace-nowrap font-normal">
                                    {{ \App\Services\KpiService::formatRupiah($opt['revenue_conservative'] ?? 0, true) }} &ndash;
                                    {{ \App\Services\KpiService::formatRupiah($opt['revenue_optimistic'] ?? 0, true) }}
                                </td>
                                <td class="py-3.5 px-3 text-right">{{ number_format($opt['predicted_orders'] ?? 0, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3 text-right">Rp {{ number_format($opt['predicted_cpr'] ?? 0, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-3 text-right font-black text-[#741C25]">{{ number_format($opt['predicted_roas'] ?? 0, 2, ',', '.') }}x</td>
                                <td class="py-3.5 px-4 text-right {{ ($opt['predicted_net_profit'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ ($opt['predicted_net_profit'] ?? 0) >= 0 ? '+' : '' }}{{ \App\Services\KpiService::formatRupiah($opt['predicted_net_profit'] ?? 0) }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#741C25] text-white whitespace-nowrap">
                                        Rekomendasi Terbaik
                                    </span>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

@if($hasData)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('spendCurveChart')?.getContext('2d');
        if (!ctx) return;

        const points = @json($forecastData['curve'] ?? []);
        const labels = points.map(p => 'Rp ' + Number(p.spend).toLocaleString('id-ID'));
        const revData = points.map(p => p.revenue);
        const profitData = points.map(p => p.net_profit);
        const breakevenData = points.map(p => p.breakeven_revenue);
        const pointRadii = points.map(p => p.is_selected ? 7 : 3);
        const pointColors = points.map(p => p.is_selected ? '#741C25' : '#10B981');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Estimasi Omzet (Revenue)',
                        data: revData,
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.10)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointRadius: pointRadii,
                        pointBackgroundColor: pointColors,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                    },
                    {
                        label: 'Batas Omzet Impas (ROAS {{ number_format($roasBreakeven, 2) }}x)',
                        data: breakevenData,
                        borderColor: '#DC2626',
                        borderDash: [6, 5],
                        borderWidth: 2,
                        tension: 0,
                        fill: false,
                        pointRadius: 0,
                    },
                    {
                        label: 'Estimasi Laba Bersih (Net Profit)',
                        data: profitData,
                        borderColor: '#741C25',
                        backgroundColor: 'rgba(116, 28, 37, 0.06)',
                        borderWidth: 2,
                        tension: 0.35,
                        fill: false,
                        pointRadius: pointRadii.map(r => r === 7 ? 6 : 2.5),
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 12, font: { size: 11, weight: 'bold' } }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.95)',
                        padding: 10,
                        callbacks: {
                            title: function (items) {
                                const idx = items[0].dataIndex;
                                const pt = points[idx];
                                return 'Biaya Iklan: Rp ' + Number(pt.spend).toLocaleString('id-ID') + (pt.is_selected ? ' (Pilihan Anda)' : '');
                            },
                            label: function (ctxItem) {
                                return ' ' + ctxItem.dataset.label + ': Rp ' + Number(ctxItem.raw).toLocaleString('id-ID');
                            },
                            afterBody: function (contexts) {
                                const pt = points[contexts[0].dataIndex];
                                if (!pt || pt.spend <= 0) return [];
                                return [' ROAS Prediksi: ' + Number(pt.roas).toFixed(2) + 'x'];
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            font: { size: 10 },
                            callback: function (val, index) {
                                const sp = Number(points[index]?.spend || 0);
                                if (sp >= 1000000) return 'Rp ' + (sp / 1000000).toFixed(1) + 'jt';
                                if (sp >= 1000) return 'Rp ' + (sp / 1000).toFixed(0) + 'rb';
                                return 'Rp ' + sp;
                            }
                        }
                    },
                    y: {
                        grid: { color: '#F3E8E8' },
                        ticks: {
                            font: { size: 10 },
                            callback: function (v) {
                                if (Math.abs(v) >= 1000000) return 'Rp ' + (v / 1000000).toFixed(1) + 'jt';
                                if (Math.abs(v) >= 1000) return 'Rp ' + (v / 1000).toFixed(0) + 'rb';
                                return 'Rp ' + v;
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
@endif
