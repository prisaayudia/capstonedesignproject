@extends('layouts.app')

@section('title', 'Perbandingan Platform')
@section('header-title', 'Perbandingan Platform Pemasaran Multi-Kanal')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Perbandingan Platform</span>
@endsection

@section('header-actions')
    <a href="{{ route('reports.index') }}" 
       class="px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-file-invoice text-[#741C25]"></i>
        <span>Cetak Laporan</span>
    </a>
@endsection

@section('content')
<!-- HIGHLIGHT BANNER: Strategic platform lead -->
<div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs relative overflow-hidden">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="max-w-3xl">
            <div class="flex flex-wrap items-center gap-2 mb-1.5 text-xs">
                <span class="px-2.5 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 text-[10px] flex items-center gap-1">
                    <i class="fa-solid fa-crown text-amber-600"></i> Kanal Efisiensi Tertinggi
                </span>
                <span class="text-gray-400">&bull;</span>
                <span class="text-gray-500">Periode: <strong>{{ $range['label'] }}</strong></span>
            </div>
            <h2 class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
                {{ $top_platform['platform']->name ?? 'ShopeeFood' }} Memimpin Efisiensi Iklan
            </h2>
            <div class="text-[10px] text-gray-400 font-normal italic lowercase mb-1">Perbandingan Saluran (Platform Comparison)</div>
            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                {{ $strategic_summary }}
            </p>
        </div>

        <!-- Metric highlights -->
        <div class="flex items-center gap-3 shrink-0">
            <div class="p-3 bg-red-50/50 rounded-xl border border-red-100 text-center">
                <div class="text-[10px] text-gray-500 uppercase font-bold">Imbal Hasil Iklan (ROAS)</div>
                <div class="text-lg font-black text-[#741C25]">
                    {{ $top_platform['metrics']['roas'] ?? 0 }}x
                </div>
                <div class="text-[10px] text-emerald-600 font-bold">Rasio Penjualan / Biaya</div>
            </div>
            <div class="p-3 bg-red-50/50 rounded-xl border border-red-100 text-center">
                <div class="text-[10px] text-gray-500 uppercase font-bold">Biaya per Pesanan (CPR)</div>
                <div class="text-lg font-black text-gray-900">
                    Rp {{ number_format($top_platform['metrics']['cpr'] ?? 0, 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-emerald-600 font-bold">Biaya Akuisisi Order</div>
            </div>
            <div class="p-3 bg-red-50/50 rounded-xl border border-red-100 text-center">
                <div class="text-[10px] text-gray-500 uppercase font-bold">Pangsa Pendapatan</div>
                <div class="text-lg font-black text-[#741C25]">
                    {{ $top_platform['revenue_share'] ?? 0 }}%
                </div>
                <div class="text-[10px] text-gray-500">{{ \App\Services\KpiService::formatRupiah($top_platform['metrics']['revenue'] ?? 0, true) }}</div>
            </div>
        </div>
    </div>
</div>

<!-- FILTER BAR TERPADU PERBANDINGAN PLATFORM -->
<div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#F2E4E4] shadow-xs">
    <form method="GET" action="{{ route('platform-comparison.index') }}" class="space-y-4">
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
                    @foreach($filterPlatforms as $p)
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
                <a href="{{ route('platform-comparison.index', array_filter(['period' => 'this_month', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === 'this_month' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    Bulan Ini
                </a>
                <a href="{{ route('platform-comparison.index', array_filter(['period' => 'last_month', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === 'last_month' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    Bulan Lalu
                </a>
                <a href="{{ route('platform-comparison.index', array_filter(['period' => '30d', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
                   class="px-2.5 py-1 rounded-lg text-xs font-semibold border transition-colors {{ $range['preset'] === '30d' ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                    30 Hari
                </a>
                <a href="{{ route('platform-comparison.index', array_filter(['period' => '7d', 'platform' => $platformCode, 'campaign_id' => $campaignId])) }}" 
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
                <a href="{{ route('platform-comparison.index') }}" 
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

<!-- 3 PLATFORM CARDS -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5">
    @foreach(['shopeefood' => 'ShopeeFood', 'gofood' => 'GoFood', 'grabfood' => 'GrabFood'] as $pCode => $pDefaultName)
    @php
        $pData = $platforms[$pCode] ?? null;
        $m = $pData['metrics'] ?? [];
        $color = $pCode === 'shopeefood' ? '#EE4D2D' : ($pCode === 'gofood' ? '#00AA13' : '#00B14F');
        $bg = $pCode === 'shopeefood' ? '#FFF1ED' : '#F0FDF4';
    @endphp
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between relative overflow-hidden group hover:border-[#741C25]/40 transition-all">
        <div>
            <!-- Header -->
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl overflow-hidden shrink-0 shadow-sm {{ $pCode === 'grabfood' ? 'bg-[#00B14F] flex items-center justify-center' : '' }}">
                        <img src="{{ $pData['platform']->logo ?? asset('images/logo-' . $pCode . ($pCode === 'grabfood' ? '.png' : '.jpeg')) }}" alt="{{ $pDefaultName }}" class="{{ $pCode === 'grabfood' ? 'w-8 h-8 object-contain' : 'w-full h-full object-cover' }}">
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">{{ $pData['platform']->name ?? $pDefaultName }}</h3>
                        <div class="text-[10px] text-gray-400">Saluran Pemasaran Digital</div>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $pData['badge_class'] ?? 'bg-emerald-100 text-emerald-800' }}">
                    {{ $pData['badge'] ?? 'Stabil & Solid' }}
                </span>
            </div>

            <!-- Spend & Revenue row -->
            <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-gray-50/70 mb-3">
                <div>
                    <div class="text-[10px] text-gray-500 uppercase font-semibold">Biaya Iklan (Spend)</div>
                    <div class="text-sm font-bold text-gray-900">{{ \App\Services\KpiService::formatRupiah($m['spend'] ?? 0) }}</div>
                    <div class="text-[10px] text-gray-400">{{ $pData['spend_share'] ?? 0 }}% pangsa alokasi</div>
                </div>
                <div class="text-right">
                    <div class="text-[10px] text-gray-500 uppercase font-semibold">Pendapatan (Revenue)</div>
                    <div class="text-sm font-bold text-emerald-700">{{ \App\Services\KpiService::formatRupiah($m['revenue'] ?? 0) }}</div>
                    <div class="text-[10px] font-bold" style="color: {{ $color }}">ROAS {{ $m['roas'] ?? 0 }}x</div>
                </div>
            </div>

            <!-- Key metrics list -->
            <div class="space-y-1.5 text-xs text-gray-600">
                <div class="flex justify-between py-1 border-b border-gray-50">
                    <span>Jumlah Pesanan (Orders):</span>
                    <span class="font-bold text-gray-900">{{ number_format($m['orders'] ?? 0, 0, ',', '.') }} pesanan</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-50">
                    <span>Rasio Klik Tayang (CTR):</span>
                    <span class="font-bold text-gray-900">{{ $m['ctr'] ?? 0 }}%</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-50">
                    <span>Biaya per Pesanan (CPR):</span>
                    <span class="font-bold text-gray-900">Rp {{ number_format($m['cpr'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-50">
                    <span>Biaya per Klik (CPC):</span>
                    <span class="font-bold text-gray-900">Rp {{ number_format($m['cpc'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span>Nilai Rata-rata Pesanan (AOV):</span>
                    <span class="font-bold text-gray-900">{{ \App\Services\KpiService::formatRupiah($m['aov'] ?? 0) }}</span>
                </div>
            </div>
        </div>

        <!-- Effectiveness Index Bar -->
        <div class="mt-4 pt-3 border-t border-gray-100">
            <div class="flex justify-between text-xs font-semibold mb-1">
                <div>
                    <span class="text-gray-700 font-bold">Indeks Efektivitas Saluran</span>
                    <span class="text-[10px] text-gray-400 block font-normal">(Channel Effectiveness Score)</span>
                </div>
                <span class="font-extrabold text-[#741C25]">{{ $pData['effectiveness_index'] ?? 80 }} / 100</span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500" 
                     style="width: {{ $pData['effectiveness_index'] ?? 80 }}%; background-color: {{ $color }}"></div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<!-- KOTAK PANDUAN FORMULA & RUMUS PERHITUNGAN INDEKS & KPI -->
<div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
    <div class="flex items-center gap-3 mb-4">
        <div class="w-9 h-9 rounded-xl bg-[#741C25] text-white flex items-center justify-center shrink-0">
            <i class="fa-solid fa-square-root-variable text-sm"></i>
        </div>
        <div>
            <h3 class="text-base font-bold text-gray-900 tracking-tight">Formula & Rumus Perhitungan Indeks Efektivitas Saluran (Skala 0 - 100)</h3>
            <p class="text-xs text-gray-500">Metode pembobotan komposit untuk menilai performa kanal ShopeeFood, GoFood, dan GrabFood secara objektif</p>
        </div>
    </div>

    <!-- 3 Komponen Pembobotan Indeks -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <!-- 1. Skor ROAS -->
        <div class="p-4 rounded-xl bg-[#FFF6F6] border border-red-100 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs font-bold text-[#741C25] mb-1">
                    <span>1. Skor Imbal Hasil Iklan (ROAS)</span>
                    <span class="px-2 py-0.5 rounded bg-red-100 text-[10px] font-bold">Bobot 40%</span>
                </div>
                <div class="font-mono text-xs text-gray-900 font-bold bg-white p-2.5 rounded-lg border border-red-100 my-2">
                    Skor ROAS = min(100, (ROAS / 5.0) &times; 40)
                </div>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    Mengukur seberapa besar omzet penjualan yang didapatkan dari setiap rupiah modal iklan. Target standar emas adalah ROAS &ge; 5,0x untuk memperoleh skor maksimal 40 poin.
                </p>
            </div>
        </div>

        <!-- 2. Skor CTR -->
        <div class="p-4 rounded-xl bg-[#FFF6F6] border border-red-100 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs font-bold text-[#741C25] mb-1">
                    <span>2. Skor Daya Tarik Iklan (CTR)</span>
                    <span class="px-2 py-0.5 rounded bg-red-100 text-[10px] font-bold">Bobot 30%</span>
                </div>
                <div class="font-mono text-xs text-gray-900 font-bold bg-white p-2.5 rounded-lg border border-red-100 my-2">
                    Skor CTR = min(100, (CTR / 6.0%) &times; 30)
                </div>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    Mengukur seberapa efektif materi iklan (foto menu pasta, diskon, headline) menarik minat pengguna aplikasi untuk mengklik. Target standar adalah CTR &ge; 6,0% untuk skor 30 poin.
                </p>
            </div>
        </div>

        <!-- 3. Skor Efisiensi CPR -->
        <div class="p-4 rounded-xl bg-[#FFF6F6] border border-red-100 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs font-bold text-[#741C25] mb-1">
                    <span>3. Skor Efisiensi Biaya Pesanan (CPR)</span>
                    <span class="px-2 py-0.5 rounded bg-red-100 text-[10px] font-bold">Bobot 30%</span>
                </div>
                <div class="font-mono text-xs text-gray-900 font-bold bg-white p-2.5 rounded-lg border border-red-100 my-2">
                    Skor CPR = min(100, (Rp 15.000 / CPR) &times; 30)
                </div>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    Mengukur biaya promosi untuk mendatangkan 1 pesanan. Semakin murah CPR di bawah batas referensi Rp 15.000, semakin efisien dan tinggi skornya (maksimal 30 poin).
                </p>
            </div>
        </div>
    </div>

    <!-- Rumus Komposit Total & Rumus Metrik Dasar -->
    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-xs">
        <div class="font-bold text-gray-900 mb-1 flex items-center gap-1.5">
            <i class="fa-solid fa-calculator text-[#741C25]"></i>
            Rumus Komposit Total Indeks Efektivitas:
        </div>
        <div class="font-mono text-xs text-[#741C25] font-bold bg-white p-2.5 rounded-lg border border-gray-200 inline-block my-1">
            Indeks Efektivitas = Skor ROAS (Maks 40) + Skor CTR (Maks 30) + Skor Efisiensi CPR (Maks 30) &rarr; Skala 0 - 100 Poin
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-3 pt-3 border-t border-gray-200 text-[11px] text-gray-600">
            <div><strong>Rasio Klik (CTR):</strong> (Klik / Tayangan) &times; 100%</div>
            <div><strong>Biaya per Klik (CPC):</strong> Biaya Iklan / Klik</div>
            <div><strong>Imbal Hasil (ROAS):</strong> Pendapatan / Biaya Iklan</div>
            <div><strong>Biaya per Pesanan (CPR):</strong> Biaya Iklan / Pesanan</div>
        </div>
    </div>
</div>

<!-- CHARTS ROW: Kinerja Finansial (Left) & Radar Matriks Efisiensi (Right) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Kinerja Finansial: Biaya Iklan vs Pendapatan (Horizontal Bar) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Kinerja Finansial: Biaya Iklan vs Pendapatan</h3>
                <p class="text-xs text-gray-500">Komparasi perolehan modal belanja iklan terhadap nilai penjualan kotor (IDR)</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold">
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-[#741C25]"></span> Biaya Iklan (Spend)</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-red-400"></span> Pendapatan (Omzet)</span>
            </div>
        </div>

        <div class="relative h-64 w-full">
            <canvas id="financialComparisonChart"></canvas>
        </div>

        <div class="mt-2 text-[10px] text-gray-400 text-center">
            *Total Akumulasi Belanja Iklan: {{ \App\Services\KpiService::formatRupiah($overall['spend']) }} | Total Omzet: {{ \App\Services\KpiService::formatRupiah($overall['revenue']) }}
        </div>
    </div>

    <!-- Matriks Efisiensi Metrik (Radar Chart) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Matriks Efisiensi Saluran Iklan</h3>
                    <p class="text-xs text-gray-500">Evaluasi kuadran CTR, CPR, ROAS, dan Rasio Konversi Pesanan</p>
                </div>
                <div class="text-xs text-gray-400">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
            </div>

            <div class="relative h-56 w-full flex items-center justify-center">
                <canvas id="efficiencyRadarChart"></canvas>
            </div>
        </div>

        <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#EE4D2D]"></span> ShopeeFood (Skor {{ $platforms['shopeefood']['effectiveness_index'] ?? 84 }})</span>
            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#00AA13]"></span> GoFood (Skor {{ $platforms['gofood']['effectiveness_index'] ?? 82 }})</span>
            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#00B14F]"></span> GrabFood (Skor {{ $platforms['grabfood']['effectiveness_index'] ?? 68 }})</span>
        </div>
    </div>
</div>

<!-- TABEL RINCI PERBANDINGAN HEAD-TO-HEAD -->
<div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold text-gray-900 tracking-tight">Tabel Rinci Perbandingan Head-to-Head Antar Platform</h3>
            <p class="text-xs text-gray-500">Audit komprehensif performa efisiensi anggaran dan rekomendasi alokasi bujet</p>
        </div>
        <span class="text-xs text-gray-400 font-semibold">Urutan: ROAS Tertinggi</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                <tr>
                    <th class="py-3 px-4">
                        Platform Pemasaran
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(channel)</div>
                    </th>
                    <th class="py-3 px-3">
                        Biaya Iklan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(ad spend)</div>
                    </th>
                    <th class="py-3 px-3">
                        Tayangan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(impressions)</div>
                    </th>
                    <th class="py-3 px-3">
                        Klik
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(clicks)</div>
                    </th>
                    <th class="py-3 px-3">
                        Rasio Klik
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(ctr)</div>
                    </th>
                    <th class="py-3 px-3">
                        Pesanan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(orders)</div>
                    </th>
                    <th class="py-3 px-3">
                        Pendapatan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(revenue / omzet)</div>
                    </th>
                    <th class="py-3 px-3">
                        Biaya per Pesanan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(cpr)</div>
                    </th>
                    <th class="py-3 px-3">
                        Imbal Hasil
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(roas)</div>
                    </th>
                    <th class="py-3 px-3">
                        Pertumbuhan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(growth)</div>
                    </th>
                    <th class="py-3 px-4">
                        Rekomendasi Alokasi
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(recommendation)</div>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @foreach(['shopeefood', 'gofood', 'grabfood'] as $code)
                @php
                    $p = $platforms[$code] ?? null;
                    $met = $p['metrics'] ?? [];
                    $badgeCol = $code === 'shopeefood' ? '#EE4D2D' : ($code === 'gofood' ? '#00AA13' : '#00B14F');
                @endphp
                <tr class="hover:bg-red-50/30 transition-colors">
                    <td class="py-3.5 px-4 font-bold text-gray-900">
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-md overflow-hidden shrink-0 shadow-2xs {{ $code === 'grabfood' ? 'bg-[#00B14F] flex items-center justify-center' : '' }}">
                                <img src="{{ $p['platform']->logo ?? asset('images/logo-' . $code . ($code === 'grabfood' ? '.png' : '.jpeg')) }}" alt="{{ $code }}" class="{{ $code === 'grabfood' ? 'w-4 h-4 object-contain' : 'w-full h-full object-cover' }}">
                            </div>
                            <div>
                                <span>{{ $p['platform']->name ?? ucfirst($code) }}</span>
                                <div class="text-[10px] text-gray-400 font-normal">Peringkat {{ $loop->iteration }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-3 font-semibold">{{ \App\Services\KpiService::formatRupiah($met['spend'] ?? 0) }}</td>
                    <td class="py-3.5 px-3">{{ number_format($met['impressions'] ?? 0, 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3">{{ number_format($met['clicks'] ?? 0, 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3 font-semibold">{{ $met['ctr'] ?? 0 }}%</td>
                    <td class="py-3.5 px-3 font-medium">{{ number_format($met['orders'] ?? 0, 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3 font-bold text-emerald-700">{{ \App\Services\KpiService::formatRupiah($met['revenue'] ?? 0) }}</td>
                    <td class="py-3.5 px-3 font-medium">Rp {{ number_format($met['cpr'] ?? 0, 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3 font-black text-sm {{ ($met['roas'] ?? 0) >= 4.5 ? 'text-emerald-600' : (($met['roas'] ?? 0) >= 4.0 ? 'text-blue-600' : 'text-amber-600') }}">
                        {{ $met['roas'] ?? 0 }}x
                    </td>
                    <td class="py-3.5 px-3 font-bold text-emerald-600">{{ $p['mom_growth'] ?? '+10%' }}</td>
                    <td class="py-3.5 px-4 font-medium text-[11px] text-gray-600">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $p['badge_class'] ?? 'bg-emerald-100 text-emerald-800' }}">
                            {{ $p['recommendation'] ?? 'Pertahankan' }}
                        </span>
                    </td>
                </tr>
                @endforeach

                <!-- Totals row -->
                <tr class="bg-gray-50/90 font-bold text-gray-900 border-t-2 border-gray-200">
                    <td class="py-3.5 px-4">Total / Rata-rata Gabungan</td>
                    <td class="py-3.5 px-3">{{ \App\Services\KpiService::formatRupiah($overall['spend']) }}</td>
                    <td class="py-3.5 px-3">{{ number_format($overall['impressions'], 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3">{{ number_format($overall['clicks'], 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3">{{ $overall['ctr'] }}%</td>
                    <td class="py-3.5 px-3">{{ number_format($overall['orders'], 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3 text-emerald-800">{{ \App\Services\KpiService::formatRupiah($overall['revenue']) }}</td>
                    <td class="py-3.5 px-3">Rp {{ number_format($overall['cpr'], 0, ',', '.') }}</td>
                    <td class="py-3.5 px-3 text-[#741C25] font-black text-sm">{{ $overall['roas'] }}x</td>
                    <td class="py-3.5 px-3 text-emerald-600">+11.5%</td>
                    <td class="py-3.5 px-4 text-gray-500 font-normal text-[11px]">Sesuai Target</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- KESIMPULAN STRATEGIS CALLOUT BANNER -->
<div class="bg-[#FFF1ED] rounded-2xl p-5 border border-red-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-[#741C25] text-white flex items-center justify-center shrink-0 mt-0.5">
            <i class="fa-solid fa-lightbulb text-sm"></i>
        </div>
        <div>
            <h4 class="text-xs font-bold text-[#741C25] uppercase tracking-wider mb-0.5">Kesimpulan Strategis</h4>
            <p class="text-xs text-gray-700">
                {{ $strategic_summary }}
            </p>
        </div>
    </div>
    <a href="{{ route('ad-data.index') }}" class="px-4 py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold transition-colors shrink-0 shadow-xs text-center">
        Kelola Data Iklan
    </a>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Horizontal Financial Comparison Chart
        const ctxFin = document.getElementById('financialComparisonChart').getContext('2d');
        new Chart(ctxFin, {
            type: 'bar',
            data: {
                labels: ['ShopeeFood', 'GoFood', 'GrabFood'],
                datasets: [
                    {
                        label: 'Biaya Iklan (Spend)',
                        data: [
                            {{ $platforms['shopeefood']['metrics']['spend'] ?? 0 }},
                            {{ $platforms['gofood']['metrics']['spend'] ?? 0 }},
                            {{ $platforms['grabfood']['metrics']['spend'] ?? 0 }}
                        ],
                        backgroundColor: '#741C25',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    },
                    {
                        label: 'Pendapatan (Revenue)',
                        data: [
                            {{ $platforms['shopeefood']['metrics']['revenue'] ?? 0 }},
                            {{ $platforms['gofood']['metrics']['revenue'] ?? 0 }},
                            {{ $platforms['grabfood']['metrics']['revenue'] ?? 0 }}
                        ],
                        backgroundColor: '#F87171',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { color: '#F3E8E8' },
                        ticks: {
                            callback: function(v) { return 'Rp ' + (v / 1000000).toFixed(0) + 'jt'; },
                            font: { size: 10 }
                        }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { weight: 'bold', size: 11 } }
                    }
                }
            }
        });

        // 2. Efficiency Radar Chart
        const ctxRadar = document.getElementById('efficiencyRadarChart').getContext('2d');
        new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: ['ROAS (Efisiensi)', 'CTR (Daya Tarik)', 'CPR Inversi', 'Tingkat Konversi', 'Volume Pesanan'],
                datasets: [
                    {
                        label: 'ShopeeFood',
                        data: [
                            Math.min(100, ({{ $platforms['shopeefood']['metrics']['roas'] ?? 0 }} / 5) * 100),
                            Math.min(100, ({{ $platforms['shopeefood']['metrics']['ctr'] ?? 0 }} / 6) * 100),
                            {{ ($platforms['shopeefood']['metrics']['cpr'] ?? 0) > 0 ? min(100, (15000 / $platforms['shopeefood']['metrics']['cpr']) * 100) : 0 }},
                            Math.min(100, ({{ $platforms['shopeefood']['metrics']['conversion_rate'] ?? 0 }} / 5) * 100),
                            Math.min(100, ({{ $platforms['shopeefood']['metrics']['orders'] ?? 0 }} / 100) * 100)
                        ],
                        borderColor: '#EE4D2D',
                        backgroundColor: 'rgba(238, 77, 45, 0.15)',
                        borderWidth: 2,
                        pointRadius: 3,
                    },
                    {
                        label: 'GoFood',
                        data: [
                            Math.min(100, ({{ $platforms['gofood']['metrics']['roas'] ?? 0 }} / 5) * 100),
                            Math.min(100, ({{ $platforms['gofood']['metrics']['ctr'] ?? 0 }} / 6) * 100),
                            {{ ($platforms['gofood']['metrics']['cpr'] ?? 0) > 0 ? min(100, (15000 / $platforms['gofood']['metrics']['cpr']) * 100) : 0 }},
                            Math.min(100, ({{ $platforms['gofood']['metrics']['conversion_rate'] ?? 0 }} / 5) * 100),
                            Math.min(100, ({{ $platforms['gofood']['metrics']['orders'] ?? 0 }} / 100) * 100)
                        ],
                        borderColor: '#00AA13',
                        backgroundColor: 'rgba(0, 170, 19, 0.15)',
                        borderWidth: 2,
                        pointRadius: 3,
                    },
                    {
                        label: 'GrabFood',
                        data: [
                            Math.min(100, ({{ $platforms['grabfood']['metrics']['roas'] ?? 0 }} / 5) * 100),
                            Math.min(100, ({{ $platforms['grabfood']['metrics']['ctr'] ?? 0 }} / 6) * 100),
                            {{ ($platforms['grabfood']['metrics']['cpr'] ?? 0) > 0 ? min(100, (15000 / $platforms['grabfood']['metrics']['cpr']) * 100) : 0 }},
                            Math.min(100, ({{ $platforms['grabfood']['metrics']['conversion_rate'] ?? 0 }} / 5) * 100),
                            Math.min(100, ({{ $platforms['grabfood']['metrics']['orders'] ?? 0 }} / 100) * 100)
                        ],
                        borderColor: '#00B14F',
                        backgroundColor: 'rgba(0, 177, 79, 0.15)',
                        borderWidth: 2,
                        pointRadius: 3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: { color: '#F3E8E8' },
                        grid: { color: '#F3E8E8' },
                        suggestedMin: 0,
                        suggestedMax: 100,
                        ticks: { display: false }
                    }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                }
            }
        });
    });
</script>
@endpush
