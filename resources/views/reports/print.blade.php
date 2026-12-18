<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $docTitle }} - Pasta Nafisa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; font-size: 11pt; }
            .page-break { page-break-after: always; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 p-4 sm:p-8 font-sans antialiased">

    <!-- Top floating print button -->
    <div class="no-print max-w-4xl mx-auto mb-4 flex items-center justify-between p-3 bg-white rounded-xl shadow-xs border border-gray-200">
        <div class="text-xs text-gray-700">
            Pratinjau Dokumen Resmi &bull; Siap Dicetak atau Disimpan sebagai PDF
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-4 py-2 bg-[#741C25] hover:bg-[#58141B] text-white rounded-lg text-xs font-bold shadow-xs flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-semibold">
                Tutup
            </button>
        </div>
    </div>

    <!-- Official Report Sheet -->
    <div class="max-w-4xl mx-auto bg-white p-8 sm:p-12 rounded-2xl shadow-lg border border-gray-200">
        <!-- Letterhead / Header -->
        <div class="flex items-center justify-between pb-6 border-b-2 border-[#741C25] mb-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white border border-gray-200 p-1 flex items-center justify-center overflow-hidden shadow-xs">
                    <img src="{{ asset('images/logo-pasta-nafisa.jpg') }}" alt="Pasta Nafisa" class="w-full h-full object-contain">
                </div>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-gray-900 leading-tight">PASTA NAFISA</h1>
                    <div class="text-xs uppercase font-bold text-[#741C25] tracking-widest">Multi-Channel Ads Analytics Hub</div>
                    <div class="text-xs text-gray-700">PT Nafisa Boga Nusantara &bull; Divisi Pemasaran Digital & Pertumbuhan</div>
                </div>
            </div>
            <div class="text-right text-xs text-gray-700">
                <div class="font-bold text-gray-900">{{ $docTitle }}</div>
                <div>Periode: <strong>{{ $range['label'] }}</strong></div>
                <div>Tanggal Cetak: {{ date('d F Y') }}</div>
                <div class="font-mono text-[10px] text-gray-700 mt-1">Ref: PN-REP-{{ date('Ymd-His') }}</div>
            </div>
        </div>

        <!-- 1. Ringkasan Eksekutif & KPI Kunci -->
        <div class="mb-8">
            <h2 class="text-sm font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#741C25]"></span>
                1. Ringkasan Kinerja & KPI Utama
            </h2>

            <div class="grid grid-cols-4 gap-3 p-4 bg-gray-50 rounded-xl border border-gray-200 text-center mb-4 text-xs">
                <div>
                    <div class="text-[10px] text-gray-700 font-semibold">TOTAL AD SPEND</div>
                    <div class="text-base font-black text-gray-900 mt-1">{{ \App\Services\KpiService::formatRupiah($kpi['spend']) }}</div>
                </div>
                <div>
                    <div class="text-[10px] text-gray-700 font-semibold">TOTAL OMZET (REVENUE)</div>
                    <div class="text-base font-black text-emerald-700 mt-1">{{ \App\Services\KpiService::formatRupiah($kpi['revenue']) }}</div>
                </div>
                <div>
                    <div class="text-[10px] text-gray-700 font-semibold">TOTAL PESANAN (ORDERS)</div>
                    <div class="text-base font-black text-gray-900 mt-1">{{ number_format($kpi['orders'], 0, ',', '.') }} Porsi</div>
                </div>
                <div>
                    <div class="text-[10px] text-gray-700 font-semibold">RETURN ON AD SPEND (ROAS)</div>
                    <div class="text-base font-black text-[#741C25] mt-1">{{ $kpi['roas'] }}x</div>
                </div>
            </div>

            <div class="grid grid-cols-4 gap-3 text-xs text-gray-700">
                <div class="p-2.5 bg-white border border-gray-200 rounded-lg">
                    <span class="text-gray-700">Impressions:</span>
                    <strong class="float-right">{{ number_format($kpi['impressions'], 0, ',', '.') }}</strong>
                </div>
                <div class="p-2.5 bg-white border border-gray-200 rounded-lg">
                    <span class="text-gray-700">Total Clicks:</span>
                    <strong class="float-right">{{ number_format($kpi['clicks'], 0, ',', '.') }}</strong>
                </div>
                <div class="p-2.5 bg-white border border-gray-200 rounded-lg">
                    <span class="text-gray-700">CTR:</span>
                    <strong class="float-right text-emerald-600">{{ $kpi['ctr'] }}%</strong>
                </div>
                <div class="p-2.5 bg-white border border-gray-200 rounded-lg">
                    <span class="text-gray-700">Cost/Order (CPR):</span>
                    <strong class="float-right">Rp {{ number_format($kpi['cpr'], 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        <!-- 2. Breakdown Head-to-Head Per Platform -->
        <div class="mb-8">
            <h2 class="text-sm font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#741C25]"></span>
                2. Audit Komparasi Platform (ShopeeFood, GoFood, GrabFood)
            </h2>

            <table class="w-full text-xs text-left border border-gray-200 rounded-lg overflow-hidden">
                <thead class="bg-gray-100 font-bold text-gray-700 border-b border-gray-200">
                    <tr>
                        <th class="py-2.5 px-3">Platform</th>
                        <th class="py-2.5 px-3">Ad Spend</th>
                        <th class="py-2.5 px-3">Gross Revenue</th>
                        <th class="py-2.5 px-3">Orders</th>
                        <th class="py-2.5 px-3">CTR</th>
                        <th class="py-2.5 px-3">CPR</th>
                        <th class="py-2.5 px-3">ROAS</th>
                        <th class="py-2.5 px-3">Efektivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($platformData['platforms'] as $code => $p)
                    <tr>
                        <td class="py-2.5 px-3 font-bold text-gray-900">
                            <div class="flex items-center gap-2">
                                @if($code === 'grabfood')
                                    <span class="w-5 h-5 rounded overflow-hidden inline-flex items-center justify-center shrink-0 bg-[#00B14F]">
                                        <img src="{{ $p['platform']->logo ?? asset('images/logo-' . $code . '.png') }}" alt="GrabFood" class="w-4 h-4 object-contain">
                                    </span>
                                @else
                                    <span class="w-5 h-5 rounded overflow-hidden inline-block shrink-0">
                                        <img src="{{ $p['platform']->logo ?? asset('images/logo-' . $code . '.jpeg') }}" alt="" class="w-full h-full object-cover">
                                    </span>
                                @endif
                                <span>{{ $p['platform']->name }}</span>
                            </div>
                        </td>
                        <td class="py-2.5 px-3">{{ \App\Services\KpiService::formatRupiah($p['metrics']['spend']) }}</td>
                        <td class="py-2.5 px-3 font-bold text-emerald-700">{{ \App\Services\KpiService::formatRupiah($p['metrics']['revenue']) }}</td>
                        <td class="py-2.5 px-3">{{ number_format($p['metrics']['orders'], 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3">{{ $p['metrics']['ctr'] }}%</td>
                        <td class="py-2.5 px-3">Rp {{ number_format($p['metrics']['cpr'], 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 font-black text-[#741C25]">{{ $p['metrics']['roas'] }}x</td>
                        <td class="py-2.5 px-3">{{ $p['effectiveness_index'] }} / 100</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- 3. Rincian Kampanye Terfilter -->
        <div class="mb-8">
            <h2 class="text-sm font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#741C25]"></span>
                3. Rincian Kampanye Iklan ({{ $topCampaigns->count() }} Kampanye)
            </h2>
            <table class="w-full text-xs text-left border border-gray-200 rounded-lg overflow-hidden">
                <thead class="bg-gray-100 font-bold text-gray-700 border-b border-gray-200">
                    <tr>
                        <th class="py-2 px-3">Kampanye</th>
                        <th class="py-2 px-3">Platform</th>
                        <th class="py-2 px-3 text-right">Biaya</th>
                        <th class="py-2 px-3 text-right">Omzet</th>
                        <th class="py-2 px-3 text-right">Pesanan</th>
                        <th class="py-2 px-3 text-right">ROAS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($topCampaigns as $c)
                    <tr>
                        <td class="py-2 px-3 font-bold text-gray-900">{{ $c->name }}</td>
                        <td class="py-2 px-3">{{ $c->platform->name ?? '-' }}</td>
                        <td class="py-2 px-3 text-right">{{ \App\Services\KpiService::formatRupiah($c->spend) }}</td>
                        <td class="py-2 px-3 text-right font-bold text-emerald-700">{{ \App\Services\KpiService::formatRupiah($c->revenue) }}</td>
                        <td class="py-2 px-3 text-right">{{ number_format($c->orders, 0, ',', '.') }}</td>
                        <td class="py-2 px-3 text-right font-black text-[#741C25]">{{ $c->roas }}x</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-4 text-center text-gray-700">Tidak ada kampanye pada filter ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 4. Ringkasan Rekomendasi & Klasterisasi K-Means -->
        @if(isset($recommendations) && $recommendations->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-sm font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#741C25]"></span>
                4. Ringkasan Rekomendasi Per Platform
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                @foreach($recommendations as $rec)
                <div class="p-3 bg-gray-50 rounded-xl border border-gray-200">
                    <div class="font-bold text-gray-900">{{ $rec->platform->name ?? 'Platform' }} ({{ $rec->status }})</div>
                    <div class="text-[11px] text-[#741C25] font-bold">Skor: {{ $rec->health_score }}/100 &bull; {{ $rec->cluster_name }}</div>
                    <div class="text-[11px] text-gray-600 mt-1">{{ $rec->action_title }}</div>
                </div>
                @endforeach
            </div>
        </div>
        @elseif($latestClustering)
        <div class="mb-8">
            <h2 class="text-sm font-bold text-[#741C25] uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#741C25]"></span>
                4. Segmentasi Algoritma K-Means (K={{ $latestClustering->k_value }})
            </h2>

            <div class="grid grid-cols-3 gap-3 mb-3 text-xs">
                @foreach($latestClustering->clusters_summary ?? [] as $cSum)
                <div class="p-3 bg-gray-50 rounded-xl border border-gray-200">
                    <div class="font-bold text-gray-900 mb-1">{{ $cSum['cluster_name'] }}</div>
                    <div class="text-[11px] text-gray-600">Populasi: <strong>{{ $cSum['count'] }} Kampanye</strong></div>
                    <div class="text-[11px] text-emerald-700">Rata-rata ROAS: <strong>{{ $cSum['avg_roas'] }}x</strong></div>
                    <div class="text-[11px] text-gray-700">Rata-rata CPR: <strong>Rp {{ number_format($cSum['avg_cpr'], 0, ',', '.') }}</strong></div>
                    <div class="text-[10px] text-gray-700 mt-2 font-medium">Aksi: {{ $cSum['action_recommendation'] }}</div>
                </div>
                @endforeach
            </div>
            <div class="text-[11px] text-gray-700 italic">
                Evaluasi model: Silhouette Score <strong>{{ $latestClustering->silhouette_score }}</strong> &bull; Inersia <strong>{{ $latestClustering->inertia }}</strong>.
            </div>
        </div>
        @endif

        <!-- 4. Tanda Tangan & Persetujuan -->
        <div class="mt-12 pt-8 border-t border-gray-200 grid grid-cols-2 text-center text-xs">
            <div>
                <div class="text-gray-700 mb-16">Disusun & Dianalisis Oleh:</div>
                <div class="font-bold text-gray-900 uppercase underline">{{ auth()->user()->name ?? 'Nafisa Admin' }}</div>
                <div class="text-gray-700">{{ auth()->user()->role ?? 'Manajer Marketing & Pertumbuhan' }}</div>
            </div>
            <div>
                <div class="text-gray-700 mb-16">Disetujui & Divalidasi Oleh:</div>
                <div class="font-bold text-gray-900 uppercase underline">Dewan Direksi & Manajemen</div>
                <div class="text-gray-700">PT Nafisa Boga Nusantara</div>
            </div>
        </div>

        <!-- Footer watermark -->
        <div class="mt-8 text-center text-[10px] text-gray-700">
            Dokumen ini di-generate secara otomatis oleh Sistem Pasta Nafisa Ads Analytics Hub. Hak Cipta Dilindungi Undang-Undang.
        </div>
    </div>

</body>
</html>

