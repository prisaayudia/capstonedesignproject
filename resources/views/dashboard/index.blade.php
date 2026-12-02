@extends('layouts.app')

@section('title', 'Dasbor Utama')
@section('header-title', 'Ringkasan Performa Iklan Pasta Nafisa')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Ringkasan Utama</span>
@endsection

@section('header-actions')
    <a href="{{ route('analytics.index') }}" 
       class="px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-[#741C25] rounded-xl text-xs font-bold shadow-xs flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-chart-line text-[#741C25]"></i>
        <span>Buka Analisis Iklan</span>
        <i class="fa-solid fa-arrow-right text-[10px] text-gray-400"></i>
    </a>
@endsection

@section('content')
<!-- STATUS HEADER KESELURUHAN (ALL-TIME) -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 gap-2">
    <div class="flex items-center gap-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FFF6F6] text-[#741C25] border border-[#F2E4E4] font-bold text-xs shadow-2xs">
            <i class="fa-solid fa-chart-pie"></i>
            {{ $range['label'] }}
        </span>
        <span class="text-xs text-gray-400 hidden sm:inline">&bull;</span>
        <span class="text-xs text-gray-500 font-medium">
            Akumulasi seluruh saluran (GoFood, GrabFood, ShopeeFood)
        </span>
    </div>
    <div class="text-[11px] text-gray-400 italic">
        Data tersinkronisasi otomatis dari seluruh riwayat kampanye
    </div>
