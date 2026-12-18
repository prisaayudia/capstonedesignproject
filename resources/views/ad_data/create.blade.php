@extends('layouts.app')

@section('title', 'Input Data Iklan')
@section('header-title', 'Form Input Data Iklan Baru')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <a href="{{ route('ad-data.index') }}" class="hover:text-brand-maroon">Data Iklan</a>
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Input Data</span>
@endsection

@section('content')
    <div class="max-w-4xl mx-auto" x-data="{
            spend: {{ json_encode(old('actual_spend', 0)) }},
            revenue: {{ json_encode(old('revenue', 0)) }},
            impressions: {{ json_encode(old('impressions', 0)) }},
            clicks: {{ json_encode(old('clicks', 0)) }},
            orders: {{ json_encode(old('orders', 0)) }},
            budget: {{ json_encode(old('budget', 3000000)) }},
            startDate: '{{ old('start_date', date('Y-m-01')) }}',
            endDate: '{{ old('end_date', date('Y-m-t')) }}',
            reportDate: '{{ old('report_date', date('Y-m-d')) }}',
            importLoading: false,
            importError: '',
            importSummary: null,
            showPreviewRows: false,
            get numSpend() { return window.parseFlexibleNum(this.spend); },
            get numRevenue() { return window.parseFlexibleNum(this.revenue); },
            get numImpressions() { return window.parseFlexibleNum(this.impressions); },
            get numClicks() { return window.parseFlexibleNum(this.clicks); },
            get numOrders() { return window.parseFlexibleNum(this.orders); },
            get numBudget() { return window.parseFlexibleNum(this.budget); },
            get ctr() { return this.numImpressions > 0 ? ((this.numClicks / this.numImpressions) * 100).toFixed(2) : '0.00'; },
            get cpc() { return this.numClicks > 0 ? Math.round(this.numSpend / this.numClicks).toLocaleString('id-ID') : '0'; },
            get roas() { return this.numSpend > 0 ? (this.numRevenue / this.numSpend).toFixed(2) : '0.00'; },
            get cpr() { return this.numOrders > 0 ? Math.round(this.numSpend / this.numOrders).toLocaleString('id-ID') : '0'; },
            get cvr() { return this.numClicks > 0 ? ((this.numOrders / this.numClicks) * 100).toFixed(2) : '0.00'; },
            async handleImportFile(event) {
                const file = event.target.files[0];
                if (!file) return;
                await this.uploadAndParse(file);
            },
            async handleDrop(event) {
                const file = event.dataTransfer.files[0];
                if (!file) return;
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
                await this.uploadAndParse(file);
            },
            async uploadAndParse(file) {
                this.importLoading = true;
                this.importError = '';
                try {
                    const formData = new FormData();
                    formData.append('import_file', file);
                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const res = await fetch('{{ route('ad-data.parse-file') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        body: formData
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        this.importError = data.message || 'Gagal memproses file CSV/Excel.';
                        this.importSummary = null;
                        return;
                    }
                    this.importSummary = data;
                    this.spend = Number(data.totals?.actual_spend ?? 0);
                    this.revenue = Number(data.totals?.revenue ?? 0);
                    this.impressions = Number(data.totals?.impressions ?? 0);
                    this.clicks = Number(data.totals?.clicks ?? 0);
                    this.orders = Number(data.totals?.orders ?? 0);
                    if (Number(data.totals?.budget ?? 0) > 0) {
                        this.budget = Number(data.totals.budget);
                    } else if (this.spend > 0) {
                        this.budget = this.spend;
                    }
                    if (data.start_date) this.startDate = data.start_date;
                    if (data.end_date) this.endDate = data.end_date;
                    if (data.report_date) this.reportDate = data.report_date;
                } catch (e) {
                    this.importError = 'Terjadi kesalahan jaringan saat membaca file.';
                    this.importSummary = null;
                } finally {
                    this.importLoading = false;
                }
            },
            clearImportedFile() {
                this.importSummary = null;
                this.importError = '';
                this.showPreviewRows = false;
                if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            }
        }">

        <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Formulir Input Data Iklan Multi-Kanal</h2>
                    <p class="text-xs text-gray-700 mt-0.5">
                        Masukkan data kampanye iklan Pasta Nafisa. Seluruh metrik akan otomatis disinkronkan ke Dasbor,
                        Analisis Iklan, Perbandingan Platform, dan Klasterisasi K-Means.
                    </p>
                </div>
                <a href="{{ route('ad-data.index') }}"
                    class="px-3.5 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold">
                    Kembali
                </a>
            </div>

            <form method="POST" action="{{ route('ad-data.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                <input type="hidden" name="use_imported_file" :value="importSummary ? '1' : '0'">

                <!-- Section Impor File CSV / Excel (Otomatis Isi Semua Data) -->
                <div class="p-4 rounded-2xl border-2 border-dashed border-[#E8CFCF] bg-[#FFF9F9]/70 hover:border-[#741C25]/50 transition-colors"
                    @dragover.prevent @drop.prevent="handleDrop($event)">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                        <h3 class="text-xs font-bold text-[#741C25] uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#741C25]"></span>
                            Impor Cepat File CSV / Excel
                            <span class="text-[10px] font-semibold bg-white text-[#741C25] border border-red-200 px-2 py-0.5 rounded-full normal-case">Tidak perlu isi data lain jika unggah file</span>
                        </h3>
                        <a href="{{ route('ad-data.sample-template') }}"
                            class="text-[11px] font-semibold text-[#741C25] hover:underline inline-flex items-center gap-1">
                            <i class="fa-solid fa-download text-[10px]"></i>
                            <span>Unduh Contoh CSV</span>
                        </a>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div
                                class="w-10 h-10 rounded-xl bg-white border border-red-100 text-[#741C25] flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-file-excel text-base" x-show="!importLoading"></i>
                                <i class="fa-solid fa-spinner fa-spin text-base" x-show="importLoading" style="display: none;"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-gray-900">
                                    Unggah laporan iklan berformat CSV atau Excel (.csv, .xlsx, .xls)
                                </div>
                                <p class="text-[11px] text-gray-600 mt-0.5 leading-relaxed">
                                    Menghitung otomatis total <strong>Daily/Monthly/Yearly</strong>, <strong>Local Ad Spend (IDR)</strong>, <strong>Ad Generated Sales</strong>, <strong>Impressions</strong>, <strong>Clicks</strong>, dan <strong>Ad Generated Orders</strong>, serta mengambil <strong>Advertiser Budget (IDR)</strong> sebagai anggaran kampanye awal&ndash;akhir (bukan ditotal). Jika file sudah diunggah, langsung klik Simpan tanpa perlu mengisi kolom lainnya.
                                </p>
                            </div>
                        </div>

                        <label
                            class="px-4 py-2 bg-white hover:bg-[#741C25] text-[#741C25] hover:text-white border border-[#741C25]/30 rounded-xl text-xs font-bold shadow-2xs transition-colors cursor-pointer shrink-0 text-center">
                            <i class="fa-solid fa-upload mr-1.5"></i>
                            <span>Pilih File CSV / Excel</span>
                            <input type="file" name="import_file" x-ref="fileInput" @change="handleImportFile($event)"
                                accept=".csv,.xlsx,.xls,.txt" class="sr-only">
                        </label>
                    </div>

                    <!-- Error Feedback -->
                    <div x-show="importError" style="display: none;"
                        class="mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation shrink-0"></i>
                        <span x-text="importError"></span>
                    </div>

                    <!-- Parsed Summary Preview -->
                    <div x-show="importSummary" style="display: none;"
                        class="mt-3 p-3.5 rounded-xl bg-white border border-emerald-200 space-y-2.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                                    <i class="fa-solid fa-circle-check mr-1"></i> Siap Disimpan Tanpa Isi Data Lain
                                </span>
                                <span class="font-bold text-gray-900" x-text="importSummary?.file_name"></span>
                                <span class="text-gray-700"
                                    x-text="'(' + (importSummary?.row_count || 0) + ' baris · Periode: ' + (importSummary?.period_granularity || 'Daily') + ')'"></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="submit"
                                    class="px-3.5 py-1.5 bg-[#741C25] hover:bg-[#58141B] text-white rounded-lg text-[11px] font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>Simpan Langsung</span>
                                </button>
                                <button type="button" @click="showPreviewRows = !showPreviewRows"
                                    class="text-[11px] font-semibold text-[#741C25] hover:underline cursor-pointer">
                                    <span x-text="showPreviewRows ? 'Tutup Rincian' : 'Rincian Baris'"></span>
                                </button>
                                <button type="button" @click="clearImportedFile()"
                                    class="text-[11px] font-semibold text-gray-700 hover:text-rose-600 cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <div class="text-[11px] text-gray-600 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>Rentang Tanggal: <strong class="text-gray-900" x-text="(importSummary?.start_date || '-') + ' s/d ' + (importSummary?.end_date || '-')"></strong></span>
                            <span>&bull;</span>
                            <span>Anggaran Iklan (Awal&ndash;Akhir): <strong class="text-gray-900" x-text="'Rp ' + numBudget.toLocaleString('id-ID')"></strong></span>
                            <span>&bull;</span>
                            <span>Total Biaya: <strong class="text-gray-900" x-text="'Rp ' + numSpend.toLocaleString('id-ID')"></strong></span>
                            <span>&bull;</span>
                            <span>Total Penjualan: <strong class="text-emerald-700" x-text="'Rp ' + numRevenue.toLocaleString('id-ID')"></strong></span>
                            <span>&bull;</span>
                            <span>ROAS: <strong class="text-[#741C25]" x-text="roas + 'x'"></strong></span>
                        </div>

                        <!-- Scrollable Row Breakdown Table -->
                        <div x-show="showPreviewRows" style="display: none;"
                            class="max-h-52 overflow-y-auto border border-gray-100 rounded-lg">
                            <table class="w-full text-left text-[11px]">
                                <thead class="bg-gray-50 text-gray-600 font-bold border-b border-gray-100">
                                    <tr>
                                        <th class="py-1.5 px-2.5">Daily/Monthly/Yearly</th>
                                        <th class="py-1.5 px-2 text-right" x-show="importSummary?.has_budget_column">Advertiser Budget</th>
                                        <th class="py-1.5 px-2 text-right">Local Ad Spend</th>
                                        <th class="py-1.5 px-2 text-right">Ad Generated Sales</th>
                                        <th class="py-1.5 px-2 text-right">Impressions</th>
                                        <th class="py-1.5 px-2 text-right">Clicks</th>
                                        <th class="py-1.5 px-2 text-right">Ad Generated Orders</th>
                                        <th class="py-1.5 px-2.5 text-right">ROAS</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="(r, idx) in (importSummary?.rows || [])" :key="idx">
                                        <tr>
                                            <td class="py-1.5 px-2.5 font-medium text-gray-800" x-text="r.period_label"></td>
                                            <td class="py-1.5 px-2 text-right" x-show="importSummary?.has_budget_column" x-text="'Rp ' + Number(r.budget || 0).toLocaleString('id-ID')"></td>
                                            <td class="py-1.5 px-2 text-right" x-text="'Rp ' + Number(r.actual_spend).toLocaleString('id-ID')"></td>
                                            <td class="py-1.5 px-2 text-right font-semibold text-emerald-700" x-text="'Rp ' + Number(r.revenue).toLocaleString('id-ID')"></td>
                                            <td class="py-1.5 px-2 text-right" x-text="Number(r.impressions).toLocaleString('id-ID')"></td>
                                            <td class="py-1.5 px-2 text-right" x-text="Number(r.clicks).toLocaleString('id-ID')"></td>
                                            <td class="py-1.5 px-2 text-right font-semibold" x-text="Number(r.orders).toLocaleString('id-ID')"></td>
                                            <td class="py-1.5 px-2.5 text-right font-bold text-[#741C25]" x-text="Number(r.roas).toFixed(2) + 'x'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Section 1: Informasi Kampanye -->
                <div class="pt-4 border-t border-gray-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <h3 class="text-xs font-bold text-[#741C25] uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#741C25]"></span>
                            1. Identitas Kampanye &amp; Platform Pemasaran
                        </h3>
                        <span x-show="importSummary" style="display: none;"
                            class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                            Opsional — otomatis terisi jika dikosongkan
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Platform Selector with Logos -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-2">
                                Pilih Platform Pemasaran <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(marketing
                                    platform)</span>
                            </label>
                            <div class="grid grid-cols-3 gap-3">
                                @foreach($platforms as $p)
                                    @php
                                        $isSelected = old('platform_id') == $p->id || (!old('platform_id') && $loop->first);
                                    @endphp
                                    <label
                                        class="relative cursor-pointer flex flex-col items-center justify-center p-3 rounded-xl border-2 transition-all hover:border-[#741C25]/50 bg-white shadow-2xs group has-[:checked]:border-[#741C25] has-[:checked]:bg-red-50/30 has-[:checked]:ring-2 has-[:checked]:ring-[#741C25]/20">
                                        <input type="radio" name="platform_id" value="{{ $p->id }}" {{ $isSelected ? 'checked' : '' }} :required="!importSummary" class="sr-only">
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
                                Nama Kampanye <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(campaign name)</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" :required="!importSummary"
                                :placeholder="importSummary ? 'Otomatis dari nama file &amp; platform jika dikosongkan' : 'Contoh: Pasta Mentai Weekend Feast'"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Produk / Menu -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Produk / Menu yang Diiklankan <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(advertised
                                    product/menu)</span>
                            </label>
                            <input type="text" name="product_menu" value="{{ old('product_menu') }}" :required="!importSummary"
                                :placeholder="importSummary ? 'Otomatis jika dikosongkan' : 'Contoh: Spaghetti Carbonara Supreme'"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Tujuan Kampanye -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tujuan Kampanye <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(campaign
                                    objective)</span>
                            </label>
                            <input type="text" name="objective"
                                value="{{ old('objective', 'Meningkatkan Penjualan Menu Signature') }}" :required="!importSummary"
                                placeholder="Contoh: Promo Bundling Malam"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <!-- Target Segment -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Target Audiens / Wilayah
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(target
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
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(search keywords /
                                    query)</span>
                            </label>
                            <input type="text" name="search_query" value="{{ old('search_query') }}"
                                placeholder="Contoh: pasta enak, spageti murah, mentai gofood"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                            <span class="text-[10px] text-gray-700 mt-1 block">Kata kunci pencarian yang memicu kemunculan
                                iklan di aplikasi makanan.</span>
                        </div>

                        <!-- Tanggal Laporan Harian -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tanggal Laporan (Harian)
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(report date)</span>
                            </label>
                            <input type="date" name="report_date" x-model="reportDate"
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
                                Tanggal Mulai <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(start date)</span>
                            </label>
                            <input type="date" name="start_date" x-model="startDate" :required="!importSummary"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Tanggal Berakhir <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(end date)</span>
                            </label>
                            <input type="date" name="end_date" x-model="endDate" :required="!importSummary"
                                class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                Anggaran Iklan (IDR) <span class="text-red-500" x-show="!importSummary">*</span>
                                <span class="text-[10px] text-gray-700 font-normal italic lowercase">(advertiser
                                    budget)</span>
                            </label>
                            <input type="text" inputmode="decimal" name="budget" x-model="budget" :required="!importSummary"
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
                            class="text-[11px] font-medium text-gray-700 bg-gray-100 px-2.5 py-0.5 rounded-full border border-gray-200">Opsional
                            / Bisa Dikosongkan</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Biaya Iklan
                                (IDR)</label>
                            <div class="text-[9px] text-gray-700 italic lowercase mb-1">(actual spend)</div>
                            <input type="text" inputmode="decimal" name="actual_spend" x-model="spend" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Pendapatan
                                (IDR)</label>
                            <div class="text-[9px] text-gray-700 italic lowercase mb-1">(gross revenue / omzet)</div>
                            <input type="text" inputmode="decimal" name="revenue" x-model="revenue" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-emerald-700">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Tayangan</label>
                            <div class="text-[9px] text-gray-700 italic lowercase mb-1">(impressions)</div>
                            <input type="text" inputmode="numeric" name="impressions" x-model="impressions" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Jumlah
                                Klik</label>
                            <div class="text-[9px] text-gray-700 italic lowercase mb-1">(clicks / lalu lintas)</div>
                            <input type="text" inputmode="numeric" name="clicks" x-model="clicks" placeholder="0"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 uppercase mb-0.5">Jumlah
                                Pesanan</label>
                            <div class="text-[9px] text-gray-700 italic lowercase mb-1">(total orders)</div>
                            <input type="text" inputmode="numeric" name="orders" x-model="orders" placeholder="0"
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
                            <span class="text-[9px] text-gray-700 italic">Nilai otomatis berubah saat input diganti</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center text-xs">
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Rasio Klik (CTR)</div>
                                <div class="font-extrabold text-[#741C25] text-sm my-0.5" x-text="ctr + '%'"></div>
                                <div class="text-[9px] text-gray-700 border-t border-gray-100 pt-1 font-mono">Rumus: (Klik /
                                    Tayangan) &times; 100%</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Biaya per Klik (CPC)</div>
                                <div class="font-extrabold text-gray-800 text-sm my-0.5" x-text="'Rp ' + cpc"></div>
                                <div class="text-[9px] text-gray-700 border-t border-gray-100 pt-1 font-mono">Rumus: Biaya /
                                    Klik</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Imbal Hasil (ROAS)</div>
                                <div class="font-black text-emerald-700 text-sm my-0.5" x-text="roas + 'x'"></div>
                                <div class="text-[9px] text-gray-700 border-t border-gray-100 pt-1 font-mono">Rumus:
                                    Pendapatan / Biaya</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Biaya per Pesanan (CPR)</div>
                                <div class="font-extrabold text-gray-800 text-sm my-0.5" x-text="'Rp ' + cpr"></div>
                                <div class="text-[9px] text-gray-700 border-t border-gray-100 pt-1 font-mono">Rumus: Biaya /
                                    Pesanan</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-xl border border-red-100 shadow-xs">
                                <div class="text-[11px] font-bold text-gray-700">Konversi Pesanan (CVR)</div>
                                <div class="font-extrabold text-blue-700 text-sm my-0.5" x-text="cvr + '%'"></div>
                                <div class="text-[9px] text-gray-700 border-t border-gray-100 pt-1 font-mono">Rumus:
                                    (Pesanan / Klik) &times; 100%</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Catatan Tambahan -->
                <div class="pt-4 border-t border-gray-100">
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                        Catatan Kampanye
                        <span class="text-[10px] text-gray-700 font-normal italic lowercase">(optional notes)</span>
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