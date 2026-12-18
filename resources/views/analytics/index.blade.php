@extends('layouts.app')

@section('title', 'Analisis Iklan Multi-Kanal')
@section('header-title', 'Kinerja Kampanye Iklan Multi-Kanal')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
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
    <div
        class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1 text-xs">
                <span
                    class="text-xs font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded border border-red-200 uppercase tracking-wider">
                    Pemantauan Langsung
                </span>
            </div>
            <h2 class="text-lg font-bold text-gray-900">Kinerja Kampanye Iklan Multi-Platform</h2>
        </div>

        <!-- ROAS Target Achievement Badge -->
        <div class="flex items-center gap-3">
            <div class="p-3 bg-red-50/60 rounded-xl border border-red-100 text-right">
                <div class="text-[10px] text-gray-700 uppercase font-bold tracking-wider">Efisiensi Rata-rata / Imbal Hasil
                </div>
                <div class="text-lg font-black text-[#741C25] flex items-center justify-end gap-1.5">
                    <span>{{ $kpi['roas'] }}x</span>
                    @if(!empty($prevKpi['roas']) && $prevKpi['roas'] > 0)
                        @php $roasChg = $comparison['roas']['change'] ?? 0; @endphp
                        <span class="text-[11px] font-bold {{ $roasChg >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            ({{ $roasChg > 0 ? '+' : '' }}{{ number_format($roasChg, 1, ',', '.') }}%
                            {{ $comparison['roas']['label'] }})
                        </span>
                    @elseif(!empty($roasBreakeven))
                        <span class="text-[11px] font-semibold text-gray-700">(Impas:
                            {{ number_format($roasBreakeven, 2) }}x)</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR TERPADU ANALISIS IKLAN -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#F2E4E4] shadow-xs">
        <form method="GET" action="{{ route('analytics.index') }}" class="space-y-4">
            <!-- Input Controls Row (12-Col Responsive Grid to prevent overflow) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-4 items-end">
                <!-- 1. Rentang Tanggal (Span 4 agar cukup lebar untuk 2 kalender) -->
                <div class="lg:col-span-4">
                    <label
                        class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <i class="fa-regular fa-calendar text-[#741C25]"></i>
                        <span>Rentang Tanggal</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <input type="date" name="start_date" value="{{ request('start_date', $range['start_date']) }}"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                        </div>
                        <span class="text-xs text-gray-700 font-bold shrink-0">s/d</span>
                        <div class="relative flex-1">
                            <input type="date" name="end_date" value="{{ request('end_date', $range['end_date']) }}"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                        </div>
                    </div>
                </div>

                <!-- 2. Dropdown Event / Kampanye (Span 3) -->
                <div class="lg:col-span-3">
                    <label
                        class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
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
                    <label
                        class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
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
                    <label
                        class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-magnifying-glass text-[#741C25]"></i>
                        <span>Cari Materi / Menu</span>
                    </label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari kampanye, menu, keyword..."
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                </div>
            </div>

            <!-- Shortcut Presets & Action Buttons Row -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pt-3 border-t border-gray-100 gap-3">
                <!-- Quick Preset Chips -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-gray-700 mr-1">Preset Cepat:</span>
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
            <div
                class="pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between text-xs text-gray-700 gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFF6F6] text-[#741C25] border border-[#F2E4E4] font-semibold text-[11px]">
                        <i class="fa-regular fa-calendar-check"></i>
                        Periode: {{ $range['label'] }}
                    </span>
                    @if($selectedCampaign)
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-[11px]">
                            <i class="fa-solid fa-tag text-emerald-600"></i>
                            Event: {{ $selectedCampaign->name }} ({{ $selectedCampaign->platform->name ?? '' }})
                        </span>
                    @else
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-50 text-gray-600 border border-gray-200 text-[11px]">
                            <i class="fa-solid fa-layer-group"></i>
                            Semua Event
                        </span>
                    @endif
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 border border-blue-200 font-semibold text-[11px]">
                        <i class="fa-solid fa-store text-blue-600"></i>
                        Platform: {{ $platformCode === 'all' ? 'Semua Platform' : ucfirst($platformCode) }}
                    </span>
                    @if(!empty($search))
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 border border-purple-200 font-semibold text-[11px]">
                            <i class="fa-solid fa-magnifying-glass text-purple-600"></i>
                            Pencarian: "{{ $search }}"
                        </span>
                    @endif
                </div>

            </div>
        </form>
    </div>

    <!-- 8 KPI CARDS GRID -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <!-- 1. Ad Spend -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Biaya Iklan</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(ad spend)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                {{ \App\Services\KpiService::formatRupiah($kpi['spend']) }}
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!empty($prevKpi['spend']) && $prevKpi['spend'] > 0)
                    @php $spChg = $comparison['spend']['change'] ?? 0; @endphp
                    <span class="{{ $spChg <= 0 ? 'text-emerald-600' : 'text-amber-600' }} font-bold">
                        {{ $spChg > 0 ? '+' : '' }}{{ number_format($spChg, 1, ',', '.') }}% {{ $comparison['spend']['label'] }}
                    </span>
                @endif
                @if(!is_null($budgetUtilization))
                    <span class="text-gray-700">Serapan Anggaran: {{ number_format($budgetUtilization, 1, ',', '.') }}%</span>
                @endif
            </div>
        </div>

        <!-- 2. Impressions -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Jumlah Tayangan</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(impressions)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                {{ \App\Services\KpiService::formatNumber($kpi['impressions']) }}
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!empty($prevKpi['impressions']) && $prevKpi['impressions'] > 0)
                    @php $impChg = $comparison['impressions']['change'] ?? 0; @endphp
                    <span class="{{ $impChg >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $impChg > 0 ? '+' : '' }}{{ number_format($impChg, 1, ',', '.') }}%
                    </span>
                @endif
                <span class="text-gray-700">Biaya / 1k Tayang (CPM): Rp {{ number_format($kpi['cpm'], 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- 3. Clicks -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Jumlah Klik</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(clicks / lalu lintas)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                {{ \App\Services\KpiService::formatNumber($kpi['clicks']) }}
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!empty($prevKpi['clicks']) && $prevKpi['clicks'] > 0)
                    @php $clkChg = $comparison['clicks']['change'] ?? 0; @endphp
                    <span class="{{ $clkChg >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $clkChg > 0 ? '+' : '' }}{{ number_format($clkChg, 1, ',', '.') }}%
                    </span>
                @endif
                <span class="text-gray-700 font-medium">{{ \App\Services\KpiService::formatNumber($kpi['orders']) }} Pesanan
                    Selesai</span>
            </div>
        </div>

        <!-- 4. CTR -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Rasio Klik Tayang</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(click-through rate / ctr)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                {{ $kpi['ctr'] }}%
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!empty($prevKpi['ctr']) && $prevKpi['ctr'] > 0)
                    @php $ctrChg = $comparison['ctr']['change'] ?? 0; @endphp
                    <span class="{{ $ctrChg >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $ctrChg > 0 ? '+' : '' }}{{ number_format($ctrChg, 1, ',', '.') }}% {{ $comparison['ctr']['label'] }}
                    </span>
                @else
                    <span class="text-gray-700">{{ \App\Services\KpiService::formatNumber($kpi['clicks']) }} /
                        {{ \App\Services\KpiService::formatNumber($kpi['impressions']) }}</span>
                @endif
            </div>
        </div>

        <!-- 5. CPC -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Biaya per Klik</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(cost per click / cpc)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                Rp {{ number_format($kpi['cpc'], 0, ',', '.') }}
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!is_null($cpcDiff))
                    <span class="{{ $cpcDiff <= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $cpcDiff > 0 ? '+' : '' }}Rp {{ number_format($cpcDiff, 0, ',', '.') }} vs periode lalu
                    </span>
                @endif
            </div>
        </div>

        <!-- 6. CPR -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Biaya per Pesanan</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(cost per result / cpr)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                Rp {{ number_format($kpi['cpr'], 0, ',', '.') }}
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!is_null($cprDiff))
                    <span class="{{ $cprDiff <= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $cprDiff > 0 ? '+' : '' }}Rp {{ number_format($cprDiff, 0, ',', '.') }}
                    </span>
                @endif
                <span class="text-gray-700">Rerata Pesanan:
                    {{ \App\Services\KpiService::formatRupiah($kpi['aov'], true) }}</span>
            </div>
        </div>

        <!-- 7. Conversion Rate -->
        <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs">
            <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Tingkat Konversi</div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(conversion rate / cvr)</div>
            <div class="text-base sm:text-lg font-black text-gray-900">
                {{ $kpi['conversion_rate'] }}%
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between gap-1">
                @if(!is_null($cvrDiff))
                    <span class="{{ $cvrDiff >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $cvrDiff > 0 ? '+' : '' }}{{ number_format($cvrDiff, 2, ',', '.') }}% pt
                    </span>
                @else
                    <span class="text-gray-700">{{ \App\Services\KpiService::formatNumber($kpi['orders']) }} order /
                        {{ \App\Services\KpiService::formatNumber($kpi['clicks']) }} klik</span>
                @endif
            </div>
        </div>

        <!-- 8. Total Revenue & ROAS -->
        <div class="bg-[#FFF1ED] rounded-2xl p-4 border border-red-200/80 shadow-xs">
            <div class="text-[11px] font-bold text-[#741C25] mb-0.5 flex items-center justify-between">
                <span>Total Pendapatan & ROAS</span>
                <span class="text-[10px] bg-red-600 text-white px-1.5 py-0.2 rounded font-black">ROAS
                    {{ $kpi['roas'] }}x</span>
            </div>
            <div class="text-[9px] text-gray-700 font-normal italic lowercase mb-1">(gross revenue & roas)</div>
            <div class="text-base sm:text-lg font-black text-[#741C25]">
                {{ \App\Services\KpiService::formatRupiah($kpi['revenue']) }}
            </div>
            <div class="mt-2 text-[11px] flex items-center justify-between">
                <span class="text-emerald-700 font-bold">Laba Bersih Iklan (net profit)</span>
                <span
                    class="text-gray-600 font-bold">{{ \App\Services\KpiService::formatRupiah($kpi['net_profit'], true) }}</span>
            </div>
        </div>
    </div>

    <!-- CHARTS ROW: Biaya Iklan vs Revenue -->
    <div class="grid grid-cols-1 gap-6">

        <!-- Analisis Biaya Iklan vs Revenue (Weekly Columns) -->
        <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Analisis Biaya Iklan vs Pendapatan</h3>

                </div>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-[#741C25]"></span> Biaya
                        Iklan <span class="text-gray-700">(spend)</span></span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-red-400"></span> Pendapatan
                        Kotor <span class="text-gray-700">(revenue)</span></span>
                </div>
            </div>

            <div class="relative h-64 w-full">
                <canvas id="weeklyBarChart"></canvas>
            </div>
        </div>
    </div>

    <!-- RINCIAN MATERI & KAMPANYE IKLAN (Table matching PDF page 5) -->
    <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Rincian Materi & Kampanye Iklan</h3>
                <div class="text-[9px] text-gray-700 font-normal italic lowercase">(campaign list & creative performance)
                </div>
                <p class="text-xs text-gray-700 mt-0.5">Daftar lengkap materi promosi berbayar yang sedang aktif dan diarsip
                </p>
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
                    <label class="text-xs text-gray-700 font-medium hidden sm:inline">Urutkan:</label>
                    <select name="sort_by" onchange="this.form.submit()"
                        class="bg-gray-50 border border-gray-200 rounded-xl text-xs px-2.5 py-1.5 text-gray-700 font-semibold focus:ring-1 focus:ring-[#741C25]">
                        <option value="roas_desc" {{ $sortBy === 'roas_desc' ? 'selected' : '' }}>ROAS Tertinggi</option>
                        <option value="spend_desc" {{ $sortBy === 'spend_desc' ? 'selected' : '' }}>Biaya Iklan Tertinggi
                        </option>
                        <option value="revenue_desc" {{ $sortBy === 'revenue_desc' ? 'selected' : '' }}>Pendapatan Tertinggi
                        </option>
                        <option value="cpr_asc" {{ $sortBy === 'cpr_asc' ? 'selected' : '' }}>CPR Terendah</option>
                    </select>
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead
                    class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-700 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3">
                            ID Iklan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(ad id)</div>
                        </th>
                        <th class="py-3 px-4">
                            Nama Materi Iklan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(campaign)</div>
                        </th>
                        <th class="py-3 px-3">
                            Saluran
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(platform)</div>
                        </th>
                        <th class="py-3 px-3">
                            Periode
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(date range)</div>
                        </th>
                        <th class="py-3 px-3">
                            Biaya Iklan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(spend idr)</div>
                        </th>
                        <th class="py-3 px-3">
                            Tayangan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(impressions)</div>
                        </th>
                        <th class="py-3 px-3">
                            Jumlah Klik
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(clicks)</div>
                        </th>
                        <th class="py-3 px-3">
                            CTR
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(click rate)</div>
                        </th>
                        <th class="py-3 px-3">
                            CPR
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(cost/result)</div>
                        </th>
                        <th class="py-3 px-3">
                            Pesanan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(orders)</div>
                        </th>
                        <th class="py-3 px-3">
                            Pendapatan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(revenue idr)</div>
                        </th>
                        <th class="py-3 px-3">
                            ROAS
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(efficiency)</div>
                        </th>
                        <th class="py-3 px-3 text-center">
                            Aksi
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(action)</div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($paginatedCampaigns as $c)
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="py-3 px-3 font-mono text-[11px] font-bold text-gray-700">{{ $c->campaign_code }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-900">
                                <div>{{ $c->name }}</div>
                                <div class="text-[10px] text-gray-700 font-normal">{{ $c->product_menu }} &bull;
                                    {{ $c->objective }}
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold"
                                    style="background-color: {{ $c->platform->bg_color ?? '#FFF1ED' }}; color: {{ $c->platform->badge_color ?? '#EE4D2D' }};">
                                    @if(strtolower($c->platform->code ?? '') === 'grabfood')
                                        <span
                                            class="w-5 h-5 rounded overflow-hidden inline-flex items-center justify-center shrink-0 bg-[#00B14F]">
                                            <img src="{{ $c->platform->logo ?? asset('images/logo-grabfood.png') }}" alt="GrabFood"
                                                class="w-4 h-4 object-contain">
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
                            <td class="py-3 px-3 text-[11px] text-gray-700 whitespace-nowrap">
                                @if($c->start_date && $c->end_date)
                                    {{ $c->start_date->format('d M') }} - {{ $c->end_date->format('d M Y') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 font-medium">{{ \App\Services\KpiService::formatRupiah($c->period_spend) }}
                            </td>
                            <td class="py-3 px-3">{{ \App\Services\KpiService::formatNumber($c->period_impressions) }}</td>
                            <td class="py-3 px-3">{{ \App\Services\KpiService::formatNumber($c->period_clicks) }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $c->period_ctr }}%</td>
                            <td class="py-3 px-3">Rp {{ number_format($c->period_cpr, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 font-medium">{{ \App\Services\KpiService::formatNumber($c->period_orders) }}
                            </td>
                            <td class="py-3 px-3 font-bold text-gray-900">
                                {{ \App\Services\KpiService::formatRupiah($c->period_revenue) }}
                            </td>
                            <td
                                class="py-3 px-3 font-black text-sm {{ $c->period_roas >= 4.5 ? 'text-emerald-600' : ($c->period_roas >= 4.0 ? 'text-blue-600' : 'text-amber-600') }}">
                                {{ $c->period_roas }}x
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if(auth()->user()?->isAdmin())
                                    <a href="{{ route('ad-data.edit', $c->id) }}"
                                        class="p-1.5 text-gray-700 hover:text-[#741C25] rounded-lg">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                @else
                                    <span class="text-gray-700 text-[11px]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="py-8 text-center text-gray-700">Tidak ada kampanye ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-gray-100 flex items-center justify-between text-xs">
            <div class="text-gray-700">
                Menampilkan {{ $paginatedCampaigns->firstItem() ?? 0 }} - {{ $paginatedCampaigns->lastItem() ?? 0 }} dari
                {{ $paginatedCampaigns->total() }} materi iklan aktif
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
                                label: function (ctx) {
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
                                callback: function (val) { return 'Rp ' + (val / 1000000).toFixed(0) + 'jt'; }
                            }
                        }
                    }
                }
            });
        });
    </script>
@endpush