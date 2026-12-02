@extends('layouts.app')

@section('title', 'Input Data Iklan')
@section('header-title', 'Form Input Data Iklan Baru')

@section('breadcrumbs')
    <span class="text-gray-400">/</span>
    <a href="{{ route('ad-data.index') }}" class="hover:text-brand-maroon">Data Iklan</a>
    <span class="text-gray-400">/</span>
    <span class="text-gray-700">Input Data</span>
@endsection

@section('content')
    <div class="max-w-4xl mx-auto" x-data="{
            spend: {{ old('actual_spend', 0) }},
            revenue: {{ old('revenue', 0) }},
            impressions: {{ old('impressions', 0) }},
            clicks: {{ old('clicks', 0) }},
            orders: {{ old('orders', 0) }},
            get ctr() { return this.impressions > 0 ? ((this.clicks / this.impressions) * 100).toFixed(2) : '0.00'; },
            get cpc() { return this.clicks > 0 ? (this.spend / this.clicks).toFixed(0) : '0'; },
            get roas() { return this.spend > 0 ? (this.revenue / this.spend).toFixed(2) : '0.00'; },
            get cpr() { return this.orders > 0 ? (this.spend / this.orders).toFixed(0) : '0'; },
            get cvr() { return this.clicks > 0 ? ((this.orders / this.clicks) * 100).toFixed(2) : '0.00'; }
        }">

        <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Formulir Input Data Iklan Multi-Kanal</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Masukkan data kampanye iklan Pasta Nafisa. Seluruh metrik akan otomatis disinkronkan ke Dasbor,
                        Analisis Iklan, Perbandingan Platform, dan Klasterisasi K-Means.
                    </p>
                </div>
                <a href="{{ route('ad-data.index') }}"
                    class="px-3.5 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold">
                    Kembali
                </a>
            </div>

            <form method="POST" action="{{ route('ad-data.store') }}" class="space-y-6">
                @csrf

                <!-- Section 1: Informasi Kampanye -->
                <div>
                    <h3 class="text-xs font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#741C25]"></span>
                        1. Identitas Kampanye & Platform Pemasaran
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Platform Selector with Logos -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-2">
                                Pilih Platform Pemasaran <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(marketing
                                    platform)</span>
                            </label>
                            <div class="grid grid-cols-3 gap-3">
                                @foreach($platforms as $p)
                                    @php
                                        $isSelected = old('platform_id') == $p->id || (!old('platform_id') && $loop->first);
                                    @endphp
                                    <label
                                        class="relative cursor-pointer flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all hover:border-[#741C25]/50 bg-white shadow-2xs group has-[:checked]:border-[#741C25] has-[:checked]:bg-red-50/30 has-[:checked]:ring-2 has-[:checked]:ring-[#741C25]/20">
                                        <input type="radio" name="platform_id" value="{{ $p->id }}" {{ $isSelected ? 'checked' : '' }} required class="sr-only">
                                        <div
                                            class="w-12 h-12 rounded-xl overflow-hidden mb-1 shadow-sm {{ $p->code === 'grabfood' ? 'bg-[#00B14F] flex items-center justify-center' : '' }}">
                                            <img src="{{ $p->logo }}" alt="{{ $p->name }}"
                                                class="{{ $p->code === 'grabfood' ? 'w-9 h-9 object-contain' : 'w-full h-full object-cover' }}">
                                        </div>
                                        <span class="text-xs font-bold text-gray-900">{{ $p->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Nama Kampanye -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Nama Kampanye <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(campaign name)</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                placeholder="Contoh: Pasta Mentai Weekend Feast"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Produk / Menu -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Produk / Menu yang Diiklankan <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(advertised
                                    product/menu)</span>
                            </label>
                            <input type="text" name="product_menu" value="{{ old('product_menu') }}" required
                                placeholder="Contoh: Spaghetti Carbonara Supreme"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Tujuan Kampanye -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tujuan Kampanye <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(campaign
                                    objective)</span>
                            </label>
                            <input type="text" name="objective"
                                value="{{ old('objective', 'Meningkatkan Penjualan Menu Signature') }}" required
                                placeholder="Contoh: Promo Bundling Malam"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Target Segment -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Target Audiens / Wilayah
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(target
                                    audience/location)</span>
                            </label>
                            <input type="text" name="target_audience"
                                value="{{ old('target_audience', 'Segmen Pelajar & Pekerja Muda') }}"
                                placeholder="Contoh: Radius 5km Outlet Tebet"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Query / Kata Kunci Pencarian Tambahan -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Kata Kunci / Query Pencarian Iklan
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(search keywords /
                                    query)</span>
                            </label>
                            <input type="text" name="search_query" value="{{ old('search_query') }}"
                                placeholder="Contoh: pasta enak, spageti murah, mentai gofood"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                            <span class="text-[10px] text-gray-500 mt-1 block">Kata kunci pencarian yang memicu kemunculan
                                iklan di aplikasi makanan.</span>
                        </div>

                        <!-- Tanggal Laporan Harian -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tanggal Laporan (Harian)
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(report date)</span>
                            </label>
                            <input type="date" name="report_date" value="{{ old('report_date', date('Y-m-d')) }}"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Jadwal & Anggaran -->
                <div class="pt-4 border-t border-gray-100">
                    <h3 class="text-xs font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#741C25]"></span>
                        2. Jadwal Periode & Alokasi Anggaran
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tanggal Mulai <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(start date)</span>
                            </label>
                            <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-01')) }}" required
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tanggal Berakhir <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(end date)</span>
                            </label>
                            <input type="date" name="end_date" value="{{ old('end_date', date('Y-m-t')) }}" required
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Anggaran Kampanye (IDR) <span class="text-red-500">*</span>
                                <span class="text-[10px] text-gray-400 font-normal italic lowercase">(campaign
                                    budget)</span>
                            </label>
                            <input type="number" step="1000" name="budget" value="{{ old('budget', 3000000) }}" required
                                placeholder="Contoh: 3000000"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold focus:ring-1 focus:ring-[#741C25]">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Data Metrik Aktual -->
                <div class="pt-4 border-t border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold text-[#741C25] uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#741C25]"></span>
                            3. Metrik Aktual Performa Iklan
                        </h3>
                        <span
                            class="text-[11px] font-medium text-gray-500 bg-gray-100 px-2.5 py-0.5 rounded-full border border-gray-200">Opsional
                            / Bisa Dikosongkan</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Biaya Iklan
                                (IDR)</label>
                            <div class="text-[9px] text-gray-400 italic lowercase mb-1">(actual spend)</div>
                            <input type="number" step="100" name="actual_spend" x-model.number="spend" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Pendapatan
                                (IDR)</label>
                            <div class="text-[9px] text-gray-400 italic lowercase mb-1">(gross revenue / omzet)</div>
                            <input type="number" step="100" name="revenue" x-model.number="revenue" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-emerald-700">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Tayangan</label>
                            <div class="text-[9px] text-gray-400 italic lowercase mb-1">(impressions)</div>
                            <input type="number" name="impressions" x-model.number="impressions" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Jumlah
                                Klik</label>
                            <div class="text-[9px] text-gray-400 italic lowercase mb-1">(clicks / lalu lintas)</div>
                            <input type="number" name="clicks" x-model.number="clicks" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Jumlah
                                Pesanan</label>
                            <div class="text-[9px] text-gray-400 italic lowercase mb-1">(total orders)</div>
                            <input type="number" name="orders" x-model.number="orders" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-[#741C25]">
                        </div>
                    </div>

                    <!-- Live Auto-Calculated KPI Preview Box with Formulas -->
                    <div class="mt-4 p-4 rounded-xl bg-[#FFF1ED] border border-red-200">
                        <div class="flex items-center justify-between mb-2">
                            <div
                                class="text-[10px] font-bold uppercase tracking-wider text-[#741C25] flex items-center gap-1.5">
                                <i class="fa-solid fa-calculator"></i> Kalkulasi Otomatis KPI & Formula Perhitungan
                                Real-Time:
                            </div>
                            <span class="text-[9px] text-gray-500 italic">Nilai otomatis berubah saat input diganti</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center text-xs">
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Rasio Klik (CTR)</div>
                                <div class="font-extrabold text-[#741C25] text-sm my-0.5" x-text="ctr + '%'"></div>
                                <div class="text-[9px] text-gray-400 border-t border-gray-100 pt-1 font-mono">Rumus: (Klik /
                                    Tayangan) &times; 100%</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Biaya per Klik (CPC)</div>
                                <div class="font-extrabold text-gray-800 text-sm my-0.5" x-text="'Rp ' + cpc"></div>
                                <div class="text-[9px] text-gray-400 border-t border-gray-100 pt-1 font-mono">Rumus: Biaya /
                                    Klik</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Imbal Hasil (ROAS)</div>
                                <div class="font-black text-emerald-700 text-sm my-0.5" x-text="roas + 'x'"></div>
                                <div class="text-[9px] text-gray-400 border-t border-gray-100 pt-1 font-mono">Rumus:
                                    Pendapatan / Biaya</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Biaya per Pesanan (CPR)</div>
                                <div class="font-extrabold text-gray-800 text-sm my-0.5" x-text="'Rp ' + cpr"></div>
                                <div class="text-[9px] text-gray-400 border-t border-gray-100 pt-1 font-mono">Rumus: Biaya /
                                    Pesanan</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Konversi Pesanan (CVR)</div>
                                <div class="font-extrabold text-blue-700 text-sm my-0.5" x-text="cvr + '%'"></div>
                                <div class="text-[9px] text-gray-400 border-t border-gray-100 pt-1 font-mono">Rumus:
                                    (Pesanan / Klik) &times; 100%</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Catatan Tambahan -->
                <div class="pt-4 border-t border-gray-100">
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                        Catatan Kampanye
                        <span class="text-[10px] text-gray-400 font-normal italic lowercase">(optional notes)</span>
                    </label>
                    <textarea name="notes" rows="3"
                        placeholder="Catatan opsional mengenai performa atau penyesuaian materi iklan..."
                        class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">{{ old('notes') }}</textarea>
                </div>

                <!-- Submit -->
                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('ad-data.index') }}"
                        class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-6 py-2.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-md transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Data Kampanye</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection