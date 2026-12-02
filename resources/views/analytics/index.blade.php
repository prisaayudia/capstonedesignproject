@extends('layouts.app')

@section('title', 'Analisis Iklan Multi-Kanal')
@section('header-title', 'Kinerja Kampanye Iklan Multi-Kanal')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Analisis Iklan</span>
@endsection

@section('header-actions')
    <a href="{{ route('reports.index') }}" 
       class="px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-file-invoice text-[#741C25]"></i>
        <span>Cetak Laporan</span>
    </a>
@endsection

@section('content')
<!-- TOP BANNER -->
<div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 mb-1 text-xs">
            <span class="text-xs font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded border border-red-200 uppercase tracking-wider">
                Pemantauan Langsung
            </span>
            <span class="text-[10px] text-gray-400 font-normal italic lowercase">(live telemetry)</span>
            <span class="text-gray-400">&bull;</span>
            <span class="text-gray-500">Pusat analisis & eksplorasi data multi-kanal</span>
        </div>
        <h2 class="text-lg font-bold text-gray-900">Kinerja Kampanye Iklan Multi-Saluran</h2>
        <div class="text-[10px] text-gray-400 font-normal italic lowercase mb-1">(multi-channel advertising campaign performance)</div>
        <p class="text-xs text-gray-500 mt-0.5">Pemantauan metrik efisiensi dan performa seluruh gerai Pasta Nafisa di GoFood, GrabFood, dan ShopeeFood.</p>
    </div>

    <!-- ROAS Target Achievement Badge -->
    <div class="flex items-center gap-3">
        <div class="p-3 bg-red-50/60 rounded-xl border border-red-100 text-right">
            <div class="text-[10px] text-gray-700 uppercase font-bold tracking-wider">Efisiensi Rata-rata / Imbal Hasil</div>
            <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-0.5">(average roas)</div>
            <div class="text-lg font-black text-[#741C25] flex items-center justify-end gap-1.5">
                <span>{{ $kpi['roas'] }}x</span>
                <span class="text-[11px] font-bold text-emerald-600">(+28.1% vs target)</span>
            </div>
        </div>
        <a href="{{ route('settings.index') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors flex items-center gap-1.5">
            <i class="fa-solid fa-sliders"></i>
            <span>Atur Target ROI</span>
        </a>
    </div>
</div>

