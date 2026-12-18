@extends('layouts.app')

@section('title', 'Laporan Terpadu & Ekspor Data')
@section('header-title', 'Pusat Laporan & Rekapitulasi Multi-Kanal')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Laporan</span>
@endsection

@section('content')
    <!-- HEADER BANNER LAPORAN TERPADU -->
    <div class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-red-100 text-[#741C25] text-[10px]">
                        Laporan Terpadu Multi-Kanal
                    </span>
                    <span class="text-gray-700">&bull;</span>
                    <span class="text-gray-700">Periode aktif: <strong>{{ $range['label'] }}</strong></span>
                </div>
                <h2 class="text-xl font-bold text-gray-900 tracking-tight">Pusat Laporan &amp; Rekapitulasi Multi-Kanal</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
                <a href="{{ route('reports.generate', ['period' => $preset, 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'platform' => $platformCode, 'campaign_id' => $campaignId, 'format' => 'view']) }}"
                   target="_blank"
                   onclick="setTimeout(() => window.location.reload(), 1200)"
                   class="px-4 py-2.5 rounded-xl bg-[#741C25] hover:bg-[#58141B] text-white font-bold flex items-center gap-2 shadow-xs transition-colors">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>Unduh / Cetak PDF</span>
                </a>
                <a href="{{ route('reports.generate', ['period' => $preset, 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'platform' => $platformCode, 'campaign_id' => $campaignId, 'format' => 'csv']) }}"
                   onclick="setTimeout(() => window.location.reload(), 1200)"
                   class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold flex items-center gap-2 shadow-xs transition-colors">
                    <i class="fa-solid fa-file-csv"></i>
                    <span>Unduh CSV</span>
                </a>
            </div>
        </div>
    </div>

    <!-- FILTER PENGUNDUHAN DOKUMEN LAPORAN -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-filter text-[#741C25]"></i>
                <span>Filter Laporan &amp; Pengunduhan Dokumen</span>
            </h3>
            <a href="{{ route('reports.index') }}" class="text-xs text-gray-700 hover:text-[#741C25] font-semibold">
                <i class="fa-solid fa-rotate-right mr-1"></i> Reset Filter
            </a>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <!-- Rentang Tanggal -->
                <div class="lg:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-regular fa-calendar text-[#741C25] mr-1"></i> Rentang Tanggal
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="date" name="start_date" value="{{ request('start_date', $range['start_date']) }}"
                               class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25]">
                        <span class="text-xs text-gray-700 font-bold shrink-0">s/d</span>
                        <input type="date" name="end_date" value="{{ request('end_date', $range['end_date']) }}"
                               class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25]">
                    </div>
                </div>

                <!-- Platform -->
                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-store text-[#741C25] mr-1"></i> Platform
                    </label>
                    <select name="platform" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25]">
                        <option value="all" {{ $platformCode === 'all' ? 'selected' : '' }}>Semua Platform</option>
                        @foreach($platforms as $p)
                            <option value="{{ $p->code }}" {{ $platformCode === $p->code ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Event / Kampanye -->
                <div class="lg:col-span-3">
                    <label class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-bullhorn text-[#741C25] mr-1"></i> Event / Kampanye
                    </label>
                    <select name="campaign_id" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:ring-1 focus:ring-[#741C25]">
                        <option value="all" {{ empty($campaignId) || $campaignId === 'all' ? 'selected' : '' }}>Semua Kampanye</option>
                        @foreach($allCampaigns as $camp)
                            <option value="{{ $camp->id }}" {{ (string) $campaignId === (string) $camp->id ? 'selected' : '' }}>
                                {{ $camp->name }} ({{ $camp->platform->name ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit Filter -->
                <div class="lg:col-span-2">
                    <button type="submit"
                            class="w-full px-4 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer transition-colors">
                        Terapkan Filter
                    </button>
                </div>
            </div>

            <!-- Preset Cepat -->
            <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-gray-100 text-xs">
                <span class="text-[11px] font-semibold text-gray-700 mr-1">Preset Cepat:</span>
                @foreach(['all' => 'Semua Periode', 'this_month' => 'Bulan Ini', 'last_month' => 'Bulan Lalu', '30d' => '30 Hari', '7d' => '7 Hari'] as $pKey => $pLabel)
                    <a href="{{ route('reports.index', ['period' => $pKey, 'platform' => $platformCode, 'campaign_id' => $campaignId]) }}"
                       class="px-2.5 py-1 rounded-lg font-semibold border transition-colors {{ $preset === $pKey ? 'bg-[#741C25] text-white border-[#741C25]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>
        </form>
    </div>

    <!-- PRATINJAU ISI LAPORAN TERPADU (SESUAI FILTER) -->
    <div class="bg-white rounded-2xl p-5 border border-[#F2E4E4] shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-gray-100">
            <div>
                <h3 class="text-base font-bold text-gray-900">Pratinjau Ringkasan Laporan</h3>
                <p class="text-xs text-gray-700">Data di bawah ini akan otomatis tercetak pada dokumen PDF atau CSV yang Anda unduh</p>
            </div>
            <span class="text-xs font-bold text-[#741C25] bg-red-50 px-3 py-1 rounded-full border border-red-100">
                {{ $campaigns->count() }} Kampanye Tercakup
            </span>
        </div>

        <!-- 4 KPI Ringkasan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                <div class="text-[10px] text-gray-700 font-bold uppercase">Total Biaya Iklan</div>
                <div class="text-lg font-black text-gray-900 mt-0.5">{{ \App\Services\KpiService::formatRupiah($kpi['spend']) }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
                <div class="text-[10px] text-emerald-700 font-bold uppercase">Total Pendapatan Iklan</div>
                <div class="text-lg font-black text-emerald-700 mt-0.5">{{ \App\Services\KpiService::formatRupiah($kpi['revenue']) }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                <div class="text-[10px] text-gray-700 font-bold uppercase">Total Pesanan &amp; CTR</div>
                <div class="text-lg font-black text-gray-900 mt-0.5">{{ number_format($kpi['orders'], 0, ',', '.') }} <span class="text-xs font-semibold text-gray-700">({{ $kpi['ctr'] }}%)</span></div>
            </div>
            <div class="p-3.5 rounded-xl bg-[#FFF1ED] border border-red-200">
                <div class="text-[10px] text-[#741C25] font-bold uppercase">Rata-Rata ROAS</div>
                <div class="text-lg font-black text-[#741C25] mt-0.5">{{ $kpi['roas'] }}x</div>
            </div>
        </div>

        <!-- Tabel Ringkas Kampanye dalam Laporan -->
        <div class="overflow-x-auto border border-gray-100 rounded-xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-[#FFF9F9] border-b border-[#F2E4E4] text-[11px] font-bold text-gray-600 uppercase">
                        <th class="py-2.5 px-4">Kampanye</th>
                        <th class="py-2.5 px-4">Platform</th>
                        <th class="py-2.5 px-4 text-right">Biaya Iklan</th>
                        <th class="py-2.5 px-4 text-right">Pendapatan</th>
                        <th class="py-2.5 px-4 text-right">Pesanan</th>
                        <th class="py-2.5 px-4 text-right">ROAS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($campaigns as $c)
                        <tr class="hover:bg-gray-50/60">
                            <td class="py-2.5 px-4 font-bold text-gray-900">{{ $c->name }}</td>
                            <td class="py-2.5 px-4 text-gray-600">{{ $c->platform->name ?? '-' }}</td>
                            <td class="py-2.5 px-4 text-right text-gray-700">{{ \App\Services\KpiService::formatRupiah($c->spend) }}</td>
                            <td class="py-2.5 px-4 text-right font-bold text-emerald-700">{{ \App\Services\KpiService::formatRupiah($c->revenue) }}</td>
                            <td class="py-2.5 px-4 text-right">{{ number_format($c->orders, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-4 text-right font-extrabold text-[#741C25]">{{ $c->roas }}x</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-700">Tidak ada data kampanye pada filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIWAYAT UNDUHAN / ARSIP LAPORAN -->
    <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Riwayat Dokumen yang Pernah Diunduh</h3>
                <p class="text-xs text-gray-700">Catatan ekspor laporan PDF maupun CSV</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-[11px] font-bold text-gray-600 uppercase">
                        <th class="py-2.5 px-4">Kode &amp; Nama Dokumen</th>
                        <th class="py-2.5 px-4">Periode &amp; Filter</th>
                        <th class="py-2.5 px-4">Dibuat Oleh</th>
                        <th class="py-2.5 px-4 text-center">Format &amp; Ukuran</th>
                        <th class="py-2.5 px-4 text-right">Waktu Dibuat (WIB)</th>
                        <th class="py-2.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($archives as $arc)
                        <tr class="hover:bg-gray-50/70">
                            <td class="py-2.5 px-4">
                                <div class="font-semibold text-gray-900">{{ $arc->document_name }}</div>
                                <div class="text-[10px] font-mono text-gray-700">{{ $arc->document_code }}</div>
                            </td>
                            <td class="py-2.5 px-4 text-gray-600">{{ $arc->period_data }}</td>
                            <td class="py-2.5 px-4 text-gray-600">{{ $arc->created_by }}</td>
                            <td class="py-2.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $arc->format === 'CSV' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-[#741C25]' }}">
                                    {{ $arc->format }}
                                </span>
                                <span class="text-[10px] text-gray-700 block mt-0.5">{{ $arc->file_size }}</span>
                            </td>
                            <td class="py-2.5 px-4 text-right text-gray-600">
                                @if($arc->generated_at)
                                    <div class="font-medium">{{ $arc->generated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</div>
                                    <div class="text-[10px] text-gray-700">{{ $arc->generated_at->diffForHumans() }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-2.5 px-4 text-center">
                                <form method="POST" action="{{ route('reports.archive.destroy', $arc) }}" onsubmit="return confirm('Hapus riwayat dokumen ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 p-1 rounded cursor-pointer" title="Hapus Riwayat">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-700">Belum ada dokumen laporan yang diunduh.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($archives->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $archives->links() }}
            </div>
        @endif
    </div>
@endsection
