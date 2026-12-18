@extends('layouts.app')

@section('title', 'Data Iklan')
@section('header-title', 'Manajemen & Database Iklan')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Data Iklan</span>
@endsection

@section('header-actions')
    <a href="{{ route('ad-data.export', ['period' => $period ?? 'all']) }}"
        class="px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold shadow-xs flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-file-csv text-emerald-600"></i>
        <span>Unduh CSV</span>
        <span class="text-[10px] text-gray-700 font-normal">(Export)</span>
    </a>
    @if(auth()->user()?->isAdmin())
        <a href="{{ route('ad-data.create') }}"
            class="px-3.5 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-plus"></i>
            <span>+ Input Iklan Baru</span>
        </a>
    @else
        <span class="px-3 py-2 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl text-xs font-semibold">
            <i class="fa-regular fa-eye mr-1"></i> Mode Lihat (Owner)
        </span>
    @endif
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
        <!-- Header with Search & Filters -->
        <div class="p-5 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Koleksi Seluruh Kampanye Iklan Multi-Kanal</h3>
                @if(!empty($range))
                    <p class="text-xs text-gray-700">
                        <span class="text-[#741C25] font-semibold">Periode: {{ $range['label'] }}</span>
                    </p>
                @endif
            </div>

            <form method="GET" action="{{ route('ad-data.index') }}" class="flex flex-wrap items-center gap-2">
                <!-- Search query/campaign/keyword -->
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari kampanye, menu, kata kunci..."
                        class="pl-8 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-1 focus:ring-[#741C25] w-56">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-3 text-gray-700 text-xs"></i>
                </div>

                <!-- Filter Periode (Harian, Mingguan, Bulanan) -->
                <select name="period" onchange="this.form.submit()"
                    class="bg-gray-50 border border-gray-200 rounded-xl text-xs px-3 py-2 text-gray-700 font-semibold focus:ring-1 focus:ring-[#741C25]">
                    <option value="all" {{ ($period ?? 'all') === 'all' ? 'selected' : '' }}>Semua Periode (All)</option>
                    <option value="today" {{ ($period ?? '') === 'today' ? 'selected' : '' }}>Harian (Hari Ini / Daily)
                    </option>
                    <option value="7d" {{ ($period ?? '') === '7d' ? 'selected' : '' }}>Mingguan (7 Hari / Weekly)</option>
                    <option value="this_month" {{ ($period ?? '') === 'this_month' ? 'selected' : '' }}>Bulanan (Bulan Ini /
                        Monthly)</option>
                    <option value="30d" {{ ($period ?? '') === '30d' ? 'selected' : '' }}>30 Hari Terakhir</option>
                </select>

                <!-- Filter Platform -->
                <select name="platform_id" onchange="this.form.submit()"
                    class="bg-gray-50 border border-gray-200 rounded-xl text-xs px-3 py-2 text-gray-700">
                    <option value="">Semua Platform</option>
                    @foreach($platforms as $p)
                        <option value="{{ $p->id }}" {{ $platformId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>

                <!-- Filter Status -->
                <select name="status" onchange="this.form.submit()"
                    class="bg-gray-50 border border-gray-200 rounded-xl text-xs px-3 py-2 text-gray-700">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif (Active)</option>
                    <option value="paused" {{ $status === 'paused' ? 'selected' : '' }}>Dijeda (Paused)</option>
                    <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Selesai (Completed)</option>
                </select>

                <a href="{{ route('ad-data.index') }}" class="p-2 text-gray-700 hover:text-gray-600 rounded-lg text-xs"
                    title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead
                    class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-semibold text-gray-700 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3">
                            Kode
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(code)</div>
                        </th>
                        <th class="py-3 px-4">
                            Nama Kampanye
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(campaign name)</div>
                        </th>
                        <th class="py-3 px-3 whitespace-nowrap">
                            Rentang Tanggal
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(date range)</div>
                        </th>
                        <th class="py-3 px-3">
                            Platform
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(channel)</div>
                        </th>
                        <th class="py-3 px-3">
                            Menu Produk
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(product)</div>
                        </th>
                        <th class="py-3 px-3">
                            Kata Kunci / Query
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(search query)</div>
                        </th>
                        <th class="py-3 px-3">
                            Anggaran Iklan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(advertiser budget)</div>
                        </th>
                        <th class="py-3 px-3">
                            Biaya Iklan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(ad spend)</div>
                        </th>
                        <th class="py-3 px-3">
                            Pendapatan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(revenue)</div>
                        </th>
                        <th class="py-3 px-3">
                            Pesanan
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(orders)</div>
                        </th>
                        <th class="py-3 px-3">
                            Rasio Klik
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(ctr)</div>
                        </th>
                        <th class="py-3 px-3">
                            Imbal Hasil
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(roas)</div>
                        </th>
                        <th class="py-3 px-3">
                            Status
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(state)</div>
                        </th>
                        <th class="py-3 px-4 text-center">
                            Aksi
                            <div class="text-[9px] text-gray-700 font-normal italic lowercase">(action)</div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @forelse($campaigns as $c)
                        @php
                            $sp = (float) $c->adPerformances->sum('actual_spend');
                            $rv = (float) $c->adPerformances->sum('revenue');
                            $ord = (int) $c->adPerformances->sum('orders');
                            $imp = (int) $c->adPerformances->sum('impressions');
                            $clk = (int) $c->adPerformances->sum('clicks');
                            $ctr = $imp > 0 ? round(($clk / $imp) * 100, 2) : 0;
                            $roas = $sp > 0 ? round($rv / $sp, 2) : 0;
                        @endphp
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="py-3.5 px-3 font-mono font-bold text-gray-700">{{ $c->campaign_code }}</td>
                            <td class="py-3.5 px-4 font-semibold text-gray-900">
                                <div>{{ $c->name }}</div>
                                <div class="text-[10px] text-gray-700 font-normal">{{ $c->objective }}</div>
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap text-xs text-gray-600">
                                <div class="font-medium text-gray-800 flex items-center gap-1">
                                    <i class="fa-regular fa-calendar-days text-[10px] text-[#741C25]"></i>
                                    <span>{{ $c->start_date ? $c->start_date->translatedFormat('d M Y') : '-' }}</span>
                                </div>
                                <div class="text-[10px] text-gray-700 pl-3.5">
                                    s/d {{ $c->end_date ? $c->end_date->translatedFormat('d M Y') : '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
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
                            <td class="py-3.5 px-3 font-medium text-gray-800">{{ $c->product_menu }}</td>
                            <td class="py-3.5 px-3">
                                @if(!empty($c->search_query))
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[10px] font-mono border border-gray-200">
                                        <i class="fa-solid fa-magnifying-glass text-[9px] text-gray-700"></i>
                                        {{ $c->search_query }}
                                    </span>
                                @else
                                    <span class="text-gray-700 text-[11px]">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 font-medium text-gray-700">{{ \App\Services\KpiService::formatRupiah($c->budget) }}</td>
                            <td class="py-3.5 px-3 font-medium">{{ \App\Services\KpiService::formatRupiah($sp) }}</td>
                            <td class="py-3.5 px-3 font-bold text-emerald-700">{{ \App\Services\KpiService::formatRupiah($rv) }}
                            </td>
                            <td class="py-3.5 px-3">{{ number_format($ord, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 font-semibold">{{ $ctr }}%</td>
                            <td
                                class="py-3.5 px-3 font-black text-sm {{ $roas >= 4.5 ? 'text-emerald-600' : ($roas >= 4.0 ? 'text-blue-600' : 'text-amber-600') }}">
                                {{ $roas }}x
                            </td>
                            <td class="py-3.5 px-3">
                                @php
                                    $statusLabel = match ($c->status) {
                                        'active' => 'Aktif',
                                        'paused' => 'Dijeda',
                                        'completed' => 'Selesai',
                                        default => ucfirst($c->status)
                                    };
                                    $badgeClass = match ($c->status) {
                                        'active' => 'bg-emerald-100 text-emerald-800',
                                        'paused' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-gray-100 text-gray-700'
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $badgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if(auth()->user()?->isAdmin())
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('ad-data.edit', $c->id) }}"
                                            class="p-1.5 text-gray-700 hover:text-[#741C25] rounded-lg transition-colors"
                                            title="Edit Data">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <form method="POST" action="{{ route('ad-data.destroy', $c->id) }}"
                                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus kampanye ini?');"
                                            class="inline m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="p-1.5 text-gray-700 hover:text-red-600 rounded-lg transition-colors cursor-pointer"
                                                title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-gray-700 italic">Lihat Saja</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="py-12 text-center text-gray-700 bg-white">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i class="fa-solid fa-box-open text-3xl text-gray-700"></i>
                                    <div class="text-xs font-semibold text-gray-600">Tidak ada data kampanye yang cocok dengan
                                        filter.</div>
                                    <div class="text-[11px] text-gray-700">Silakan ubah filter periode atau kata kunci pencarian
                                        Anda.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($campaigns->hasPages())
            <div class="p-4 border-t border-gray-100 bg-gray-50/50">
                {{ $campaigns->links() }}
            </div>
        @endif
    </div>
@endsection