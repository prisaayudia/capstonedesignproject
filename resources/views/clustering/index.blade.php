@extends('layouts.app')

@section('title', 'Rekomendasi & Klasterisasi Iklan')
@section('header-title', 'Rekomendasi Cerdas & Klasterisasi Kampanye')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Rekomendasi</span>
@endsection

@section('header-actions')
    <div class="flex items-center gap-2">
        @if($latestResult)
            <a href="{{ route('clustering.export') }}"
                class="px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5 transition-colors">
                <i class="fa-solid fa-file-csv text-emerald-600"></i>
                <span>Ekspor CSV</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
    <!-- TOP HEADER BANNER -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-2 mb-1.5 text-xs">
                    <span
                        class="px-2.5 py-0.5 rounded-full font-bold bg-[#741C25] text-white text-[10px] uppercase tracking-wider flex items-center gap-1">
                        <i class="fa-solid fa-layer-group"></i> Arsitektur 3 Lapisan
                    </span>
                    <span class="text-gray-700">&bull;</span>
                    <span class="text-gray-600 font-semibold">KPI &amp; Aturan + K-Means + Narasi</span>
                    @if($businessParam)
                        <span class="text-gray-700">&bull;</span>
                        <span class="text-[11px] text-gray-700">
                            Komisi {{ number_format($businessParam->commission_rate * 100, 0) }}% &bull;
                            HPP {{ number_format($businessParam->hpp_rate * 100, 0) }}% &bull;
                            ROAS Impas: <strong
                                class="text-[#741C25]">{{ number_format($businessParam->roas_breakeven, 2) }}x</strong>
                        </span>
                    @endif
                </div>
                <h2 class="text-lg sm:text-xl font-extrabold text-gray-900 tracking-tight">Klasterisasi Kampanye Iklan K-Means &amp; Mesin Rekomendasi</h2>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="px-3.5 py-2.5 bg-red-50/70 rounded-xl border border-red-100 text-center">
                    <div class="text-[10px] text-gray-700 font-bold uppercase">Skor Kesehatan Rata-rata</div>
                    <div class="text-xl font-black text-[#741C25]">{{ $avgHealthScore }}<span
                            class="text-xs font-semibold text-gray-700">/100</span></div>
                </div>
                <div class="px-3.5 py-2.5 bg-gray-50 rounded-xl border border-gray-200 text-center">
                    <div class="text-[10px] text-gray-700 font-bold uppercase">Platform Aktif</div>
                    <div class="text-xl font-black text-gray-900">{{ $recommendations->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. BILAH FILTER & TOMBOL HITUNG ULANG -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#F2E4E4] shadow-xs">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
            <!-- Form Filter Tampilan -->
            <form method="GET" action="{{ route('clustering.index') }}"
                class="lg:col-span-9 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-regular fa-calendar text-[#741C25] mr-1"></i> Periode Data
                    </label>
                    <select name="period"
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                        <option value="all" {{ $preset === 'all' ? 'selected' : '' }}>Semua Periode (All-Time)</option>
                        <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
                        <option value="last_month" {{ $preset === 'last_month' ? 'selected' : '' }}>Bulan Lalu</option>
                        <option value="30d" {{ $preset === '30d' ? 'selected' : '' }}>30 Hari Terakhir</option>
                        <option value="7d" {{ $preset === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-store text-[#741C25] mr-1"></i> Platform
                    </label>
                    <select name="platform"
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                        <option value="all" {{ $platformCode === 'all' ? 'selected' : '' }}>Semua Platform</option>
                        @foreach($platforms as $p)
                            <option value="{{ $p->code }}" {{ $platformCode === $p->code ? 'selected' : '' }}>{{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-magnifying-glass text-[#741C25] mr-1"></i> Cari Kampanye
                    </label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama / kode..."
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                </div>

                <div class="lg:col-span-2 flex gap-1.5">
                    <button type="submit"
                        class="w-full px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-xl text-xs font-bold transition-colors cursor-pointer">
                        Filter
                    </button>
                </div>
            </form>

            <!-- Form Hitung Ulang -->
            <form method="POST" action="{{ route('clustering.run') }}" class="lg:col-span-3 flex items-end gap-2">
                @csrf
                <input type="hidden" name="period" value="{{ $preset }}">
                <input type="hidden" name="platform" value="{{ $platformCode }}">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">Klaster
                        (K)</label>
                    <select name="k"
                        class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25]">
                        <option value="0" {{ (int) $k === 0 ? 'selected' : '' }}>Otomatis (Silhouette)</option>
                        <option value="2" {{ (int) $k === 2 ? 'selected' : '' }}>K = 2</option>
                        <option value="3" {{ (int) $k === 3 ? 'selected' : '' }}>K = 3</option>
                        <option value="4" {{ (int) $k === 4 ? 'selected' : '' }}>K = 4</option>
                        <option value="5" {{ (int) $k === 5 ? 'selected' : '' }}>K = 5</option>
                    </select>
                </div>
                <button type="submit"
                    class="px-4 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Hitung Ulang</span>
                </button>
            </form>
        </div>
    </div>

    @if(!$latestResult && $recommendations->isEmpty())
        <div class="bg-white rounded-2xl p-10 border border-[#F2E4E4] text-center shadow-xs">
            <div class="w-16 h-16 bg-red-50 text-[#741C25] rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <h3 class="text-base font-bold text-gray-900 mb-1">Belum ada hasil klasterisasi &amp; rekomendasi</h3>
            <p class="text-xs text-gray-700 max-w-md mx-auto mb-4">
                Tambahkan minimal 2 data kampanye iklan pada menu Data Iklan, lalu klik tombol <strong>Hitung Ulang</strong>
                untuk menjalankan mesin KPI, K-Means, dan aturan keputusan.
            </p>
            <a href="{{ route('ad-data.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2 bg-[#741C25] text-white rounded-xl text-xs font-bold">
                <i class="fa-solid fa-plus"></i> Tambah Data Iklan
            </a>
        </div>
    @else

        <!-- 2. KARTU RINGKASAN STATUS REKOMENDASI -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @php
                $summaryCards = [
                    ['label' => 'Skala', 'count' => $statusCounts['Skala'] ?? 0, 'bg' => 'bg-emerald-50/70', 'border' => 'border-emerald-200', 'text' => 'text-emerald-700', 'icon' => 'fa-arrow-trend-up'],
                    ['label' => 'Pertahankan', 'count' => $statusCounts['Pertahankan'] ?? 0, 'bg' => 'bg-blue-50/70', 'border' => 'border-blue-200', 'text' => 'text-blue-700', 'icon' => 'fa-shield-halved'],
                    ['label' => 'Optimasi', 'count' => $statusCounts['Optimasi'] ?? 0, 'bg' => 'bg-amber-50/70', 'border' => 'border-amber-200', 'text' => 'text-amber-700', 'icon' => 'fa-sliders'],
                    ['label' => 'Evaluasi', 'count' => $statusCounts['Evaluasi'] ?? 0, 'bg' => 'bg-orange-50/70', 'border' => 'border-orange-200', 'text' => 'text-orange-700', 'icon' => 'fa-triangle-exclamation'],
                    ['label' => 'Hentikan', 'count' => $statusCounts['Hentikan'] ?? 0, 'bg' => 'bg-rose-50/70', 'border' => 'border-rose-200', 'text' => 'text-rose-700', 'icon' => 'fa-ban'],
                    ['label' => 'Data Belum Cukup', 'count' => $statusCounts['Data Belum Cukup'] ?? 0, 'bg' => 'bg-gray-50', 'border' => 'border-gray-200', 'text' => 'text-gray-600', 'icon' => 'fa-circle-info'],
                ];
            @endphp
            @foreach($summaryCards as $sc)
                <div
                    class="{{ $sc['bg'] }} rounded-2xl p-3.5 border {{ $sc['border'] }} shadow-xs flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold {{ $sc['text'] }} uppercase tracking-wider">{{ $sc['label'] }}</div>
                        <div class="text-xl font-black text-gray-900 mt-0.5">{{ $sc['count'] }}</div>
                    </div>
                    <i class="fa-solid {{ $sc['icon'] }} {{ $sc['text'] }} text-lg opacity-90"></i>
                </div>
            @endforeach
        </div>

        <!-- 3. DAFTAR REKOMENDASI BERBASIS PRIORITAS -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Daftar Rekomendasi Per Platform (Berdasarkan
                        Data Iklan)</h3>
                    <p class="text-xs text-gray-700">Diurutkan dari prioritas tertinggi dan skor kesehatan platform (0–100)</p>
                </div>
                <span class="text-[11px] text-gray-700">
                    Periode aktif: <strong>{{ $range['label'] }}</strong>
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($recommendations as $rec)
                    @php
                        $ev = $rec->kpi_evidence ?? [];
                        $statusStyles = [
                            'Skala' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'Pertahankan' => 'bg-blue-100 text-blue-800 border-blue-200',
                            'Optimasi' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'Evaluasi' => 'bg-orange-100 text-orange-800 border-orange-200',
                            'Hentikan' => 'bg-rose-100 text-rose-800 border-rose-200',
                            'Data Belum Cukup' => 'bg-gray-100 text-gray-700 border-gray-200',
                        ];
                        $priorityStyles = [
                            'Tinggi' => 'bg-red-50 text-red-700 border-red-200',
                            'Sedang' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'Rendah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'Info' => 'bg-gray-100 text-gray-600 border-gray-200',
                        ];
                        $scoreColor = $rec->health_score >= 70 ? 'text-emerald-600' : ($rec->health_score >= 45 ? 'text-amber-600' : 'text-rose-600');
                    @endphp

                    <div
                        class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between gap-4 hover:border-[#741C25]/40 transition-all">
                        <div>
                            <!-- Header: Campaign, Platform, Status, Score -->
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $statusStyles[$rec->status] ?? 'bg-gray-100 text-gray-700' }}">
                                            {{ $rec->status }}
                                        </span>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $priorityStyles[$rec->priority] ?? 'bg-gray-100 text-gray-600' }}">
                                            Prioritas: {{ $rec->priority }}
                                        </span>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                            Klaster: {{ $rec->cluster_name ?? '-' }}
                                        </span>
                                        @if(!empty($ev['is_anomaly']))
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white"
                                                title="Terdeteksi lonjakan spend/ROAS tidak biasa (Z-score > 2)">
                                                <i class="fa-solid fa-bolt"></i> Anomali
                                            </span>
                                        @endif
                                    </div>
                                    <h4 class="text-sm font-extrabold text-gray-900">{{ $rec->platform->name ?? 'Platform' }}</h4>
                                    <div class="text-[11px] text-gray-700">
                                        {{ $ev['campaigns_count'] ?? 1 }} Kampanye
                                        ({{ implode(', ', array_slice($ev['campaign_names'] ?? [], 0, 2)) }}{{ count($ev['campaign_names'] ?? []) > 2 ? ', +' . (count($ev['campaign_names']) - 2) . ' lainnya' : '' }})
                                        &bull; Keyakinan: <strong>{{ $rec->confidence }}</strong>
                                    </div>
                                </div>

                                <div class="text-right shrink-0 bg-gray-50 px-3 py-1.5 rounded-xl border border-gray-100">
                                    <div class="text-[10px] text-gray-700 font-bold uppercase">Skor</div>
                                    <div class="text-lg font-black {{ $scoreColor }}">{{ $rec->health_score }}<span
                                            class="text-[10px] text-gray-700 font-normal">/100</span></div>
                                </div>
                            </div>

                            <!-- Bukti KPI -->
                            <div
                                class="grid grid-cols-3 sm:grid-cols-5 gap-2 p-2.5 bg-gray-50/80 rounded-xl border border-gray-100 text-center mb-3">
                                <div>
                                    <div class="text-[9px] text-gray-700 uppercase font-bold">ROAS / Impas</div>
                                    <div class="text-xs font-extrabold text-gray-900">{{ number_format($ev['roas'] ?? 0, 2) }}x
                                        <span class="text-[10px] text-gray-700 font-normal">/
                                            {{ number_format($ev['roas_breakeven'] ?? 2.22, 2) }}x</span></div>
                                </div>
                                <div>
                                    <div class="text-[9px] text-gray-700 uppercase font-bold">ROI Iklan</div>
                                    <div
                                        class="text-xs font-extrabold {{ ($ev['roi'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ number_format($ev['roi'] ?? 0, 1) }}%</div>
                                </div>
                                <div>
                                    <div class="text-[9px] text-gray-700 uppercase font-bold">CPA</div>
                                    <div class="text-xs font-bold text-gray-800">Rp
                                        {{ number_format($ev['cpa'] ?? 0, 0, ',', '.') }}</div>
                                </div>
                                <div>
                                    <div class="text-[9px] text-gray-700 uppercase font-bold">CTR / CVR</div>
                                    <div class="text-xs font-bold text-gray-800">{{ number_format($ev['ctr'] ?? 0, 1) }}% /
                                        {{ number_format($ev['cvr'] ?? 0, 1) }}%</div>
                                </div>
                                <div class="col-span-2 sm:col-span-1">
                                    <div class="text-[9px] text-gray-700 uppercase font-bold">Tren 7hr</div>
                                    <div
                                        class="text-xs font-bold {{ ($ev['trend_pct'] ?? 0) > 0 ? 'text-emerald-600' : (($ev['trend_pct'] ?? 0) < 0 ? 'text-rose-600' : 'text-gray-600') }}">
                                        {{ $ev['trend_label'] ?? 'Stabil' }}
                                        ({{ ($ev['trend_pct'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($ev['trend_pct'] ?? 0, 1) }}%)
                                    </div>
                                </div>
                            </div>

                            <!-- Narasi AI / Template & Aksi -->
                            <div class="p-3 rounded-xl bg-[#FFF9F9] border border-[#F2E4E4] text-xs text-gray-700 leading-relaxed">
                                <div class="font-bold text-[#741C25] mb-1 flex items-center justify-between">
                                    <span><i class="fa-solid fa-bullseye mr-1"></i> Aksi: {{ $rec->action_title }}</span>
                                    <span
                                        class="text-[10px] font-normal text-gray-700">({{ $rec->narrative_source === 'llm' ? 'Narasi AI' : 'Template Terverifikasi' }})</span>
                                </div>
                                <p>{{ $rec->narrative }}</p>
                            </div>
                        </div>

                        <!-- Footer: Detail Modal Trigger -->
                        <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                            <button type="button" onclick="openDetailModal({{ $rec->id }})"
                                class="text-xs font-bold text-[#741C25] hover:text-[#58141B] inline-flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-chart-line"></i>
                                <span>Lihat Detail Tren &amp; Rumus</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 4. VISUALISASI KLASTER & INFO K / SILHOUETTE / WAKTU PROSES -->
        @if($latestResult)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Scatter Plot ROAS vs CPA -->
                <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 tracking-tight">Peta Klaster: ROAS vs CPA (Cost per Order)
                            </h3>
                            <p class="text-xs text-gray-700">Label klaster ditentukan dari posisi centroid (Bintang, Potensial,
                                Boros, Tidak Aktif)</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2.5 py-1 bg-gray-100 rounded-lg font-bold text-gray-700">K =
                                {{ $latestResult->k_value }}</span>
                            <span class="px-2.5 py-1 bg-emerald-50 border border-emerald-200 rounded-lg font-bold text-emerald-700">
                                Silhouette: {{ number_format($latestResult->silhouette_score, 3) }}
                            </span>
                            <span class="px-2.5 py-1 bg-blue-50 border border-blue-200 rounded-lg font-bold text-blue-700">
                                Proses:
                                {{ number_format(($latestResult->ml_recommendations['total_pipeline_ms'] ?? ($latestResult->ml_recommendations['processing_time_ms'] ?? 0)) / 1000, 2) }}
                                dtk
                            </span>
                        </div>
                    </div>
                    <div class="relative h-72 w-full">
                        <canvas id="clusterScatterChart"></canvas>
                    </div>
                </div>

                <!-- Donut Komposisi Klaster -->
                <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 tracking-tight">Komposisi Biaya per Klaster</h3>
                        <p class="text-xs text-gray-700 mb-3">Distribusi anggaran iklan pada masing-masing segmen klaster</p>
                        <div class="relative h-52 w-full flex items-center justify-center">
                            <canvas id="clusterDonutChart"></canvas>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 text-xs flex justify-between font-bold text-gray-700">
                        <span>Total Biaya Terklaster:</span>
                        <span>{{ \App\Services\KpiService::formatRupiah($totalClusterSpend) }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- 5. SIMULASI ALOKASI ANGGARAN (±20% BATAS, TOTAL TETAP) -->
        @if($recommendations->isNotEmpty())
            <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 tracking-tight">Simulasi Alokasi Anggaran (Realokasi
                            Proporsional &plusmn;20%)</h3>
                        <p class="text-xs text-gray-700">Pergeseran anggaran dari kampanye berkinerja rendah ke ROAS terbaik dengan
                            total anggaran tetap</p>
                    </div>
                    <div class="text-xs font-bold text-[#741C25] bg-red-50 px-3 py-1.5 rounded-xl border border-red-100">
                        Total Tetap: {{ \App\Services\KpiService::formatRupiah($totalCurrentBudget) }} &rarr;
                        {{ \App\Services\KpiService::formatRupiah($totalProposedBudget) }}
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-[#FFF9F9] border-b border-[#F2E4E4] text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                <th class="py-3 px-4">Platform &amp; Jumlah Kampanye</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-right">ROAS</th>
                                <th class="py-3 px-4 text-right">Anggaran Sekarang</th>
                                <th class="py-3 px-4 text-right">Usulan Anggaran</th>
                                <th class="py-3 px-4 text-right">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @foreach($recommendations as $rec)
                                @php
                                    $ev = $rec->kpi_evidence ?? [];
                                    $delta = $ev['budget_delta_pct'] ?? 0;
                                @endphp
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-3 px-4 font-bold text-gray-900">
                                        {{ $rec->platform->name ?? '-' }}
                                        <span class="text-[11px] font-normal text-gray-700 block">{{ $ev['campaigns_count'] ?? 1 }}
                                            kampanye aktif</span>
                                    </td>
                                    <td class="py-3 px-4 text-center font-semibold">{{ $rec->status }}</td>
                                    <td class="py-3 px-4 text-right font-bold">{{ number_format($ev['roas'] ?? 0, 2) }}x</td>
                                    <td class="py-3 px-4 text-right text-gray-700">
                                        {{ \App\Services\KpiService::formatRupiah($ev['current_budget'] ?? 0) }}</td>
                                    <td class="py-3 px-4 text-right font-bold text-gray-900">
                                        {{ \App\Services\KpiService::formatRupiah($ev['proposed_budget'] ?? 0) }}</td>
                                    <td
                                        class="py-3 px-4 text-right font-extrabold {{ $delta > 0 ? 'text-emerald-600' : ($delta < 0 ? 'text-rose-600' : 'text-gray-700') }}">
                                        {{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 1) }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- 6. PANEL DETAIL MODAL (Grafik Tren Harian & Rumus KPI) -->
        <div id="detailModal"
            class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl border border-[#F2E4E4] max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-gray-100 mb-4">
                    <div>
                        <h3 id="modalTitle" class="text-base font-extrabold text-gray-900">Detail Kampanye</h3>
                        <p id="modalSubtitle" class="text-xs text-gray-700">Grafik tren harian dan rumus KPI yang digunakan</p>
                    </div>
                    <button type="button" onclick="closeDetailModal()"
                        class="text-gray-700 hover:text-gray-700 text-lg cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="mb-4">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Grafik Tren ROAS Harian / Periode
                    </h4>
                    <div class="relative h-48 w-full bg-gray-50 rounded-xl p-2 border border-gray-100">
                        <canvas id="detailTrendChart"></canvas>
                    </div>
                </div>

                <div class="p-3.5 bg-[#FFF9F9] rounded-xl border border-[#F2E4E4] text-xs space-y-1.5">
                    <div class="font-bold text-[#741C25] mb-1">Rumus KPI yang Dipakai:</div>
                    <div id="modalFormulas" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-gray-700"></div>
                </div>
            </div>
        </div>

    @endif
@endsection

@push('scripts')
    @if($latestResult || $recommendations->isNotEmpty())
        <script>
            const recDetailsMap = @json($recommendations->keyBy('id'));
            let detailChartInstance = null;

            function openDetailModal(recId) {
                const rec = recDetailsMap[recId];
                if (!rec) return;

                const ev = rec.kpi_evidence || {};
                document.getElementById('modalTitle').textContent = (rec.platform ? rec.platform.name : 'Platform') + ' (' + (ev.campaigns_count || 1) + ' Kampanye)';
                document.getElementById('modalSubtitle').textContent = 'Status: ' + rec.status + ' • Skor Kesehatan: ' + rec.health_score + '/100';

                document.getElementById('modalFormulas').innerHTML = `
                    <div><strong>ROAS:</strong> Revenue &divide; Spend = <b>${Number(ev.roas || 0).toFixed(2)}x</b></div>
                    <div><strong>ROAS Impas:</strong> 1 &divide; (1 - Komisi - HPP) = <b>${Number(ev.roas_breakeven || 2.22).toFixed(2)}x</b></div>
                    <div><strong>Profit:</strong> (Revenue &times; Margin) - Spend = <b>Rp ${Number(ev.profit || 0).toLocaleString('id-ID')}</b></div>
                    <div><strong>ROI Iklan:</strong> (Profit &divide; Spend) &times; 100 = <b>${Number(ev.roi || 0).toFixed(1)}%</b></div>
                    <div><strong>CPA:</strong> Spend &divide; Orders = <b>Rp ${Number(ev.cpa || 0).toLocaleString('id-ID')}</b></div>
                    <div><strong>CTR &amp; CVR:</strong> ${Number(ev.ctr || 0).toFixed(2)}% &bull; ${Number(ev.cvr || 0).toFixed(2)}%</div>
                `;

                const series = ev.daily_series || [];
                const ctx = document.getElementById('detailTrendChart').getContext('2d');
                if (detailChartInstance) detailChartInstance.destroy();

                detailChartInstance = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: series.length ? series.map(s => s.date) : ['Periode Ini'],
                        datasets: [{
                            label: 'ROAS (x)',
                            data: series.length ? series.map(s => s.roas) : [ev.roas || 0],
                            borderColor: '#741C25',
                            backgroundColor: 'rgba(116, 28, 37, 0.1)',
                            borderWidth: 2.5,
                            tension: 0.3,
                            fill: true,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true } }
                    }
                });

                document.getElementById('detailModal').classList.remove('hidden');
            }

            function closeDetailModal() {
                document.getElementById('detailModal').classList.add('hidden');
            }

            document.addEventListener('DOMContentLoaded', function () {
                const scatterEl = document.getElementById('clusterScatterChart');
                if (scatterEl) {
                    new Chart(scatterEl.getContext('2d'), {
                        type: 'scatter',
                        data: { datasets: @json($scatterDatasets) },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                tooltip: {
                                    callbacks: {
                                        label: function (ctx) {
                                            const p = ctx.raw;
                                            return `${p.name} (${p.platform}): ROAS ${p.x}x | CPA Rp ${Number(p.y).toLocaleString('id-ID')}`;
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: { title: { display: true, text: 'ROAS (x)', font: { size: 11, weight: 'bold' } }, beginAtZero: true },
                                y: { title: { display: true, text: 'CPA / Biaya per Pesanan (Rp)', font: { size: 11, weight: 'bold' } }, beginAtZero: true }
                            }
                        }
                    });
                }

                const donutEl = document.getElementById('clusterDonutChart');
                if (donutEl) {
                    new Chart(donutEl.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: @json($donutLabels),
                            datasets: [{
                                data: @json($donutData),
                                backgroundColor: @json($donutColors),
                                borderWidth: 2,
                                borderColor: '#ffffff'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '65%',
                            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }
                        }
                    });
                }
            });
        </script>
    @endif
@endpush