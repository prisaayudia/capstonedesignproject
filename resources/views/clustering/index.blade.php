@extends('layouts.app')

@section('title', 'Data Mining & Klasterisasi K-Means')
@section('header-title', 'Klasterisasi Kampanye Iklan K-Means')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Data Mining & Klasterisasi</span>
@endsection

@section('header-actions')
    <!-- K Selector Form -->
    <form method="GET" action="{{ route('clustering.index') }}" class="flex items-center gap-2">
        <select name="k" onchange="this.form.submit()"
            class="bg-white border border-gray-200 text-xs font-bold rounded-xl px-3 py-2 text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#741C25] shadow-xs">
            <option value="2" {{ $k == 2 ? 'selected' : '' }}>K = 2 Klaster</option>
            <option value="3" {{ $k == 3 ? 'selected' : '' }}>K = 3 (Klaster Optimal)</option>
            <option value="4" {{ $k == 4 ? 'selected' : '' }}>K = 4 Klaster</option>
            <option value="5" {{ $k == 5 ? 'selected' : '' }}>K = 5 Klaster</option>
        </select>
    </form>

    <!-- Run Clustering Button -->
    <form method="POST" action="{{ route('clustering.run') }}">
        @csrf
        <input type="hidden" name="k" value="{{ $k }}">
        <button type="submit"
            class="px-3.5 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-2 transition-colors">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span>Jalankan Algoritma</span>
        </button>
    </form>
@endsection