</div>
<!-- 6 KPI CARDS GRID -->
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
    <!-- 1. Advertising Spend -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs relative overflow-hidden group hover:border-[#741C25]/30 transition-all">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Biaya Iklan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(advertising spend)</div>
        <div class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
            {{ \App\Services\KpiService::formatRupiah($kpi['spend']) }}
        </div>
        @php
            $diffSpend = $comparison['spend'] ?? null;
        @endphp
        @if($diffSpend)
            <div class="mt-2 flex items-center gap-1 text-[11px] font-medium {{ $diffSpend['change'] > 0 ? 'text-amber-600' : ($diffSpend['change'] < 0 ? 'text-emerald-600' : 'text-gray-500') }}">
                <i class="fa-solid {{ $diffSpend['change'] > 0 ? 'fa-arrow-trend-up' : ($diffSpend['change'] < 0 ? 'fa-arrow-trend-down' : 'fa-minus') }}"></i>
                <span>{{ $diffSpend['change'] > 0 ? '+' : '' }}{{ number_format($diffSpend['change'], 1, ',', '.') }}%</span>
                <span class="text-gray-400 font-normal text-[10px]">{{ $diffSpend['label'] }}</span>
            </div>
        @endif
        <div class="absolute top-3 right-3 text-gray-300 group-hover:text-[#741C25]/20 transition-colors">
            <i class="fa-solid fa-wallet text-sm"></i>
        </div>
    </div>

    <!-- 2. Total Revenue -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs relative overflow-hidden group hover:border-[#741C25]/30 transition-all">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Total Pendapatan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(gross revenue / omzet)</div>
        <div class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
            {{ \App\Services\KpiService::formatRupiah($kpi['revenue']) }}
        </div>
        @php
            $diffRev = $comparison['revenue'] ?? null;
        @endphp
        @if($diffRev)
            <div class="mt-2 flex items-center gap-1 text-[11px] font-medium {{ $diffRev['change'] > 0 ? 'text-emerald-600' : ($diffRev['change'] < 0 ? 'text-rose-600' : 'text-gray-500') }}">
                <i class="fa-solid {{ $diffRev['change'] > 0 ? 'fa-arrow-trend-up' : ($diffRev['change'] < 0 ? 'fa-arrow-trend-down' : 'fa-minus') }}"></i>
                <span>{{ $diffRev['change'] > 0 ? '+' : '' }}{{ number_format($diffRev['change'], 1, ',', '.') }}%</span>
                <span class="text-gray-400 font-normal text-[10px]">{{ $diffRev['label'] }}</span>
            </div>
        @endif
        <div class="absolute top-3 right-3 text-gray-300 group-hover:text-emerald-500/20 transition-colors">
            <i class="fa-solid fa-sack-dollar text-sm"></i>
        </div>
    </div>

    <!-- 3. Total Impressions -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs relative overflow-hidden group hover:border-[#741C25]/30 transition-all">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Total Tayangan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(total impressions)</div>
        <div class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
            {{ \App\Services\KpiService::formatNumber($kpi['impressions']) }}
        </div>
        @php
            $diffImp = $comparison['impressions'] ?? null;
        @endphp
        @if($diffImp)
            <div class="mt-2 flex items-center gap-1 text-[11px] font-medium {{ $diffImp['change'] > 0 ? 'text-emerald-600' : ($diffImp['change'] < 0 ? 'text-rose-600' : 'text-gray-500') }}">
                <i class="fa-solid {{ $diffImp['change'] > 0 ? 'fa-arrow-trend-up' : ($diffImp['change'] < 0 ? 'fa-arrow-trend-down' : 'fa-minus') }}"></i>
                <span>{{ $diffImp['change'] > 0 ? '+' : '' }}{{ number_format($diffImp['change'], 1, ',', '.') }}%</span>
                <span class="text-gray-400 font-normal text-[10px]">{{ $diffImp['label'] }}</span>
            </div>
        @endif
        <div class="absolute top-3 right-3 text-gray-300 group-hover:text-blue-500/20 transition-colors">
            <i class="fa-regular fa-eye text-sm"></i>
        </div>
    </div>

    <!-- 4. Total Clicks -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs relative overflow-hidden group hover:border-[#741C25]/30 transition-all">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Total Klik</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(total clicks)</div>
        <div class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
            {{ \App\Services\KpiService::formatNumber($kpi['clicks']) }}
        </div>
        @php
            $diffClicks = $comparison['clicks'] ?? null;
        @endphp
        <div class="mt-2 flex items-center gap-1 text-[11px] font-medium text-gray-600">
            <span class="font-bold text-[#741C25]">CTR {{ $kpi['ctr'] }}%</span>
            @if($diffClicks)
                @if($diffClicks['change'] > 0)
                    <span class="text-emerald-600 text-[10px] bg-emerald-50 px-1 py-0.5 rounded font-bold">+{{ number_format($diffClicks['change'], 1, ',', '.') }}%</span>
                @elseif($diffClicks['change'] < 0)
                    <span class="text-rose-600 text-[10px] bg-rose-50 px-1 py-0.5 rounded font-bold">{{ number_format($diffClicks['change'], 1, ',', '.') }}%</span>
                @else
                    <span class="text-gray-600 text-[10px] bg-gray-50 px-1 py-0.5 rounded font-bold">Stabil</span>
                @endif
            @endif
        </div>
        <div class="absolute top-3 right-3 text-gray-300 group-hover:text-amber-500/20 transition-colors">
            <i class="fa-solid fa-arrow-pointer text-sm"></i>
        </div>
    </div>

    <!-- 5. Total Orders -->
    <div class="bg-white rounded-2xl p-4 border border-[#F2E4E4] shadow-xs relative overflow-hidden group hover:border-[#741C25]/30 transition-all">
        <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-0.5">Total Pesanan</div>
        <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(total orders)</div>
        <div class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">
            {{ \App\Services\KpiService::formatNumber($kpi['orders']) }} <span class="text-xs font-normal text-gray-500">porsi</span>
        </div>
        @php
            $diffOrders = $comparison['orders'] ?? null;
        @endphp
        @if($diffOrders)
            <div class="mt-2 flex items-center gap-1 text-[11px] font-medium {{ $diffOrders['change'] > 0 ? 'text-emerald-600' : ($diffOrders['change'] < 0 ? 'text-rose-600' : 'text-gray-500') }}">
                <i class="fa-solid {{ $diffOrders['change'] > 0 ? 'fa-arrow-trend-up' : ($diffOrders['change'] < 0 ? 'fa-arrow-trend-down' : 'fa-minus') }}"></i>
                <span>{{ $diffOrders['change'] > 0 ? '+' : '' }}{{ number_format($diffOrders['change'], 1, ',', '.') }}%</span>
                <span class="text-gray-400 font-normal text-[10px]">{{ $diffOrders['label'] }}</span>
            </div>
        @endif
        <div class="absolute top-3 right-3 text-gray-300 group-hover:text-purple-500/20 transition-colors">
            <i class="fa-solid fa-bag-shopping text-sm"></i>
        </div>
    </div>

    <!-- 6. Average ROAS -->
    <div class="bg-[#FFF1ED] rounded-2xl p-4 border border-red-200/60 shadow-xs relative overflow-hidden group hover:border-[#741C25] transition-all">
        <div class="text-[11px] font-bold text-[#741C25] uppercase tracking-wider mb-0.5">Rata-Rata ROAS</div>
        <div class="text-[9px] text-red-400 font-normal italic lowercase mb-1">(return on ad spend)</div>
        <div class="text-lg sm:text-xl font-black text-[#741C25] tracking-tight">
            {{ $kpi['roas'] }}x
        </div>
        @php
            $diffRoas = $comparison['roas'] ?? null;
            $roasStatus = $kpi['roas'] >= 4.0 ? 'Sangat Efektif' : ($kpi['roas'] >= 3.0 ? 'Efektif' : ($kpi['roas'] > 0 ? 'Perlu Optimasi' : 'Belum Ada Data'));
            $roasBadgeClass = $kpi['roas'] >= 4.0 ? 'text-emerald-700 bg-emerald-100/70' : ($kpi['roas'] >= 3.0 ? 'text-blue-700 bg-blue-100/70' : 'text-amber-700 bg-amber-100/70');
        @endphp
        <div class="mt-2 flex items-center justify-between text-[11px]">
            <span class="{{ $roasBadgeClass }} font-bold px-1.5 py-0.5 rounded text-[10px]">{{ $roasStatus }}</span>
            @if($diffRoas && $diffRoas['change'] != 0)
                <span class="text-[10px] font-semibold {{ $diffRoas['change'] > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                    {{ $diffRoas['change'] > 0 ? '+' : '' }}{{ number_format($diffRoas['change'], 1, ',', '.') }}%
                </span>
            @else
                <span class="text-gray-500 text-[10px]">Target: 3.50x</span>
            @endif
        </div>
        <div class="absolute top-3 right-3 text-[#741C25]/30">
            <i class="fa-solid fa-bullseye text-sm"></i>
        </div>
    </div>
</div>

<!-- CHARTS ROW: Daily Performance Trend (Left) & Platform Performance (Right) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Perbandingan Biaya & Pendapatan Iklan per Platform (Sumbu X: 3 Platform, Sumbu Y: Biaya & Pendapatan) -->
    <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Perbandingan Biaya Iklan & Pendapatan per Platform</h3>
                    <span class="text-[10px] font-bold text-[#741C25] bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">3 Platform Utama</span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">Sumbu X: Platform (GoFood, GrabFood, ShopeeFood) &bull; Sumbu Y: Nominal Rupiah (Biaya Iklan vs Pendapatan)</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold">
                <span class="flex items-center gap-1.5 text-[#741C25]">
                    <span class="w-3 h-3 rounded bg-[#741C25]"></span> Biaya Iklan
                </span>
                <span class="flex items-center gap-1.5 text-[#10B981]">
                    <span class="w-3 h-3 rounded bg-[#10B981]"></span> Pendapatan Iklan
                </span>
            </div>
        </div>

        <!-- Canvas -->
        <div class="relative h-72 w-full">
            <canvas id="dailyTrendChart"></canvas>
        </div>

        <!-- Callout Penjelasan Sumbu X Platform & Sumbu Y Rupiah -->
        <div class="mt-4 p-3 bg-red-50/70 rounded-xl border border-red-100 flex items-start gap-3 text-xs">
            <i class="fa-solid fa-chart-column text-[#741C25] mt-0.5 text-sm"></i>
            <div class="text-gray-700 leading-relaxed">
                <strong>Format Diagram Batang Bersisian:</strong> Sumbu X mewakili <strong>3 platform utama</strong> (GoFood, GrabFood, dan ShopeeFood), sedangkan Sumbu Y memetakan <strong>nominal biaya iklan</strong> yang dikeluarkan berdampingan langsung dengan <strong>hasil pendapatan iklan</strong> yang diperoleh.
            </div>
        </div>
    </div>

    <!-- Performa Platform (Distribusi Alokasi Modal & Detail) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Performa Platform Iklan</h3>
                    <p class="text-xs text-gray-500">Porsi Biaya Iklan & Efisiensi Kanal</p>
                </div>
                <span class="text-xs font-bold text-gray-400">100% ({{ \App\Services\KpiService::formatRupiah($kpi['spend']) }})</span>
            </div>

            <!-- Platform Share Progress Bar -->
            <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden flex mb-4 shadow-inner">
                <div class="bg-[#EE4D2D] h-full" style="width: {{ $platformSummary['shopeefood']['spend_share'] ?? 45 }}%" title="ShopeeFood: {{ $platformSummary['shopeefood']['spend_share'] ?? 45 }}%"></div>
                <div class="bg-[#00AA13] h-full" style="width: {{ $platformSummary['gofood']['spend_share'] ?? 35 }}%" title="GoFood: {{ $platformSummary['gofood']['spend_share'] ?? 35 }}%"></div>
                <div class="bg-[#00B14F] h-full" style="width: {{ $platformSummary['grabfood']['spend_share'] ?? 20 }}%" title="GrabFood: {{ $platformSummary['grabfood']['spend_share'] ?? 20 }}%"></div>
            </div>

            <!-- Platform Mini Cards -->
            <div class="space-y-3">
                <!-- ShopeeFood -->
                <div class="p-3 bg-orange-50/50 rounded-xl border border-orange-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white overflow-hidden shrink-0 shadow-sm">
                            <img src="{{ asset('images/logo-shopeefood.jpeg') }}" alt="ShopeeFood" class="w-full h-full object-cover">
                        </div>
                        <div>
                            <div class="text-xs font-bold text-gray-900">ShopeeFood</div>
                            <div class="text-[11px] text-gray-500">Biaya: {{ \App\Services\KpiService::formatRupiah($platformSummary['shopeefood']['spend'] ?? 0, true) }}</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-extrabold text-[#EE4D2D]">ROAS {{ $platformSummary['shopeefood']['roas'] ?? 0 }}x</div>
                        <div class="text-[10px] text-gray-500">Omzet: {{ \App\Services\KpiService::formatRupiah($platformSummary['shopeefood']['revenue'] ?? 0, true) }}</div>
                    </div>
                </div>

                <!-- GoFood -->
                <div class="p-3 bg-emerald-50/50 rounded-xl border border-emerald-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl overflow-hidden shrink-0 shadow-sm">
                            <img src="{{ asset('images/logo-gofood.jpeg') }}" alt="GoFood" class="w-full h-full object-cover">
                        </div>
                        <div>
                            <div class="text-xs font-bold text-gray-900">GoFood</div>
                            <div class="text-[11px] text-gray-500">Biaya: {{ \App\Services\KpiService::formatRupiah($platformSummary['gofood']['spend'] ?? 0, true) }}</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-extrabold text-[#00AA13]">ROAS {{ $platformSummary['gofood']['roas'] ?? 0 }}x</div>
                        <div class="text-[10px] text-gray-500">Omzet: {{ \App\Services\KpiService::formatRupiah($platformSummary['gofood']['revenue'] ?? 0, true) }}</div>
                    </div>
                </div>

                <!-- GrabFood -->
                <div class="p-3 bg-teal-50/50 rounded-xl border border-teal-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl overflow-hidden shrink-0 shadow-sm bg-[#00B14F] flex items-center justify-center">
                            <img src="{{ asset('images/logo-grabfood.png') }}" alt="GrabFood" class="w-8 h-8 object-contain">
                        </div>
                        <div>
                            <div class="text-xs font-bold text-gray-900">GrabFood</div>
                            <div class="text-[11px] text-gray-500">Biaya: {{ \App\Services\KpiService::formatRupiah($platformSummary['grabfood']['spend'] ?? 0, true) }}</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-extrabold text-[#00B14F]">ROAS {{ $platformSummary['grabfood']['roas'] ?? 0 }}x</div>
                        <div class="text-[10px] text-gray-500">Omzet: {{ \App\Services\KpiService::formatRupiah($platformSummary['grabfood']['revenue'] ?? 0, true) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-t border-gray-100 text-center">
            <a href="{{ route('platform-comparison.index') }}" class="text-xs font-bold text-[#741C25] hover:text-[#58141B] inline-flex items-center gap-1.5">
                <span>Lihat Perbandingan Platform Lengkap</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>
</div>

<!-- INSIGHT CERDAS & REKOMENDASI PASTA NAFISA (3 Cards) -->
<div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-base font-bold text-gray-900 tracking-tight">Rekomendasi Strategis Periklanan</h3>
            <p class="text-xs text-gray-500">Deteksi performa dan peluang peningkatan penjualan Pasta Nafisa</p>
        </div>
        <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
            Optimalisasi Aktif
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Card 1 -->
        <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="font-bold text-emerald-800 flex items-center gap-1">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i> KANAL PALING EFISIEN
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-orange-700 bg-orange-100 px-2 py-0.5 rounded-full border border-orange-200">
                        <span class="w-4 h-4 rounded overflow-hidden inline-block shrink-0"><img src="{{ asset('images/logo-shopeefood.jpeg') }}" alt="ShopeeFood" class="w-full h-full object-cover"></span>
                        <span>ShopeeFood</span>
                    </span>
                </div>
                <h4 class="text-xs font-bold text-gray-900 mb-1">ROAS Unggul di Jam Sore - Malam</h4>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    ShopeeFood mencatatkan efisiensi biaya tertinggi dengan pesanan stabil pada jam makan malam. Pertahankan dan pertimbangkan peningkatan anggaran sebesar 10-15%.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-emerald-200/60 flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-700">Rekomendasi Skala Alokasi</span>
                <a href="{{ route('ad-data.create') }}" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold transition-colors">
                    Tambah Iklan
                </a>
            </div>
        </div>

        <!-- Card 2 -->
        <div class="p-4 rounded-xl border border-teal-200 bg-teal-50/40 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="font-bold text-teal-800 flex items-center gap-1">
                        <i class="fa-solid fa-triangle-exclamation text-teal-600"></i> KONTROL BIAYA PER PESANAN
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-teal-800 bg-teal-100 px-2 py-0.5 rounded-full border border-teal-200">
                        <span class="bg-[#00B14F] px-1 rounded"><img src="{{ asset('images/logo-grabfood.png') }}" alt="GrabFood" class="h-2.5 w-auto object-contain"></span>
                        <span>GrabFood</span>
                    </span>
                </div>
                <h4 class="text-xs font-bold text-gray-900 mb-1">Optimalkan Radius & Jam Tayang</h4>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    Perhatikan efisiensi biaya per pesanan (CPR) agar tetap terjaga di bawah ambang batas wajar. Sesuaikan jam promosi aktif saat lonjakan pesanan makan siang.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-teal-200/60 flex items-center justify-between">
                <span class="text-xs font-bold text-teal-700">Audit Klaster Iklan</span>
                <a href="{{ route('clustering.index') }}" class="px-2.5 py-1 bg-teal-700 hover:bg-teal-800 text-white rounded-lg text-xs font-bold transition-colors">
                    Lihat Klasterisasi
                </a>
            </div>
        </div>

        <!-- Card 3: Tren Menu Favorit Konsumen -->
        <div class="p-4 rounded-xl border border-red-200 bg-red-50/40 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="font-bold text-[#741C25] flex items-center gap-1">
                        <i class="fa-solid fa-utensils text-[#741C25]"></i> TREN MENU FAVORIT
                    </span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-red-700 bg-red-100 px-2 py-0.5 rounded-full border border-red-200">
                        <span class="w-4 h-4 rounded overflow-hidden inline-block shrink-0"><img src="{{ asset('images/logo-gofood.jpeg') }}" alt="" class="w-full h-full object-cover"></span>
                        <span class="w-4 h-4 rounded overflow-hidden inline-block shrink-0"><img src="{{ asset('images/logo-shopeefood.jpeg') }}" alt="" class="w-full h-full object-cover"></span>
                        <span>Multi-Kanal</span>
                    </span>
                </div>
                <h4 class="text-xs font-bold text-gray-900 mb-1">Menu "Pasta Mentai" Konversi Tertinggi</h4>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    Pesanan menu Pasta Mentai mencatatkan konversi tertinggi di GoFood & ShopeeFood. Buat variasi bundling atau tingkatkan alokasi belanja iklan untuk menu ini.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-red-200/60 flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-700">+42% Order Momentum</span>
                <a href="{{ route('ad-data.create') }}" class="px-2.5 py-1 bg-[#741C25] hover:bg-[#58141B] text-white rounded-lg text-xs font-bold transition-colors">
                    Buat Iklan Baru
                </a>
            </div>
        </div>
    </div>
</div>

<!-- KAMPANYE AKTIF BERKINERJA TERBAIK (Table) -->
<div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-gray-900 tracking-tight">Kampanye Aktif Berkinerja Terbaik</h3>
            <p class="text-xs text-gray-500">Daftar kampanye iklan promosi dengan konversi pesanan dan ROAS tertinggi</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('ad-data.index') }}" class="text-xs font-semibold text-[#741C25] hover:underline flex items-center gap-1">
                <span>Lihat Seluruh Data Iklan ({{ \App\Models\Campaign::count() }})</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                <tr>
                    <th class="py-3 px-4">
                        Nama Kampanye
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(campaign name)</div>
                    </th>
                    <th class="py-3 px-4">
                        Platform
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(channel)</div>
                    </th>
                    <th class="py-3 px-4">
                        Biaya Iklan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(ad spend)</div>
                    </th>
                    <th class="py-3 px-4">
                        Pendapatan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(revenue)</div>
                    </th>
                    <th class="py-3 px-4">
                        Pesanan
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(orders)</div>
                    </th>
                    <th class="py-3 px-4">
                        Imbal Hasil
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(roas)</div>
                    </th>
                    <th class="py-3 px-4 text-center">
                        Status
                        <div class="text-[9px] text-gray-400 font-normal italic lowercase">(state)</div>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                @forelse($topCampaigns as $c)
                <tr class="hover:bg-red-50/30 transition-colors">
                    <td class="py-3.5 px-4 font-semibold text-gray-900">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                            <div>
                                <div>{{ $c->name }}</div>
                                <div class="text-[10px] text-gray-400 font-normal">{{ $c->product_menu }} &bull; {{ $c->target_audience }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold" 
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
                    <td class="py-3.5 px-4 font-medium">{{ \App\Services\KpiService::formatRupiah($c->period_spend) }}</td>
                    <td class="py-3.5 px-4 font-bold text-gray-900">{{ \App\Services\KpiService::formatRupiah($c->period_revenue) }}</td>
                    <td class="py-3.5 px-4 font-medium">{{ \App\Services\KpiService::formatNumber($c->period_orders) }} pesanan</td>
                    <td class="py-3.5 px-4">
                        <span class="font-black text-sm {{ $c->period_roas >= 4.5 ? 'text-emerald-600' : ($c->period_roas >= 4.0 ? 'text-blue-600' : 'text-amber-600') }}">
                            {{ $c->period_roas }}x
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-center">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            Aktif
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-8 text-center text-gray-400">
                        Tidak ada data kampanye pada rentang periode ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('dailyTrendChart').getContext('2d');
        
        const labels = @json($chartPlatformNames ?? ['GoFood', 'GrabFood', 'ShopeeFood']);
        const spendData = @json($chartPlatformSpend ?? []);
        const revenueData = @json($chartPlatformRevenue ?? []);
        const roasData = @json($chartPlatformRoas ?? []);
        const profitData = @json($chartPlatformProfit ?? []);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Biaya Iklan (Spend)',
                        data: spendData,
                        backgroundColor: '#741C25',
                        hoverBackgroundColor: '#58141B',
                        borderRadius: 6,
                        borderSkipped: false,
                        barPercentage: 0.6,
                        categoryPercentage: 0.55,
                    },
                    {
                        label: 'Pendapatan dari Iklan (Revenue)',
                        data: revenueData,
                        backgroundColor: '#10B981',
                        hoverBackgroundColor: '#059669',
                        borderRadius: 6,
                        borderSkipped: false,
                        barPercentage: 0.6,
                        categoryPercentage: 0.55,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            boxWidth: 14,
                            boxHeight: 14,
                            borderRadius: 3,
                            usePointStyle: false,
                            font: { size: 11, weight: 'bold' },
                            padding: 12,
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.95)',
                        padding: 12,
                        cornerRadius: 8,
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 11 },
                        callbacks: {
                            title: function (items) {
                                return 'Platform: ' + items[0].label;
                            },
                            label: function (context) {
                                return ' ' + context.dataset.label + ': Rp ' + Number(context.raw).toLocaleString('id-ID');
                            },
                            afterBody: function (contexts) {
                                const idx = contexts[0].dataIndex;
                                const spend = Number(spendData[idx] || 0);
                                const revenue = Number(revenueData[idx] || 0);
                                const roas = roasData[idx] || (spend > 0 ? (revenue / spend).toFixed(2) : '0.00');
                                const profit = revenue - spend;
                                
                                return [
                                    '────────────────────────',
                                    ' Laba Kotor Iklan: ' + (profit >= 0 ? '+' : '') + 'Rp ' + profit.toLocaleString('id-ID'),
                                    ' Efisiensi ROAS: ' + Number(roas).toFixed(2) + 'x'
                                ];
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 12, weight: 'bold' } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F3E8E8' },
                        title: {
                            display: true,
                            text: 'Nominal Rupiah (Rp)',
                            font: { size: 11, weight: 'bold' },
                            color: '#741C25'
                        },
                        ticks: {
                            callback: function (value) {
                                if (value >= 1000000) {
                                    return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                                } else if (value >= 1000) {
                                    return 'Rp ' + (value / 1000).toFixed(0) + 'rb';
                                }
                                return 'Rp ' + value;
                            },
                            font: { size: 10 }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