<!-- FILTER BAR TERPADU ANALISIS IKLAN -->
<div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#F2E4E4] shadow-xs">
    <form method="GET" action="{{ route('analytics.index') }}" class="space-y-4">
        <!-- Input Controls Row (12-Col Responsive Grid to prevent overflow) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-4 items-end">
            <!-- 1. Rentang Tanggal (Span 4 agar cukup lebar untuk 2 kalender) -->
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                    <i class="fa-regular fa-calendar text-[#741C25]"></i>
                    <span>Rentang Tanggal</span>
                </label>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <input type="date" name="start_date" value="{{ request('start_date', $range['start_date']) }}"
                               class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                    </div>
                    <span class="text-xs text-gray-400 font-bold shrink-0">s/d</span>
                    <div class="relative flex-1">
                        <input type="date" name="end_date" value="{{ request('end_date', $range['end_date']) }}"
                               class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                    </div>
                </div>
            </div>

            <!-- 2. Dropdown Event / Kampanye (Span 3) -->
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-bullhorn text-[#741C25]"></i>
                    <span>Pilih Event / Kampanye</span>
                </label>
                <select name="campaign_id" 
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                    <option value="all" {{ empty($campaignId) || $campaignId === 'all' ? 'selected' : '' }}>
                        Semua Event / Kampanye (All Events)
                    </option>
                    @foreach($allCampaigns as $camp)
                        <option value="{{ $camp->id }}" {{ (string) $campaignId === (string) $camp->id ? 'selected' : '' }}>
                            {{ $camp->name }} ({{ $camp->platform->name ?? 'Platform' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 3. Dropdown Platform (Span 2) -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-store text-[#741C25]"></i>
                    <span>Platform</span>
                </label>
                <select name="platform" 
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                    <option value="all" {{ $platformCode === 'all' ? 'selected' : '' }}>Semua Platform</option>
                    @foreach($platforms as $p)
                        <option value="{{ $p->code }}" {{ $platformCode === $p->code ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 4. Pencarian Kata Kunci (Span 3) -->
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-magnifying-glass text-[#741C25]"></i>
                    <span>Cari Materi / Menu</span>
                </label>
                <input type="text" name="search" value="{{ $search }}" 
                       placeholder="Cari kampanye, menu, keyword..."
                       class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
            </div>
        </div>

        <!-- Shortcut Presets & Action Buttons Row -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pt-3 border-t border-gray-100 gap-3">
            <!-- Quick Preset Chips -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-semibold text-gray-400 mr-1">Preset Cepat:</span>
                <a href="{{ route('analytics.index', array_filter(['period' => 'this_month', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === 'this_month' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    Bulan Ini
                </a>
                <a href="{{ route('analytics.index', array_filter(['period' => 'last_month', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === 'last_month' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    Bulan Lalu
                </a>
                <a href="{{ route('analytics.index', array_filter(['period' => '30d', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === '30d' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    30 Hari
                </a>
                <a href="{{ route('analytics.index', array_filter(['period' => '7d', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === '7d' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    7 Hari
                </a>
            </div>

            <!-- Submit & Reset Buttons -->
            <div class="flex items-center gap-2 self-end sm:self-auto">
                <button type="submit" 
                        class="px-4 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-2 transition-colors cursor-pointer">
                    <i class="fa-solid fa-filter text-xs"></i>
                    <span>Terapkan Filter</span>
                </button>
                <a href="{{ route('analytics.index') }}" 
                   class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-colors"
                   title="Kembalikan ke default">
                    <i class="fa-solid fa-rotate-right text-xs"></i>
                    <span>Reset</span>
                </a>
            </div>
        </div>

        <!-- Active Filter Indicator Status -->
        <div class="pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between text-xs text-gray-500 gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFF6F6] text-[#741C25] border border-[#F2E4E4] font-semibold text-[11px]">
                    <i class="fa-regular fa-calendar-check"></i>
                    Periode: {{ $range['label'] }}
                </span>
                @if($selectedCampaign)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-[11px]">
                        <i class="fa-solid fa-tag text-emerald-600"></i>
                        Event: {{ $selectedCampaign->name }} ({{ $selectedCampaign->platform->name ?? '' }})
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-50 text-gray-600 border border-gray-200 text-[11px]">
                        <i class="fa-solid fa-layer-group"></i>
                        Semua Event
                    </span>
                @endif
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 border border-blue-200 font-semibold text-[11px]">
                    <i class="fa-solid fa-store text-blue-600"></i>
                    Platform: {{ $platformCode === 'all' ? 'Semua Platform' : ucfirst($platformCode) }}
                </span>
                @if(!empty($search))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 border border-purple-200 font-semibold text-[11px]">
                        <i class="fa-solid fa-magnifying-glass text-purple-600"></i>
                        Pencarian: "{{ $search }}"
                    </span>
                @endif
            </div>
            <div class="text-[11px] text-gray-400">
                Data diperbarui secara real-time
            </div>
        </div>
    </form>
</div>

<!-- 8 KPI CARDS GRID -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
    <!-- 1. Ad Spend -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">1. Biaya Iklan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(ad spend)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            {{ \App\Services\KpiService::formatRupiah($kpi['spend']) }}
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">+8.4% vs bln lalu</span>
            <span class="text-gray-400">Batas Anggaran: 97.5%</span>
        </div>
    </div>

    <!-- 2. Impressions -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">2. Jumlah Tayangan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(impressions)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            {{ \App\Services\KpiService::formatNumber($kpi['impressions']) }}
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">+14.2% eksposur</span>
            <span class="text-gray-400">Biaya / 1k Tayang (CPM): Rp {{ number_format($kpi['cpm'], 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- 3. Clicks -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">3. Jumlah Klik</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(clicks / lalu lintas)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            {{ \App\Services\KpiService::formatNumber($kpi['clicks']) }}
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">+8.9%</span>
            <span class="text-gray-500 font-medium">{{ \App\Services\KpiService::formatNumber($kpi['orders']) }} Pesanan Selesai</span>
        </div>
    </div>

    <!-- 4. CTR -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">4. Rasio Klik Tayang</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(click-through rate / ctr)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            {{ $kpi['ctr'] }}%
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">Sehat (+2.5%)</span>
            <span class="text-gray-400">Tolok Ukur F&B: 3.2%</span>
        </div>
    </div>

    <!-- 5. CPC -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">5. Biaya per Klik</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(cost per click / cpc)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            Rp {{ number_format($kpi['cpc'], 0, ',', '.') }}
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">-Rp 42 (Hemat)</span>
            <span class="text-gray-400">Target maks: Rp 650</span>
        </div>
    </div>

    <!-- 6. CPR -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">6. Biaya per Pesanan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(cost per result / cpr)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            Rp {{ number_format($kpi['cpr'], 0, ',', '.') }}
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">Stabil</span>
            <span class="text-gray-400">Rerata Pesanan: {{ \App\Services\KpiService::formatRupiah($kpi['aov'], true) }}</span>
        </div>
    </div>

    <!-- 7. Conversion Rate -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">7. Tingkat Konversi</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(conversion rate / cvr)</div>
        <div class="text-base sm:text-lg font-black text-gray-900">
            {{ $kpi['conversion_rate'] }}%
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-600 font-bold">+0.64% pt</span>
            <span class="text-gray-400">Checkout Optimal</span>
        </div>
    </div>

    <!-- 8. Total Revenue & ROAS -->
    <div class="bg-[#FFF1ED] rounded-2xl p-4 border border-red-200/80 shadow-xs">
        <div class="text-[11px] font-bold text-[#741C25] mb-0.5 flex items-center justify-between">
            <span>8. Total Pendapatan & ROAS</span>
            <span class="text-[10px] bg-red-600 text-white px-1.5 py-0.2 rounded font-black">ROAS {{ $kpi['roas'] }}x</span>
        </div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(gross revenue & roas)</div>
        <div class="text-base sm:text-lg font-black text-[#741C25]">
            {{ \App\Services\KpiService::formatRupiah($kpi['revenue']) }}
        </div>
        <div class="mt-2 text-[11px] flex items-center justify-between">
            <span class="text-emerald-700 font-bold">Laba Bersih Iklan (net profit)</span>
            <span class="text-gray-600 font-bold">{{ \App\Services\KpiService::formatRupiah($kpi['net_profit'], true) }}</span>
        </div>
    </div>
</div>

<!-- CHARTS ROW: Biaya Iklan vs Revenue & Tren Kinerja Iklan -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Analisis Biaya Iklan vs Revenue (Weekly Columns) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Analisis Biaya Iklan vs Pendapatan</h3>
                <div class="text-[9px] text-gray-400 font-normal italic lowercase">(ad spend vs gross revenue)</div>
                <p class="text-xs text-gray-500 mt-0.5">Korelasi pengeluaran per minggu dengan pendapatan pesanan terkonfirmasi</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold">
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-[#741C25]"></span> Biaya Iklan (spend)</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-red-400"></span> Pendapatan Kotor (revenue)</span>
            </div>
        </div>

        <div class="relative h-64 w-full">
            <canvas id="weeklyBarChart"></canvas>
        </div>

        <div class="mt-4 p-3 bg-red-50/50 rounded-xl border border-red-100 flex items-center justify-between text-xs">
            <span class="text-gray-700 flex items-center gap-2">
                <i class="fa-solid fa-lightbulb text-amber-500"></i>
                <strong>Insight AI:</strong> Minggu 3 mencatat efisiensi optimal berkat promosi bundling pasta makan siang via GoFood.
            </span>
            <a href="{{ route('clustering.index') }}" class="font-bold text-[#741C25] hover:underline">Pelajari Algoritma &rarr;</a>
        </div>
    </div>

    <!-- Tren Kinerja Iklan (Line / Patterns) & Platform Contribution -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Pola Lalu Lintas & Kinerja Iklan</h3>
                    <div class="text-[9px] text-gray-400 font-normal italic lowercase">(traffic patterns & ad performance)</div>
                    <p class="text-xs text-gray-500 mt-0.5">Frekuensi interaksi pembeli pada jam-jam makan aktif</p>
                </div>
                <div class="flex gap-1 bg-gray-100 p-0.5 rounded-lg text-[10px] font-bold text-gray-600">
                    <span class="bg-white px-2 py-0.5 rounded shadow-xs text-[#741C25]">Harian</span>
                    <span class="px-2 py-0.5">Bulanan</span>
                </div>
            </div>

            <!-- Peak time cards -->
            <div class="space-y-2 mb-4">
                <div class="p-2.5 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between text-xs">
                    <span class="font-bold text-gray-700">Senin - Rabu (Aktivitas Standar)</span>
                    <span class="font-medium text-gray-500">11.200 Klik / hari &bull; CTR 4.1%</span>
                </div>
                <div class="p-2.5 bg-blue-50/50 rounded-xl border border-blue-100 flex items-center justify-between text-xs">
                    <span class="font-bold text-blue-900">Kamis - Jumat (Pesanan Makan Siang Kantor)</span>
                    <span class="font-bold text-blue-700">15.000 Klik / hari &bull; CTR 5.4%</span>
                </div>
                <div class="p-2.5 bg-red-50/70 rounded-xl border border-red-100 flex items-center justify-between text-xs">
                    <span class="font-bold text-[#741C25]">Sabtu - Minggu (Puncak Akhir Pekan & Keluarga)</span>
                    <span class="font-bold text-[#741C25]">18.400 Klik / hari &bull; CTR 6.3%</span>
                </div>
            </div>

            <!-- Platform Clicks Bar Breakdown -->
            <div class="mt-4">
                <div class="flex justify-between text-xs font-bold text-gray-700 mb-1.5">
                    <span>Kontribusi Saluran Terhadap Total Klik (clicks share)</span>
                    <span class="text-gray-400">{{ \App\Services\KpiService::formatNumber($kpi['clicks']) }} Klik</span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden flex shadow-inner">
                    <div class="bg-[#EE4D2D] h-full" style="width: {{ $platformClicks['shopeefood']['pct'] ?? 44 }}%" title="ShopeeFood"></div>
                    <div class="bg-[#00AA13] h-full" style="width: {{ $platformClicks['gofood']['pct'] ?? 34 }}%" title="GoFood"></div>
                    <div class="bg-[#00B14F] h-full" style="width: {{ $platformClicks['grabfood']['pct'] ?? 22 }}%" title="GrabFood"></div>
                </div>
                <div class="flex flex-wrap items-center justify-between text-[11px] text-gray-600 mt-2.5 font-medium gap-2">
                    <span class="inline-flex items-center gap-1.5 bg-orange-50/80 border border-orange-200 px-2 py-0.5 rounded-lg">
                        <span class="w-4 h-4 rounded overflow-hidden inline-block shrink-0"><img src="{{ asset('images/logo-shopeefood.jpeg') }}" alt="" class="w-full h-full object-cover"></span>
                        <span class="font-bold text-gray-800">ShopeeFood {{ $platformClicks['shopeefood']['pct'] ?? 44 }}%</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-emerald-50/80 border border-emerald-200 px-2 py-0.5 rounded-lg">
                        <span class="w-4 h-4 rounded overflow-hidden inline-block shrink-0"><img src="{{ asset('images/logo-gofood.jpeg') }}" alt="" class="w-full h-full object-cover"></span>
                        <span class="font-bold text-gray-800">GoFood {{ $platformClicks['gofood']['pct'] ?? 34 }}%</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-teal-50/80 border border-teal-200 px-2 py-0.5 rounded-lg">
                        <span class="w-4 h-4 rounded overflow-hidden inline-flex items-center justify-center shrink-0 bg-[#00B14F]"><img src="{{ asset('images/logo-grabfood.png') }}" alt="" class="w-3 h-3 object-contain"></span>
                        <span class="font-bold text-gray-800">GrabFood {{ $platformClicks['grabfood']['pct'] ?? 22 }}%</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RINCIAN MATERI & KAMPANYE IKLAN (Table matching PDF page 5) -->
<div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-gray-900 tracking-tight">Rincian Materi & Kampanye Iklan</h3>
            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(campaign list & creative performance)</div>
            <p class="text-xs text-gray-500 mt-0.5">Daftar lengkap materi promosi berbayar yang sedang aktif dan diarsip</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <!-- Table Sort Form (Preserves all active filters) -->
            <form method="GET" action="{{ route('analytics.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="platform" value="{{ $platformCode }}">
                <input type="hidden" name="period" value="{{ $range['preset'] }}">
                <input type="hidden" name="start_date" value="{{ request('start_date', $startDate) }}">
                <input type="hidden" name="end_date" value="{{ request('end_date', $endDate) }}">
                <input type="hidden" name="campaign_id" value="{{ $campaignId }}">
                <input type="hidden" name="search" value="{{ $search }}">
                <label class="text-xs text-gray-500 font-medium hidden sm:inline">Urutkan:</label>
                <select name="sort_by" onchange="this.form.submit()" class="bg-gray-50 border border-gray-200 rounded-xl text-xs px-2.5 py-1.5 text-gray-700 font-semibold focus:ring-1 focus:ring-[#741C25]">
                    <option value="roas_desc" {{ $sortBy === 'roas_desc' ? 'selected' : '' }}>ROAS Tertinggi</option>
                    <option value="spend_desc" {{ $sortBy === 'spend_desc' ? 'selected' : '' }}>Biaya Iklan Tertinggi</option>
                    <option value="revenue_desc" {{ $sortBy === 'revenue_desc' ? 'selected' : '' }}>Pendapatan Tertinggi</option>
                    <option value="cpr_asc" {{ $sortBy === 'cpr_asc' ? 'selected' : '' }}>CPR Terendah</option>
                </select>
            </form>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                <tr>
                    <th class="py-3 px-3">
                        ID Iklan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(ad id)</div>
                    </th>
                    <th class="py-3 px-4">
                        Nama Materi Iklan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(campaign)</div>
                    </th>
                    <th class="py-3 px-3">
                        Saluran
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(platform)</div>
                    </th>
                    <th class="py-3 px-3">
                        Periode
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(date range)</div>
                    </th>
                    <th class="py-3 px-3">
                        Biaya Iklan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(spend idr)</div>
                    </th>
                    <th class="py-3 px-3">
                        Tayangan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(impressions)</div>
                    </th>
                    <th class="py-3 px-3">
                        Jumlah Klik
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(clicks)</div>
                    </th>
                    <th class="py-3 px-3">
                        CTR
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(click rate)</div>
                    </th>
                    <th class="py-3 px-3">
                        CPR
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(cost/result)</div>
                    </th>
                    <th class="py-3 px-3">
                        Pesanan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(orders)</div>
                    </th>
                    <th class="py-3 px-3">
                        Pendapatan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(revenue idr)</div>
                    </th>
                    <th class="py-3 px-3">
                        ROAS
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(efficiency)</div>
                    </th>
                    <th class="py-3 px-3 text-center">
                        Aksi
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(action)</div>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @forelse($paginatedCampaigns as $c)
                <tr class="hover:bg-red-50/30 transition-colors">
                    <td class="py-3 px-3 font-mono text-[11px] font-bold text-gray-500">{{ $c->campaign_code }}</td>
                    <td class="py-3 px-4 font-semibold text-gray-900">
                        <div>{{ $c->name }}</div>
                        <div class="text-[10px] text-gray-400 font-normal">{{ $c->product_menu }} &bull; {{ $c->objective }}</div>
                    </td>
                    <td class="py-3 px-3">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold" 
                              style="background-color: {{ $c->platform->bg_color ?? '#FFF1ED' }}; color: {{ $c->platform->badge_color ?? '#EE4D2D' }};">
                            @if(strtolower($c->platform->code ?? '') === 'grabfood')
                                <span class="w-5 h-5 rounded overflow-hidden inline-flex items-center justify-center shrink-0 bg-[#00B14F]">
                                    <img src="{{ $c->platform->logo ?? asset('images/logo-grabfood.png') }}" 
                                         alt="GrabFood" class="w-4 h-4 object-contain">
                                </span>
                            @else
                                <span class="w-5 h-5 rounded overflow-hidden inline-block shrink-0">
                                    <img src="{{ $c->platform->logo ?? asset('images/logo-' . ($c->platform->code ?? 'gofood') . '.jpeg') }}" 
                                         alt="" class="w-full h-full object-cover">
                                </span>
                            @endif
                            <span>{{ $c->platform->name }}</span>
                        </span>
                    </td>
                    <td class="py-3 px-3 text-[11px] text-gray-500 whitespace-nowrap">
                        {{ $c->start_date ? $c->start_date->format('d M') : '01 Okt' }} - {{ $c->end_date ? $c->end_date->format('d M Y') : '31 Okt' }}
                    </td>
                    <td class="py-3 px-3 font-medium">{{ \App\Services\KpiService::formatRupiah($c->period_spend) }}</td>
                    <td class="py-3 px-3">{{ \App\Services\KpiService::formatNumber($c->period_impressions) }}</td>
                    <td class="py-3 px-3">{{ \App\Services\KpiService::formatNumber($c->period_clicks) }}</td>
                    <td class="py-3 px-3 font-semibold">{{ $c->period_ctr }}%</td>
                    <td class="py-3 px-3">Rp {{ number_format($c->period_cpr, 0, ',', '.') }}</td>
                    <td class="py-3 px-3 font-medium">{{ \App\Services\KpiService::formatNumber($c->period_orders) }}</td>
                    <td class="py-3 px-3 font-bold text-gray-900">{{ \App\Services\KpiService::formatRupiah($c->period_revenue) }}</td>
                    <td class="py-3 px-3 font-black text-sm {{ $c->period_roas >= 4.5 ? 'text-emerald-600' : ($c->period_roas >= 4.0 ? 'text-blue-600' : 'text-amber-600') }}">
                        {{ $c->period_roas }}x
                    </td>
                    <td class="py-3 px-3 text-center">
                        <a href="{{ route('ad-data.edit', $c->id) }}" class="p-1.5 text-gray-400 hover:text-[#741C25] rounded-lg">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="13" class="py-8 text-center text-gray-400">Tidak ada kampanye ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="p-4 border-t border-gray-100 flex items-center justify-between text-xs">
        <div class="text-gray-500">
            Menampilkan {{ $paginatedCampaigns->firstItem() ?? 0 }} - {{ $paginatedCampaigns->lastItem() ?? 0 }} dari {{ $paginatedCampaigns->total() }} materi iklan aktif
        </div>
        <div>
            {{ $paginatedCampaigns->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctxBar = document.getElementById('weeklyBarChart').getContext('2d');
        const labels = @json($weeklyLabels);
        const spend = @json($weeklySpend);
        const revenue = @json($weeklyRevenue);

        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Ad Spend (IDR)',
                        data: spend,
                        backgroundColor: '#741C25',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    },
                    {
                        label: 'Gross Revenue (IDR)',
                        data: revenue,
                        backgroundColor: '#F87171',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ctx.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                    y: {
                        grid: { color: '#F3E8E8' },
                        ticks: {
                            font: { size: 10 },
                            callback: function(val) { return 'Rp ' + (val/1000000).toFixed(0) + 'jt'; }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush

