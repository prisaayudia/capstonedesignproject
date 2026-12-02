@extends('layouts.app')

@section('title', 'Pusat Laporan & Rekapitulasi')
@section('header-title', 'Pusat Laporan & Rekapitulasi Multi-Kanal')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Laporan & Ekspor Data</span>
@endsection

@section('header-actions')
    <div class="inline-flex p-1 bg-gray-100 rounded-xl text-xs font-medium border border-gray-200">
        <a href="{{ route('reports.index', ['period' => 'today']) }}"
            class="px-2.5 py-1.5 rounded-lg {{ $range['preset'] === 'today' ? 'bg-white text-[#741C25] font-bold shadow-xs' : 'text-gray-600' }}">Hari
            Ini</a>
        <a href="{{ route('reports.index', ['period' => '7d']) }}"
            class="px-2.5 py-1.5 rounded-lg {{ $range['preset'] === '7d' ? 'bg-white text-[#741C25] font-bold shadow-xs' : 'text-gray-600' }}">7
            Hari Terakhir</a>
        <a href="{{ route('reports.index', ['period' => '30d']) }}"
            class="px-2.5 py-1.5 rounded-lg {{ $range['preset'] === '30d' ? 'bg-white text-[#741C25] font-bold shadow-xs' : 'text-gray-600' }}">30
            Hari Terakhir</a>
    </div>
@endsection

@section('content')
    <!-- REPOSITORI BANNER -->
    <div class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-red-100 text-[#741C25] text-[10px]">
                        Repositori Data Terverifikasi Multi-Kanal
                    </span>
                </div>
                <h2 class="text-xl font-bold text-gray-900 tracking-tight">Pusat Laporan & Rekapitulasi Multi-Kanal</h2>
                <p class="text-xs text-gray-600 mt-1 max-w-2xl leading-relaxed">
                    Unduh laporan performa iklan terverifikasi, komparasi platform, audit efisiensi bujet, dan pemodelan
                    data mining dalam format PDF, XLSX, atau CSV siap cetak dan olah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('reports.generate', ['type' => 'executive', 'format' => 'view']) }}" target="_blank"
                    class="px-3.5 py-2 rounded-xl bg-gray-50 border border-gray-200 text-gray-700 font-semibold hover:bg-gray-100 flex items-center gap-1.5">
                    <i class="fa-regular fa-file-lines text-[#741C25]"></i>
                    <span>Format Template Laporan</span>
                </a>
                <button type="button"
                    class="px-3.5 py-2 rounded-xl bg-[#741C25] text-white font-bold hover:bg-[#58141B] flex items-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Jadwalkan Laporan (Otomatis Sync)</span>
                </button>
            </div>
        </div>

        <!-- 4 Top Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-6 pt-5 border-t border-gray-100">
            <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                <div class="text-[10px] text-gray-500 font-semibold">Laporan Diterbitkan Bulan Ini</div>
                <div class="text-lg font-black text-gray-900 mt-0.5">38 Dokumen</div>
                <div class="text-[10px] text-emerald-600 font-medium">+8 dokumen baru vs. arsip aktif</div>
            </div>

            <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                <div class="text-[10px] text-gray-500 font-semibold">Unduhan Terbanyak</div>
                <div class="text-lg font-black text-gray-900 mt-0.5">Laporan Eksekutif (PDF)</div>
                <div class="text-[10px] text-gray-500">18 kali diunduh &bull; Prioritas Direksi</div>
            </div>

            <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                <div class="text-[10px] text-gray-500 font-semibold">Periode Terakhir Sinkron</div>
                <div class="text-sm font-bold text-gray-900 mt-1">30 Okt 2024, 23:59 WIB</div>
                <div class="text-[10px] text-emerald-600 font-semibold">Status Otomatis: Shopee, GoFood, Grab</div>
            </div>

            <div class="p-3.5 rounded-xl bg-[#FFF1ED] border border-red-200">
                <div class="text-[10px] text-[#741C25] font-bold">Total Data Terekam</div>
                <div class="text-lg font-black text-[#741C25] mt-0.5">
                    {{ \App\Services\KpiService::formatRupiah($kpi['spend']) }} Belanja</div>
                <div class="text-[10px] text-gray-600 font-semibold">
                    {{ \App\Services\KpiService::formatRupiah($kpi['revenue']) }} Omset &bull; ROAS {{ $kpi['roas'] }}x
                </div>
            </div>
        </div>
    </div>

    <!-- PAKET LAPORAN STANDAR & REKAP CEPAT (4 Cards in 2x2 grid) -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#741C25]"></span>
                Paket Laporan Standar & Rekap Cepat
            </h3>
            <span class="text-xs text-gray-500 font-medium">4 Modul Terkoleksi Tersedia</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Card 1: Laporan Eksekutif -->
            <div
                class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between hover:border-[#741C25]/40 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-[#741C25]">Prioritas
                            Direksi</span>
                        <span class="text-xs text-gray-400"><i class="fa-solid fa-file-shield"></i></span>
                    </div>
                    <h4 class="text-base font-bold text-gray-900">Laporan Eksekutif & Kinerja Iklan</h4>
                    <div class="text-xs text-gray-500 mb-3">Executive Summary & Multi-Channel ROI Audit</div>

                    <div class="grid grid-cols-3 gap-2 p-3 bg-gray-50 rounded-xl text-center mb-3 text-xs">
                        <div>
                            <div class="text-[10px] text-gray-400">Total Belanja</div>
                            <div class="font-bold text-gray-900">
                                {{ \App\Services\KpiService::formatRupiah($kpi['spend'], true) }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-gray-400">ROAS / CTR</div>
                            <div class="font-bold text-emerald-700">{{ $kpi['roas'] }}x / {{ $kpi['ctr'] }}%</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-gray-400">Biaya per Pesanan</div>
                            <div class="font-bold text-gray-900">Rp {{ number_format($kpi['cpr'], 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Mencakup kompilasi agregat 4 metrik kunci: penyerapan anggaran per iklan, dan efisiensi konversi
                        multi-kanal untuk rapat dewan manajemen.
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2">
                    <a href="{{ route('reports.generate', ['type' => 'executive', 'format' => 'view']) }}" target="_blank"
                        class="flex-1 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold text-center transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-file-pdf"></i> PDF Eksekutif
                    </a>
                    <a href="{{ route('reports.generate', ['type' => 'executive', 'format' => 'csv']) }}"
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors">
                        .csv
                    </a>
                </div>
            </div>

            <!-- Card 2: Laporan Perbandingan Platform -->
            <div
                class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between hover:border-[#741C25]/40 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">Komparatif 3
                            Kanal</span>
                        <span class="text-xs text-gray-400"><i class="fa-solid fa-scale-balanced"></i></span>
                    </div>
                    <h4 class="text-base font-bold text-gray-900">Laporan Perbandingan Platform</h4>
                    <div class="text-xs text-gray-500 mb-3">Platform Correlation & Attribution Report</div>

                    <div class="p-3 bg-gray-50 rounded-xl mb-3 text-xs flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-gray-400">Share of Spend</div>
                            <div class="font-bold text-gray-900">Shopee (45%) &bull; GoFood (35%) &bull; Grab (20%)</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] text-gray-400">Top ROAS</div>
                            <div class="font-bold text-emerald-700">GoFood (4.30x) & Shopee (4.85x)</div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Breakdown head-to-head ShopeeFood vs GoFood vs GrabFood, analisis share of spend, pangsa omset, dan
                        matriks radar efisiensi.
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2">
                    <a href="{{ route('reports.generate', ['type' => 'platform', 'format' => 'view']) }}" target="_blank"
                        class="flex-1 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold text-center transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-file-pdf"></i> PDF Grafis
                    </a>
                    <a href="{{ route('reports.generate', ['type' => 'platform', 'format' => 'csv']) }}"
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors">
                        .csv
                    </a>
                </div>
            </div>

            <!-- Card 3: Laporan Manajemen Kampanye -->
            <div
                class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between hover:border-[#741C25]/40 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">28 Kampanye
                            Aktif</span>
                        <span class="text-xs text-gray-400"><i class="fa-solid fa-bullhorn"></i></span>
                    </div>
                    <h4 class="text-base font-bold text-gray-900">Laporan Manajemen Kampanye</h4>
                    <div class="text-xs text-gray-500 mb-3">Campaign Performance & ROI Audit</div>

                    <div class="space-y-1 p-2.5 bg-gray-50 rounded-xl mb-3 text-xs">
                        <div class="flex justify-between font-semibold text-gray-800">
                            <span>Pasta Mentai Supreme:</span>
                            <span class="text-emerald-700">ROAS 5.20x (Rp 64.7M)</span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-[11px]">
                            <span>Spaghetti Carbonara Box:</span>
                            <span class="text-blue-700">ROAS 4.70x (Rp 42.7M)</span>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Audit komprehensif kampanye aktif, penyerapan bujet harian, tingkat ketercapaian ROAS per menu
                        signature, dan deteksi pemborosan iklan.
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2">
                    <a href="{{ route('reports.generate', ['type' => 'campaign', 'format' => 'view']) }}" target="_blank"
                        class="flex-1 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold text-center transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-file-pdf"></i> PDF Audit
                    </a>
                    <a href="{{ route('reports.generate', ['type' => 'campaign', 'format' => 'csv']) }}"
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors">
                        .csv
                    </a>
                </div>
            </div>

            <!-- Card 4: Laporan Data Mining & Klasterisasi -->
            <div
                class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs flex flex-col justify-between hover:border-[#741C25]/40 transition-all">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800">AI
                            Prescriptive Engine</span>
                        <span class="text-xs text-gray-400"><i class="fa-solid fa-diagram-project"></i></span>
                    </div>
                    <h4 class="text-base font-bold text-gray-900">Laporan Data Mining & Klasterisasi</h4>
                    <div class="text-xs text-gray-500 mb-3">K-Means Algorithmic & Prescriptive Report</div>

                    <div class="grid grid-cols-3 gap-1.5 p-2.5 bg-gray-50 rounded-xl mb-3 text-center text-[11px]">
                        <div class="p-1 bg-emerald-50 rounded border border-emerald-100">
                            <div class="text-[9px] text-emerald-800 font-bold">Klaster High</div>
                            <div class="font-extrabold text-emerald-700">ROAS > 4.5x</div>
                        </div>
                        <div class="p-1 bg-amber-50 rounded border border-amber-100">
                            <div class="text-[9px] text-amber-800 font-bold">Klaster Med</div>
                            <div class="font-extrabold text-amber-700">ROAS 3.5 - 4.5x</div>
                        </div>
                        <div class="p-1 bg-red-50 rounded border border-red-100">
                            <div class="text-[9px] text-red-800 font-bold">Klaster Low</div>
                            <div class="font-extrabold text-red-700">Underperforming</div>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-600 leading-relaxed">
                        Pemetaan klaster K-Means berbasis efisiensi bujet, analisis titik centroid, deteksi CPR vs ROAS,
                        serta rekomendasi realokasi bujet otomatis.
                    </p>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2">
                    <a href="{{ route('reports.generate', ['type' => 'clustering', 'format' => 'view']) }}" target="_blank"
                        class="flex-1 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold text-center transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-brain"></i> Riset Algoritma
                    </a>
                    <a href="{{ route('clustering.export') }}"
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-colors">
                        .csv
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- KONFIGURATOR LAPORAN KHUSUS (Custom Report Builder) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Konfigurator Laporan Khusus</h3>
                <p class="text-xs text-gray-500">Kombinasikan variabel, saluran pemasaran, dan dimensi keuangan untuk
                    menghasilkan buku audit kustom.</p>
            </div>
            <button type="button" class="text-xs text-gray-500 hover:text-gray-700 font-medium">Reset Pilihan</button>
        </div>

        <form method="GET" action="{{ route('reports.generate') }}" target="_blank">
            <input type="hidden" name="type" value="custom">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                <!-- 1. Rentang Frekuensi -->
                <div class="p-3.5 bg-gray-50/70 rounded-xl border border-gray-200">
                    <div class="text-xs font-bold text-gray-800 mb-2">1. Rentang Frekuensi</div>
                    <div class="space-y-1.5 text-xs text-gray-700">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="period" value="this_month" checked
                                class="text-[#741C25] focus:ring-[#741C25]">
                            <span>Laporan Bulanan (Okt 2024)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="period" value="7d" class="text-[#741C25] focus:ring-[#741C25]">
                            <span>Laporan Mingguan (W4)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="period" value="today" class="text-[#741C25] focus:ring-[#741C25]">
                            <span>Laporan Harian (Payday Sale)</span>
                        </label>
                    </div>
                </div>

                <!-- 2. Kanal Pemasaran -->
                <div class="p-3.5 bg-gray-50/70 rounded-xl border border-gray-200">
                    <div class="text-xs font-bold text-gray-800 mb-2">2. Kanal Pemasaran</div>
                    <div class="space-y-2 text-xs text-gray-700">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="channels[]" value="all" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span class="font-bold">Semua Kanal Terpadu</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="channels[]" value="shopeefood" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span class="w-5 h-5 rounded overflow-hidden inline-block shrink-0"><img
                                    src="{{ asset('images/logo-shopeefood.jpeg') }}" alt=""
                                    class="w-full h-full object-cover"></span>
                            <span>ShopeeFood Merchant Ads</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="channels[]" value="gofood" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span class="w-5 h-5 rounded overflow-hidden inline-block shrink-0"><img
                                    src="{{ asset('images/logo-gofood.jpeg') }}" alt=""
                                    class="w-full h-full object-cover"></span>
                            <span>GoFood Promo Banner & Ads</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="channels[]" value="grabfood" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span
                                class="w-5 h-5 rounded overflow-hidden inline-flex items-center justify-center shrink-0 bg-[#00B14F]"><img
                                    src="{{ asset('images/logo-grabfood.png') }}" alt=""
                                    class="w-4 h-4 object-contain"></span>
                            <span>GrabFood Priority Merchant</span>
                        </label>
                    </div>
                </div>

                <!-- 3. Dimensi & Variabel -->
                <div class="p-3.5 bg-gray-50/70 rounded-xl border border-gray-200">
                    <div class="text-xs font-bold text-gray-800 mb-2">3. Dimensi Analitik</div>
                    <div class="space-y-1.5 text-xs text-gray-700">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="metrics[]" value="financial" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span>Metrik Finansial & ROAS</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="metrics[]" value="ctr_cpc" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span>Metrik Interaksi & CTR/CPC</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="metrics[]" value="clustering" checked
                                class="text-[#741C25] focus:ring-[#741C25] rounded">
                            <span>Klastering K-Means & Algoritma</span>
                        </label>
                    </div>
                </div>

                <!-- 4. Format Keluaran -->
                <div class="p-3.5 bg-gray-50/70 rounded-xl border border-gray-200">
                    <div class="text-xs font-bold text-gray-800 mb-2">4. Format Dokumen</div>
                    <div class="space-y-1.5 text-xs text-gray-700">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="format" value="view" checked
                                class="text-[#741C25] focus:ring-[#741C25]">
                            <span class="font-bold text-[#741C25]">PDF Visual Laporan Resmi</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="format" value="csv" class="text-[#741C25] focus:ring-[#741C25]">
                            <span>CSV Data Mentah (.CSV)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end">
                <button type="submit"
                    class="px-5 py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-md transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-download"></i>
                    <span>Buat & Unduh Laporan Sekarang</span>
                </button>
            </div>
        </form>
    </div>

    <!-- RIWAYAT & ARSIP DOKUMEN TERUNDUH -->
    <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Riwayat & Arsip Dokumen Terunduh</h3>
                <p class="text-xs text-gray-500">Daftar arsip laporan yang telah digenerate oleh tim analis data dan
                    otomatisasi internal</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead
                    class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">
                            Nama Dokumen Laporan
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(document name)</div>
                        </th>
                        <th class="py-3 px-3">
                            Kategori
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(category)</div>
                        </th>
                        <th class="py-3 px-3">
                            Periode Data
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(date period)</div>
                        </th>
                        <th class="py-3 px-3">
                            Dibuat Oleh
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(author)</div>
                        </th>
                        <th class="py-3 px-3">
                            Ukuran
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(size)</div>
                        </th>
                        <th class="py-3 px-3">
                            Format
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(type)</div>
                        </th>
                        <th class="py-3 px-3">
                            Tanggal Dibuat
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(generated at)</div>
                        </th>
                        <th class="py-3 px-3 text-center">
                            Aksi
                            <div class="text-[9px] text-gray-400 font-normal italic lowercase">(action)</div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($archives as $arc)
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="py-3.5 px-4 font-bold text-gray-900">
                                <div class="flex items-center gap-2">
                                    <i
                                        class="fa-regular {{ $arc->format === 'PDF' ? 'fa-file-pdf text-red-600' : 'fa-file-excel text-emerald-600' }} text-base"></i>
                                    <div>
                                        <span>{{ $arc->document_name }}</span>
                                        <div class="text-[10px] text-gray-400 font-normal">ID: {{ $arc->document_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-700">
                                    {{ $arc->category }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-gray-600">{{ $arc->period_data }}</td>
                            <td class="py-3.5 px-3 font-medium text-gray-800">{{ $arc->created_by }}</td>
                            <td class="py-3.5 px-3 font-mono text-gray-500">{{ $arc->file_size }}</td>
                            <td class="py-3.5 px-3 font-bold text-gray-900">{{ $arc->format }}</td>
                            <td class="py-3.5 px-3 text-gray-500 whitespace-nowrap">
                                {{ $arc->generated_at ? $arc->generated_at->translatedFormat('d M Y, H:i') : '-' }} WIB</td>
                            <td class="py-3.5 px-3 text-center">
                                <a href="{{ route('reports.generate', ['type' => 'executive', 'format' => 'view']) }}"
                                    target="_blank" class="p-1.5 text-gray-500 hover:text-[#741C25] rounded-lg text-xs"
                                    title="Lihat Laporan">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-gray-400">Belum ada riwayat dokumen yang terunduh.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- STANDARDISASI FORMAT & INTEGRITAS DATA DOKUMEN -->
    <div class="p-4 bg-white rounded-2xl border border-gray-200 text-xs text-gray-500 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-shield-halved text-[#741C25]"></i>
            <span>
                <strong>Standardisasi Format & Integritas Data Dokumen:</strong> Seluruh laporan memuat identifikasi
                watermark resmi <strong>Pasta Nafisa - Ads Intelligence Hub</strong>, segel audit kriptografis, serta
                validasi waktu untuk mencegah manipulasi.
            </span>
        </div>
        <span class="font-mono text-[10px] text-gray-400">Watermark ID: PN-AUTH-2024-X7</span>
    </div>
@endsection