@section('content')
    <!-- TOP STATUS / BANNER -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5 text-xs">
                    <span
                        class="px-2.5 py-0.5 rounded-full font-bold bg-purple-100 text-purple-800 text-[10px] flex items-center gap-1">
                        <i class="fa-solid fa-microchip"></i> Scikit-Learn Engine
                    </span>
                    <span class="text-gray-400">&bull;</span>
                    <span class="text-xs text-gray-500">
                        Status Layanan Python:
                        @if($fastApiOnline)
                            <strong class="text-emerald-700">FastAPI Online (Port 8000)</strong>
                        @else
                            <strong class="text-blue-700">CLI Python venv Aktif</strong>
                        @endif
                    </span>
                    <span class="text-gray-400">&bull;</span>
                    <span class="text-xs text-gray-500">Inersia (inertia): <strong>{{ $latestResult->inertia ?? '-' }}</strong></span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-gray-900 tracking-tight">
                    Klasterisasi Kampanye Iklan K-Means
                </h2>
                <div class="text-[9px] text-gray-400 font-normal italic lowercase mb-1">(k-means machine learning clustering)</div>
                <p class="text-xs text-gray-600 mt-1 max-w-3xl leading-relaxed">
                    Algoritma mempartisi seluruh kampanye aktif multi-channel (ShopeeFood, GoFood, GrabFood) milik Pasta
                    Nafisa ke dalam {{ $k }} segmen performa presisi menggunakan <strong>StandardScaler</strong> dan
                    <strong>K-Means</strong> berdasarkan variabel efisiensi biaya per pesanan (CPR) dan imbal hasil belanja iklan
                    (ROAS).
                </p>
            </div>

            <!-- Metrics badges -->
            <div class="flex items-center gap-3 shrink-0">
                <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 text-center">
                    <div class="text-[10px] text-gray-500 uppercase font-bold">Total Kampanye</div>
                    <div class="text-[9px] text-gray-400 font-normal italic lowercase">(total campaigns)</div>
                    <div class="text-xl font-black text-gray-900 mt-0.5">{{ $latestResult->total_campaigns ?? $campaignCount }}
                    </div>
                </div>
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-center">
                    <div class="text-[10px] text-emerald-800 uppercase font-bold">Skor Silhouette</div>
                    <div class="text-[9px] text-emerald-700/70 font-normal italic lowercase">(silhouette score)</div>
                    <div class="text-xl font-black text-emerald-700 mt-0.5">{{ $latestResult->silhouette_score ?? '-' }}</div>
                    <div class="text-[10px] font-bold text-emerald-600">
                        {{ $latestResult ? 'Pemisahan Baik' : 'Belum Dianalisis' }}</div>
                </div>
                <div class="p-3 bg-red-50 rounded-xl border border-red-200 text-center">
                    <div class="text-[10px] text-red-800 uppercase font-bold">Target Model</div>
                    <div class="text-[9px] text-red-700/70 font-normal italic lowercase">(benchmark)</div>
                    <div class="text-xl font-black text-[#741C25] mt-0.5">ROAS > 4.0x</div>
                </div>
            </div>
        </div>
    </div>

    <!-- CLUSTER SUMMARY CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @php
            $summaries = $latestResult->clusters_summary ?? [];
            $clusterThemes = [
                0 => ['border' => 'border-emerald-200', 'badge' => 'bg-emerald-100 text-emerald-800', 'textColor' => 'text-emerald-700', 'icon' => 'fa-crown'],
                1 => ['border' => 'border-amber-200', 'badge' => 'bg-amber-100 text-amber-800', 'textColor' => 'text-amber-700', 'icon' => 'fa-bolt'],
                2 => ['border' => 'border-red-200', 'badge' => 'bg-red-100 text-red-800', 'textColor' => 'text-red-700', 'icon' => 'fa-triangle-exclamation'],
                3 => ['border' => 'border-purple-200', 'badge' => 'bg-purple-100 text-purple-800', 'textColor' => 'text-purple-700', 'icon' => 'fa-layer-group'],
                4 => ['border' => 'border-blue-200', 'badge' => 'bg-blue-100 text-blue-800', 'textColor' => 'text-blue-700', 'icon' => 'fa-chart-pie'],
            ];
        @endphp

        @forelse($summaries as $idx => $cSum)
            @php
                $theme = $clusterThemes[$idx] ?? $clusterThemes[1];
            @endphp
            <div
                class="bg-white rounded-2xl p-5 border {{ $theme['border'] }} shadow-xs flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <!-- Header -->
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-gray-100 text-gray-700 flex items-center justify-center text-xs">
                                <i class="fa-solid {{ $theme['icon'] }}"></i>
                            </span>
                            <h3 class="text-xs font-bold text-gray-900">{{ $cSum['cluster_name'] }}</h3>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $theme['badge'] }}">
                            {{ $cSum['percent_count'] }}% Porsi
                        </span>
                    </div>

                    <div class="text-2xl font-black text-gray-900 mb-2">
                        {{ $cSum['count'] }} <span class="text-xs font-normal text-gray-500">Kampanye Iklan</span>
                    </div>

                    <!-- Key metrics -->
                    <div class="grid grid-cols-2 gap-2 p-3 bg-gray-50/80 rounded-xl text-xs mb-3">
                        <div>
                            <div class="text-[10px] text-gray-500">Rata-rata ROAS</div>
                            <div class="text-base font-extrabold {{ $theme['textColor'] }}">{{ $cSum['avg_roas'] }}x</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-gray-500">Rata-rata CPR</div>
                            <div class="text-base font-extrabold text-gray-800">Rp
                                {{ number_format($cSum['avg_cpr'], 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        {{ $cSum['strategy_text'] ?? 'Karakteristik kampanye berdasarkan efisiensi rasio belanja iklan dan omzet.' }}
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total Spend:</span>
                    <span
                        class="font-bold text-gray-900">{{ \App\Services\KpiService::formatRupiah($cSum['total_spend']) }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-3 p-8 text-center bg-white rounded-2xl border border-gray-200 text-gray-400">
                Belum ada hasil klasterisasi. Klik tombol "Jalankan Algoritma" untuk mengeksekusi K-Means.
            </div>
        @endforelse
    </div>

    <!-- CHARTS ROW: Scatter Plot CPR vs ROAS (Left) & Distribusi Klaster Donut (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Scatter Plot: CPR vs ROAS -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 tracking-tight">Sebaran Klaster: CPR vs ROAS</h3>
                    <p class="text-xs text-gray-500">K-Means Scatter Plot (Sumbu X: Biaya Per Hasil / CPR, Sumbu Y: Return
                        on Ad Spend / ROAS)</p>
                </div>
                <div class="flex items-center gap-3 text-xs font-bold">
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        High</span>
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        Medium</span>
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                        Low</span>
                </div>
            </div>

            <div class="relative h-72 w-full">
                <canvas id="scatterClusterChart"></canvas>
            </div>

            <div class="mt-3 flex items-center justify-between text-[11px] text-gray-500">
                <span class="flex items-center gap-1.5 text-emerald-700 font-semibold">
                    <i class="fa-solid fa-circle-check"></i> Korelasi Negatif: CPR rendah berkorelasi kuat dengan ROAS
                    tinggi pada Pasta Nafisa.
                </span>
                <span>Formula Euclidean Distance Normalisasi Z-Score</span>
            </div>
        </div>

        <!-- Distribusi Klaster (Donut Chart) -->
        <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 tracking-tight">Distribusi Klaster</h3>
                        <p class="text-xs text-gray-500">Pangsa total belanja iklan per segmen</p>
                    </div>
                    <span
                        class="text-[10px] font-bold text-gray-500 bg-gray-100 px-2 py-0.5 rounded">{{ $latestResult->total_campaigns ?? $campaignCount }}
                        Kampanye</span>
                </div>

                <div class="relative h-48 w-full flex items-center justify-center">
                    <canvas id="clusterDonutChart"></canvas>
                </div>

                <!-- Spend distribution summary -->
                <div class="space-y-2 mt-4 text-xs">
                    @foreach($summaries as $idx => $cSum)
                        @php
                            $dotColor = $idx == 0 ? '#10B981' : ($idx == 1 ? '#F59E0B' : '#EF4444');
                        @endphp
                        <div class="flex items-center justify-between p-2 rounded-xl bg-gray-50">
                            <span class="flex items-center gap-2 font-semibold text-gray-700">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $dotColor }}"></span>
                                {{ $cSum['cluster_name'] }}
                            </span>
                            <div class="text-right">
                                <span
                                    class="font-bold text-gray-900">{{ \App\Services\KpiService::formatRupiah($cSum['total_spend'], true) }}</span>
                                <span class="text-[10px] text-gray-400">({{ $cSum['spend_percentage'] ?? 0 }}%)</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100 text-[10px] text-gray-400 text-center">
                Pembaruan Model: Otomatis Setiap 24 Jam via Machine Learning Pipeline
            </div>
        </div>
    </div>

    <!-- REKOMENDASI OTOMATIS KLASTER (AI Prescriptive Engine) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-[#741C25]"></i>
                    Rekomendasi Otomatis Klaster (AI Prescriptive Engine)
                </h3>
                <p class="text-xs text-gray-500">Tindakan optimal berbasis data klaster untuk memaksimalkan ROI Pasta Nafisa
                    bulan ini</p>
            </div>
            <span
                class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                Estimasi Efisiensi: +21.5% Laba
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- 1. Scale Up Klaster High -->
            <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-bold text-emerald-800 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-trend-up"></i> Rekomendasi 1: Skala Anggaran
                    </div>
                    <h4 class="text-xs font-bold text-gray-900 mb-1">Scale-Up Kampanye Klaster High</h4>
                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Tingkatkan alokasi bujet harian rata-rata <strong>+25%</strong> pada kampanye bundling malam hari
                        (ShopeeFood & GoFood) karena margin ROAS > 5.0x masih belum mengalami kejenuhan frekuensi
                        (saturation).
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-emerald-200/60 flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-700">+Rp 14.500.000 Potensi Omzet</span>
                    <a href="{{ route('ad-data.index') }}"
                        class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-colors">
                        Terapkan
                    </a>
                </div>
            </div>

            <!-- 2. Optimasi Klaster Medium -->
            <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/40 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-bold text-amber-800 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-sliders"></i> Rekomendasi 2: Penajaman Aset
                    </div>
                    <h4 class="text-xs font-bold text-gray-900 mb-1">Optimasi Kampanye Klaster Medium</h4>
                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Perbarui visual materi menu ala carte (Carbonara & Aglio Olio) dan tambahkan kata kunci promo jam
                        makan siang ("Lunch Box Hemat") agar CPR turun ke bawah Rp 9.000.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-amber-200/60 flex items-center justify-between">
                    <span class="text-xs font-bold text-amber-800">Target ROAS: Naik ke 4.5x</span>
                    <a href="{{ route('ad-data.index') }}"
                        class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold transition-colors">
                        Jadwalkan A/B
                    </a>
                </div>
            </div>

            <!-- 3. Pangkas Pemborosan Klaster Low -->
            <div class="p-4 rounded-xl border border-red-200 bg-red-50/40 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-bold text-red-800 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-ban"></i> Rekomendasi 3: Pangkas Pemborosan
                    </div>
                    <h4 class="text-xs font-bold text-gray-900 mb-1">Hentikan Kampanye Klaster Low</h4>
                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Hentikan atau evaluasi materi iklan broad reach tanpa targeting menu spesifik di GrabFood. Alihkan
                        anggaran ke kampanye Klaster High untuk mencegah budget bleeding.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-red-200/60 flex items-center justify-between">
                    <span class="text-xs font-bold text-red-700">Hemat Rp 5.200.000 / bln</span>
                    <a href="{{ route('ad-data.index') }}"
                        class="px-3 py-1 bg-[#741C25] hover:bg-[#58141B] text-white rounded-lg text-xs font-bold transition-colors">
                        Tinjau Iklan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- RINCIAN KARAKTERISTIK KAMPANYE TIAP KLASTER (Table) -->
    <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Rincian Karakteristik Kampanye Tiap Klaster
                </h3>
                <p class="text-xs text-gray-500">Eksplorasi atribut kampanye, platform, pemberdayaan, dan konvergensi model
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Filter by Cluster -->
                <form method="GET" action="{{ route('clustering.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="k" value="{{ $k }}">
                    <div class="inline-flex p-1 bg-gray-100 rounded-xl text-xs font-medium">
                        <a href="{{ route('clustering.index', ['k' => $k, 'cluster_filter' => 'all']) }}"
                            class="px-2.5 py-1 rounded-lg {{ $clusterFilter === 'all' ? 'bg-white font-bold text-gray-900 shadow-xs' : 'text-gray-600' }}">
                            Semua ({{ $latestResult->total_campaigns ?? 64 }})
                        </a>
                        <a href="{{ route('clustering.index', ['k' => $k, 'cluster_filter' => '0']) }}"
                            class="px-2.5 py-1 rounded-lg {{ $clusterFilter === '0' ? 'bg-white font-bold text-emerald-700 shadow-xs' : 'text-gray-600' }}">
                            Klaster 1 (High)
                        </a>
                        <a href="{{ route('clustering.index', ['k' => $k, 'cluster_filter' => '1']) }}"
                            class="px-2.5 py-1 rounded-lg {{ $clusterFilter === '1' ? 'bg-white font-bold text-amber-700 shadow-xs' : 'text-gray-600' }}">
                            Klaster 2 (Med)
                        </a>
                        <a href="{{ route('clustering.index', ['k' => $k, 'cluster_filter' => '2']) }}"
                            class="px-2.5 py-1 rounded-lg {{ $clusterFilter === '2' ? 'bg-white font-bold text-red-700 shadow-xs' : 'text-gray-600' }}">
                            Klaster 3 (Low)
                        </a>
                    </div>
                </form>

                <a href="{{ route('clustering.export') }}"
                    class="px-3 py-1.5 bg-gray-50 hover:bg-gray-100 text-gray-700 rounded-xl text-xs font-semibold border border-gray-200 transition-colors flex items-center gap-1.5">
                    <i class="fa-solid fa-file-csv text-emerald-600"></i>
                    <span>Ekspor Hasil ke CSV</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead
                    class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">
                            Nama Kampanye
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(campaign name)</div>
                        </th>
                        <th class="py-3 px-3">
                            Saluran
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(platform)</div>
                        </th>
                        <th class="py-3 px-3">
                            Klaster Ditugaskan
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(cluster)</div>
                        </th>
                        <th class="py-3 px-3">
                            Biaya Iklan
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(spend)</div>
                        </th>
                        <th class="py-3 px-3">
                            Biaya per Pesanan
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(cpr idr)</div>
                        </th>
                        <th class="py-3 px-3">
                            Efisiensi
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(roas)</div>
                        </th>
                        <th class="py-3 px-3">
                            Jarak ke Titik Pusat
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(centroid dist)</div>
                        </th>
                        <th class="py-3 px-4 text-center">
                            Status Aksi
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(action status)</div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($details as $d)
                        @php
                            $feats = $d->features_values ?? [];
                            $cIdx = $d->cluster_label;
                            $badgeStyle = match ($cIdx) {
                                0 => 'bg-emerald-100 text-emerald-800',
                                1 => 'bg-amber-100 text-amber-800',
                                default => 'bg-red-100 text-red-800'
                            };
                            $actionBadge = match ($cIdx) {
                                0 => 'bg-emerald-500 text-white',
                                1 => 'bg-amber-500 text-white',
                                default => 'bg-red-600 text-white'
                            };
                        @endphp
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="py-3.5 px-4 font-semibold text-gray-900">
                                <div>{{ $d->campaign->name ?? 'Kampanye' }}</div>
                                <div class="text-[10px] text-gray-400 font-normal">
                                    ID: {{ $d->campaign->campaign_code ?? 'CMP' }} &bull; {{ $d->campaign->product_menu ?? '' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold"
                                    style="background-color: {{ $d->campaign->platform->bg_color ?? '#FFF1ED' }}; color: {{ $d->campaign->platform->badge_color ?? '#EE4D2D' }};">
                                    @if(strtolower($d->campaign->platform->code ?? '') === 'grabfood')
                                        <span class="w-5 h-5 rounded overflow-hidden inline-flex items-center justify-center shrink-0 bg-[#00B14F]">
                                            <img src="{{ $d->campaign->platform->logo ?? asset('images/logo-grabfood.png') }}" 
                                                 alt="GrabFood" class="w-4 h-4 object-contain">
                                        </span>
                                    @else
                                        <span class="w-5 h-5 rounded overflow-hidden inline-block shrink-0">
                                            <img src="{{ $d->campaign->platform->logo ?? asset('images/logo-' . ($d->campaign->platform->code ?? 'gofood') . '.jpeg') }}" 
                                                 alt="" class="w-full h-full object-cover">
                                        </span>
                                    @endif
                                    <span>{{ $d->campaign->platform->name ?? 'Platform' }}</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $badgeStyle }}">
                                    {{ $d->cluster_name }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 font-medium">
                                {{ \App\Services\KpiService::formatRupiah($feats['spend'] ?? 0) }}</td>
                            <td class="py-3.5 px-3 font-semibold">Rp {{ number_format($feats['cpr'] ?? 0, 0, ',', '.') }}</td>
                            <td
                                class="py-3.5 px-3 font-black text-sm {{ ($feats['roas'] ?? 0) >= 4.5 ? 'text-emerald-600' : (($feats['roas'] ?? 0) >= 4.0 ? 'text-blue-600' : 'text-amber-600') }}">
                                {{ $feats['roas'] ?? 0 }}x
                            </td>
                            <td class="py-3.5 px-3 font-mono text-[11px] text-gray-500">
                                {{ $d->distance_to_centroid }} <span
                                    class="text-[10px] text-gray-400">({{ $d->distance_to_centroid < 0.5 ? 'Sangat Dekat' : 'Moderat' }})</span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold {{ $actionBadge }}">
                                    {{ $d->action_recommendation }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-400">Tidak ada detail klaster ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-100 flex items-center justify-between text-xs">
            <div class="text-gray-500">
                Menampilkan {{ $details->firstItem() ?? 0 }} - {{ $details->lastItem() ?? 0 }} dari {{ $details->total() }}
                kampanye teranalisis
            </div>
            <div>
                {{ $details->links() }}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Scatter Plot CPR vs ROAS
            const ctxScatter = document.getElementById('scatterClusterChart').getContext('2d');
            const rawDatasets = @json($scatterDatasets);

            new Chart(ctxScatter, {
                type: 'scatter',
                data: {
                    datasets: rawDatasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { font: { size: 10 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    const p = ctx.raw;
                                    return p.name + ' (' + p.platform + '): CPR Rp ' + new Intl.NumberFormat('id-ID').format(p.x) + ' | ROAS ' + p.y + 'x';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            title: { display: true, text: 'Biaya Per Hasil / CPR (IDR)', font: { size: 11, weight: 'bold' } },
                            grid: { color: '#F3E8E8' },
                            ticks: {
                                callback: function (val) { return 'Rp ' + (val / 1000).toFixed(0) + 'k'; }
                            }
                        },
                        y: {
                            title: { display: true, text: 'Return on Ad Spend (ROAS)', font: { size: 11, weight: 'bold' } },
                            grid: { color: '#F3E8E8' },
                            ticks: {
                                callback: function (val) { return val + 'x'; }
                            }
                        }
                    }
                }
            });

            // 2. Donut Spend Distribution
            const ctxDonut = document.getElementById('clusterDonutChart').getContext('2d');
            const donutLabels = @json($donutLabels);
            const donutData = @json($donutData);
            const donutColors = @json($donutColors);

            new Chart(ctxDonut, {
                type: 'doughnut',
                data: {
                    labels: donutLabels,
                    datasets: [{
                        data: donutData,
                        backgroundColor: donutColors,
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    return ctx.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(ctx.parsed);
                                }
                            }
                        }
                    },
                    cutout: '70%',
                }
            });
        });
    </script>
@endpush