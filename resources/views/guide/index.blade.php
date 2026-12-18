@extends('layouts.app')

@section('title', 'Panduan Penggunaan Sistem')
@section('header-title', 'Panduan Penggunaan Sistem')

@section('breadcrumbs')
    <span class="text-gray-700">/</span>
    <span class="text-gray-700">Panduan </span>
@endsection

@section('content')
    @php
        $commPct = (int) round(($businessParam->commission_rate ?? 0.20) * 100);
        $hppPct = (int) round(($businessParam->hpp_rate ?? 0.35) * 100);
        $marginPct = max(5, 100 - $commPct - $hppPct);
        $breakeven = number_format($businessParam->roas_breakeven ?? 2.22, 2);

        $glossaryCategories = [
            'semua' => 'Semua',
            'dasar' => 'Dasar Iklan',
            'keuangan' => 'Keuangan & Laba',
            'performa' => 'Rasio & Biaya',
            'sistem' => 'Skor & Rekomendasi',
        ];

        $glossaryItems = [
            // --- KATEGORI 1: DASAR IKLAN (6) ---
            [
                'cat' => 'dasar',
                'title' => 'Tayangan',
                'en' => 'impressions',
                'badge' => 'Jumlah Tampil',
                'desc' => 'Berapa kali iklan Pasta Nafisa muncul di layar pengguna aplikasi (GoFood, GrabFood, atau ShopeeFood), meskipun pengguna tersebut belum tentu mengkliknya.',
            ],
            [
                'cat' => 'dasar',
                'title' => 'Klik / Lalu Lintas',
                'en' => 'clicks',
                'badge' => 'Minat Pembeli',
                'desc' => 'Jumlah sentuhan pengguna pada iklan yang muncul untuk melihat profil resto atau detail menu. Semakin relevan iklan Anda, semakin banyak klik yang didapat.',
            ],
            [
                'cat' => 'dasar',
                'title' => 'Pesanan',
                'en' => 'orders',
                'badge' => 'Hasil Penjualan',
                'desc' => 'Total porsi atau transaksi pembelian yang berhasil diselesaikan dan tercatat masuk dari pengguna yang mengklik iklan pada periode kampanye.',
            ],
            [
                'cat' => 'dasar',
                'title' => 'Biaya Iklan & Anggaran',
                'en' => 'ad spend & budget',
                'badge' => 'Modal Iklan',
                'desc' => '<strong>Anggaran (Budget):</strong> batas dana maksimal yang disiapkan di awal. <strong>Biaya Iklan (Spend):</strong> uang iklan yang benar-benar sudah terpakai untuk menayangkan kampanye.',
            ],
            [
                'cat' => 'dasar',
                'title' => 'Serapan Anggaran',
                'en' => 'budget utilization',
                'badge' => '(Biaya &divide; Anggaran) &times; 100%',
                'desc' => 'Persentase modal kampanye yang telah terpakai dibanding anggaran yang direncanakan. Nilai 100% berarti seluruh anggaran kampanye tersebut sudah terpakai penuh.',
            ],
            [
                'cat' => 'dasar',
                'title' => 'Kata Kunci & Target Audiens',
                'en' => 'search query & audience',
                'badge' => 'Penyasaran Iklan',
                'desc' => '<strong>Kata Kunci:</strong> kata pencarian pembeli di aplikasi (misal: <em>pasta mentai</em>) agar iklan muncul. <strong>Target Audiens:</strong> sasaran radius outlet atau segmen pembeli.',
            ],

            // --- KATEGORI 2: KEUANGAN & LABA (6) ---
            [
                'cat' => 'keuangan',
                'title' => 'Pendapatan Kotor / Omzet',
                'en' => 'gross revenue',
                'badge' => 'Total Penjualan',
                'desc' => 'Total nilai penjualan kotor yang datang dari iklan <strong>sebelum</strong> dipotong komisi aplikasi, modal bahan (HPP), dan biaya iklan. Jangan disamakan dengan profit bersih.',
            ],
            [
                'cat' => 'keuangan',
                'title' => 'AOV — Rata-Rata Pesanan',
                'en' => 'average order value',
                'badge' => 'Pendapatan &divide; Pesanan',
                'desc' => 'Rata-rata nominal belanja pembeli dalam satu kali pesan. Jika AOV tinggi, pembeli sering memesan beberapa menu sekaligus atau memilih paket <em>bundling</em>.',
            ],
            [
                'cat' => 'keuangan',
                'title' => 'Komisi Platform & HPP',
                'en' => 'commission & cost of goods',
                'badge' => 'Margin Bersih ' . $marginPct . '%',
                'desc' => '<strong>Komisi (' . $commPct . '%):</strong> potongan aplikasi antar-makanan. <strong>HPP (' . $hppPct . '%):</strong> modal bahan baku &amp; produksi. Sisa <strong>Margin Bersih (' . $marginPct . '%)</strong> dipakai untuk menutup biaya iklan &amp; menghasilkan laba.',
            ],
            [
                'cat' => 'keuangan',
                'title' => 'ROAS — Imbal Hasil Iklan',
                'en' => 'return on ad spend',
                'badge' => 'Pendapatan &divide; Biaya Iklan',
                'desc' => 'Berapa rupiah omzet yang kembali dari setiap Rp 1 biaya iklan. Contoh: ROAS <strong>3,00x</strong> berarti modal iklan Rp 100.000 menghasilkan omzet Rp 300.000.',
            ],
            [
                'cat' => 'keuangan',
                'title' => 'ROAS Impas',
                'en' => 'break-even roas',
                'badge' => '1 &divide; (1 &minus; Komisi &minus; HPP)',
                'highlight' => true,
                'desc' => 'Batas minimal agar iklan tidak merugi setelah dipotong komisi (' . $commPct . '%) dan HPP (' . $hppPct . '%). Nilai impas saat ini: <strong>' . $breakeven . 'x</strong>. Di bawah angka ini, iklan rugi secara bersih.',
            ],
            [
                'cat' => 'keuangan',
                'title' => 'Laba Bersih Iklan & ROI',
                'en' => 'net profit & return on investment',
                'badge' => '(Laba &divide; Biaya) &times; 100%',
                'desc' => '<strong>Laba Bersih:</strong> untung nyata dari rumus <code>(Omzet &times; ' . $marginPct . '%) &minus; Biaya Iklan</code>. <strong>ROI:</strong> persentase keuntungan bersih atas modal iklan. Angka minus menandakan rugi.',
            ],

            // --- KATEGORI 3: RASIO KINERJA & BIAYA (6) ---
            [
                'cat' => 'performa',
                'title' => 'CTR — Rasio Klik Tayang',
                'en' => 'click-through rate',
                'badge' => '(Klik &divide; Tayangan) &times; 100%',
                'desc' => 'Persentase orang yang mengklik iklan setelah melihatnya. Mengukur daya tarik foto menu, judul promo, dan kata kunci. Jika rendah, perbaiki gambar atau teks promo.',
            ],
            [
                'cat' => 'performa',
                'title' => 'CVR — Tingkat Konversi',
                'en' => 'conversion rate',
                'badge' => '(Pesanan &divide; Klik) &times; 100%',
                'desc' => 'Persentase klik yang benar-benar berlanjut menjadi pesanan. Jika klik ramai tetapi CVR rendah, cek harga menu, promo coret, stok kosong, atau ulasan toko.',
            ],
            [
                'cat' => 'performa',
                'title' => 'CPC & CPM',
                'en' => 'cost per click & cost per mille',
                'badge' => 'Biaya Klik &amp; 1k Tayang',
                'desc' => '<strong>CPC</strong> (<code>Biaya &divide; Klik</code>): biaya rata-rata untuk 1 klik. <strong>CPM</strong> (<code>(Biaya &divide; Tayangan) &times; 1.000</code>): biaya per 1.000 tayangan. Semakin kecil nilainya, semakin murah biaya tampil dan klik iklan.',
            ],
            [
                'cat' => 'performa',
                'title' => 'CPA / CPR — Biaya per Pesanan',
                'en' => 'cost per acquisition / result',
                'badge' => 'Biaya Iklan &divide; Pesanan',
                'desc' => 'Biaya iklan rata-rata untuk memperoleh <strong>1 pesanan</strong>. <strong>CPA Relatif</strong> membandingkan CPA suatu platform terhadap rata-rata platform lain (di bawah <code>1,0</code> berarti lebih hemat).',
            ],
            [
                'cat' => 'performa',
                'title' => 'Pangsa Biaya & Pendapatan',
                'en' => 'spend & revenue share',
                'badge' => 'Porsi (%) Platform',
                'desc' => 'Persentase porsi anggaran atau omzet satu platform dibanding total semua platform. Berguna untuk melihat apakah dana iklan mengalir ke platform penyumbang omzet terbesar.',
            ],
            [
                'cat' => 'performa',
                'title' => 'Pembanding Periode & % Pt',
                'en' => 'period comparison & percentage point',
                'badge' => 'Selisih Waktu',
                'desc' => 'Membandingkan periode aktif terhadap periode sebelumnya dengan durasi sama. Satuan <strong>% pt</strong> (<em>percentage point</em>) adalah selisih langsung dua persentase (misal 4% naik ke 5% = <code>+1% pt</code>).',
            ],

            // --- KATEGORI 4: SKOR & REKOMENDASI (3) ---
            [
                'cat' => 'sistem',
                'title' => 'Indeks Efektivitas Saluran',
                'en' => 'channel effectiveness score',
                'badge' => '40% ROAS · 30% CTR · 30% CPR',
                'desc' => 'Skor 0–100 di menu Perbandingan Platform yang menggabungkan efisiensi omzet (ROAS), daya tarik klik (CTR), dan murahnya biaya order (CPR). Makin mendekati 100 makin layak diprioritaskan.',
            ],
            [
                'cat' => 'sistem',
                'title' => 'Skor Kesehatan (0–100)',
                'en' => 'health score',
                'badge' => '40 / 25 / 15 / 10 / 10',
                'desc' => 'Rapor di menu Rekomendasi dari <strong>40%</strong> ROAS/Impas + <strong>25%</strong> ROI + <strong>15%</strong> CPA relatif + <strong>10%</strong> CTR + <strong>10%</strong> Tren 7 Hari. Skor 70+ sehat, 45–69 perlu optimasi, &lt;45 kurang sehat.',
            ],
            [
                'cat' => 'sistem',
                'title' => '6 Status Rekomendasi & Realokasi',
                'en' => 'decision rules & budget shift',
                'badge' => 'Batas &plusmn;20% &bull; Keyakinan',
                'desc' => '<strong>Skala:</strong> tambah bujet 10–20%. <strong>Pertahankan:</strong> lanjutkan. <strong>Optimasi:</strong> perbaiki visual/kata kunci/harga. <strong>Evaluasi:</strong> kurangi bujet s/d 20%. <strong>Hentikan:</strong> rugi berat (&lt;0,7&times; impas). <strong>Data Belum Cukup:</strong> klik/tayang masih minim. Simulasi memindah maksimal &plusmn;20% dengan total bujet tetap. <strong>Keyakinan</strong> menandakan kecukupan jumlah klik &amp; order.',
            ],
            [
                'cat' => 'sistem',
                'title' => 'Forecasting Biaya Iklan',
                'en' => 'spend outcome forecasting',
                'badge' => 'Prediksi Bujet Rencana',
                'desc' => 'Fitur simulasi untuk memperkirakan omzet, jumlah pesanan, klik, tayangan, ROAS, dan laba bersih dari nominal biaya iklan yang Anda tentukan berdasarkan pola data historis.',
            ],
            [
                'cat' => 'sistem',
                'title' => 'Titik Jenuh & Rentang Prediksi',
                'en' => 'diminishing returns & confidence band',
                'badge' => 'Konservatif &ndash; Optimis',
                'desc' => '<strong>Titik Jenuh</strong> adalah kondisi saat tambahan biaya iklan tidak lagi menaikkan omzet secepat di awal. <strong>Rentang Prediksi</strong> menampilkan batas bawah (<em>konservatif</em>) hingga batas atas (<em>optimis</em>) berdasar selisih akurasi historis (MAPE).',
            ],
        ];

        $glossaryIndex = collect($glossaryItems)->values()->map(function ($item, $idx) {
            return [
                'idx' => $idx,
                'cat' => $item['cat'],
                'search' => mb_strtolower(strip_tags($item['title'] . ' ' . ($item['en'] ?? '') . ' ' . ($item['badge'] ?? '') . ' ' . $item['desc'])),
            ];
        })->all();
    @endphp

    <script>
        function guideGlossaryState() {
            return {
                activeTab: 'alur',
                activeCategory: 'semua',
                searchQuery: '',
                glossaryIndex: @json($glossaryIndex),
                itemVisible(idx) {
                    const row = this.glossaryIndex[idx];
                    if (!row) return false;
                    const catOk = this.activeCategory === 'semua' || row.cat === this.activeCategory;
                    const q = this.searchQuery.trim().toLowerCase();
                    return catOk && (!q || row.search.includes(q));
                },
                get visibleCount() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.glossaryIndex.filter(row =>
                        (this.activeCategory === 'semua' || row.cat === this.activeCategory) &&
                        (!q || row.search.includes(q))
                    ).length;
                },
                countByCategory(cat) {
                    if (cat === 'semua') return this.glossaryIndex.length;
                    return this.glossaryIndex.filter(row => row.cat === cat).length;
                }
            };
        }
    </script>

    <div x-data="guideGlossaryState()" class="max-w-5xl mx-auto space-y-5">

        <!-- HEADER & TAB SWITCHER -->
        <div
            class="bg-white rounded-2xl px-6 py-5 border border-[#F2E4E4] shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                Materi Panduan Penggunaan Web Pasta Nafisa
            </h2>

            <div class="inline-flex p-1 bg-gray-100 rounded-xl border border-gray-200 self-start sm:self-auto">
                <button type="button" @click="activeTab = 'alur'"
                    :class="activeTab === 'alur' ? 'bg-white text-[#741C25] font-bold shadow-xs' : 'text-gray-600 hover:text-gray-900 font-medium'"
                    class="px-3.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-route text-[11px]"></i>
                    <span>1. Alur Penggunaan</span>
                </button>
                <button type="button" @click="activeTab = 'metrik'"
                    :class="activeTab === 'metrik' ? 'bg-white text-[#741C25] font-bold shadow-xs' : 'text-gray-600 hover:text-gray-900 font-medium'"
                    class="px-3.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-calculator text-[11px]"></i>
                    <span>2. Kamus Metrik &amp; Rumus</span>
                </button>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- TAB 1: ALUR PENGGUNAAN FITUR WEB (Clean Step List) -->
        <!-- ========================================================= -->
        <div x-show="activeTab === 'alur'" class="bg-white rounded-2xl border border-[#F2E4E4] shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="text-sm font-bold text-gray-900">Urutan Penggunaan Web (6 Langkah)</h3>
                <p class="text-xs text-gray-700 mt-0.5">Ikuti urutan ini agar angka di dashboard, grafik, dan rekomendasi
                    selalu akurat.</p>
            </div>

            <div class="divide-y divide-gray-100">
                <!-- Langkah 1 -->
                <div
                    class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FFF9F9]/50 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <span
                            class="w-7 h-7 rounded-full bg-[#741C25] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-gray-900">Input Data Iklan</h4>
                                <span
                                    class="text-[10px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">Admin
                                    Keuangan</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Masukkan data kampanye GoFood, GrabFood, dan ShopeeFood (nama kampanye, platform, rentang
                                tanggal, biaya iklan, pendapatan, tayangan, klik, dan pesanan).
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('ad-data.index') }}"
                        class="px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-[#741C25] text-[#741C25] hover:text-white border border-gray-200 hover:border-[#741C25] text-xs font-semibold transition-colors shrink-0 inline-flex items-center gap-1.5 self-end sm:self-center">
                        <span>Buka ({{ $campaignCount }})</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Langkah 2 -->
                <div
                    class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FFF9F9]/50 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <span
                            class="w-7 h-7 rounded-full bg-[#741C25] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-gray-900">Pantau Ringkasan di Dashboard</h4>
                                <span
                                    class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">Admin
                                    &amp; Owner</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Lihat gambaran menyeluruh tanpa filter (<em class="text-gray-700">all-time</em>): 6 KPI
                                utama, grafik perbandingan Biaya vs Pendapatan per platform, ringkasan ROAS, dan kampanye
                                terbaik.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('dashboard') }}"
                        class="px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-[#741C25] text-[#741C25] hover:text-white border border-gray-200 hover:border-[#741C25] text-xs font-semibold transition-colors shrink-0 inline-flex items-center gap-1.5 self-end sm:self-center">
                        <span>Buka</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Langkah 3 -->
                <div
                    class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FFF9F9]/50 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <span
                            class="w-7 h-7 rounded-full bg-[#741C25] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-gray-900">Bedah Kinerja di Analisis Iklan</h4>
                                <span
                                    class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">Admin
                                    &amp; Owner</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Gunakan filter tanggal, event/kampanye, platform, atau pencarian menu untuk memantau 8 KPI,
                                perbandingan periode sebelumnya, grafik mingguan, dan rincian kampanye.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('analytics.index') }}"
                        class="px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-[#741C25] text-[#741C25] hover:text-white border border-gray-200 hover:border-[#741C25] text-xs font-semibold transition-colors shrink-0 inline-flex items-center gap-1.5 self-end sm:self-center">
                        <span>Buka</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Langkah 4 -->
                <div
                    class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FFF9F9]/50 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <span
                            class="w-7 h-7 rounded-full bg-[#741C25] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-gray-900">Evaluasi Perbandingan Platform</h4>
                                <span
                                    class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">Admin
                                    &amp; Owner</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Bandingkan GoFood, GrabFood, dan ShopeeFood secara berdampingan untuk melihat pangsa omzet,
                                biaya per pesanan (CPR) terendah, serta skor efektivitas tertinggi.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('platform-comparison.index') }}"
                        class="px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-[#741C25] text-[#741C25] hover:text-white border border-gray-200 hover:border-[#741C25] text-xs font-semibold transition-colors shrink-0 inline-flex items-center gap-1.5 self-end sm:self-center">
                        <span>Buka</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Langkah 5 -->
                <div
                    class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FFF9F9]/50 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <span
                            class="w-7 h-7 rounded-full bg-[#741C25] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">5</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-gray-900">Baca Rekomendasi &amp; Simulasi Bujet</h4>
                                <span
                                    class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">Admin
                                    &amp; Owner</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Tinjau skor kesehatan (0–100), label klaster K-Means (<em>Bintang, Potensial, Boros, Tidak
                                    Aktif</em>), aksi anggaran, dan simulasi alokasi ±20%. Klik <strong>Lihat Detail Tren
                                    &amp; Rumus</strong> untuk transparansi hitungan.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('clustering.index') }}"
                        class="px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-[#741C25] text-[#741C25] hover:text-white border border-gray-200 hover:border-[#741C25] text-xs font-semibold transition-colors shrink-0 inline-flex items-center gap-1.5 self-end sm:self-center">
                        <span>Buka</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <!-- Langkah 6 -->
                <div
                    class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FFF9F9]/50 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <span
                            class="w-7 h-7 rounded-full bg-[#741C25] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">6</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-bold text-gray-900">Saring &amp; Unduh Laporan Resmi</h4>
                                <span
                                    class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">Admin
                                    &amp; Owner</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Pilih periode, platform, atau kampanye yang diinginkan, periksa pratinjaunya, lalu unduh
                                dalam format <strong>PDF</strong> atau <strong>CSV</strong>. Riwayat unduhan tercatat
                                otomatis beserta waktu WIB.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('reports.index') }}"
                        class="px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-[#741C25] text-[#741C25] hover:text-white border border-gray-200 hover:border-[#741C25] text-xs font-semibold transition-colors shrink-0 inline-flex items-center gap-1.5 self-end sm:self-center">
                        <span>Buka</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- TAB 2: KAMUS METRIK & RUMUS (Clean 2-Col Grid + Filter) -->
        <!-- ========================================================= -->
        <div x-show="activeTab === 'metrik'" style="display: none;"
            class="bg-white rounded-2xl p-6 border border-[#F2E4E4] shadow-xs space-y-4">
            <!-- Header & Search -->
            <div class="pb-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Cara Membaca Istilah &amp; Angka di Dalam Web</h3>
                    <p class="text-xs text-gray-700 mt-0.5">
                        Penjelasan praktis seluruh istilah iklan, keuangan, dan rekomendasi agar semua pengguna mudah memahaminya.
                    </p>
                </div>

                <div class="relative w-full sm:w-64 shrink-0">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-700 text-xs"></i>
                    <input type="text" x-model="searchQuery"
                        placeholder="Cari istilah (ROAS, HPP, AOV...)"
                        class="w-full pl-8 pr-8 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 placeholder:text-gray-500 focus:bg-white focus:ring-1 focus:ring-[#741C25] focus:border-[#741C25] outline-none">
                    <button type="button" x-show="searchQuery.length > 0" @click="searchQuery = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-700 hover:text-gray-700 text-xs cursor-pointer"
                        title="Hapus pencarian">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <!-- Category Filter Strip -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($glossaryCategories as $catKey => $catLabel)
                        <button type="button" @click="activeCategory = '{{ $catKey }}'"
                            :class="activeCategory === '{{ $catKey }}' ? 'bg-[#741C25] text-white border-[#741C25] font-semibold' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100 font-medium'"
                            class="px-3 py-1 rounded-lg text-[11px] border transition-colors cursor-pointer inline-flex items-center gap-1.5">
                            <span>{{ $catLabel }}</span>
                            <span class="text-[10px] opacity-90" x-text="'(' + countByCategory('{{ $catKey }}') + ')'"></span>
                        </button>
                    @endforeach
                </div>
                <div class="text-[11px] text-gray-700">
                    Menampilkan <strong class="text-gray-800" x-text="visibleCount"></strong> istilah
                </div>
            </div>

            <!-- Clean 2-Col Glossary Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs">
                @foreach($glossaryItems as $idx => $item)
                    @php
                        $isHighlight = !empty($item['highlight']);
                    @endphp
                    <div x-show="itemVisible({{ $idx }})"
                        class="p-4 rounded-xl space-y-1.5 {{ $isHighlight ? 'bg-[#FFF1ED]/60 border border-red-200' : 'border border-gray-200/80 hover:border-gray-300 transition-colors' }}">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <span class="font-bold {{ $isHighlight ? 'text-[#741C25]' : 'text-gray-900' }}">
                                {{ $item['title'] }}
                                @if(!empty($item['en']))
                                    <span class="text-gray-700 font-normal italic">({{ $item['en'] }})</span>
                                @endif
                            </span>
                            @if(!empty($item['badge']))
                                <span
                                    class="text-[10px] font-mono px-2 py-0.5 rounded shrink-0 {{ $isHighlight ? 'bg-white text-[#741C25] border border-red-200' : 'bg-gray-100 text-gray-700' }}">
                                    {!! $item['badge'] !!}
                                </span>
                            @endif
                        </div>
                        <p class="{{ $isHighlight ? 'text-gray-700' : 'text-gray-600' }} leading-relaxed">
                            {!! $item['desc'] !!}
                        </p>
                    </div>
                @endforeach
            </div>

            <!-- Empty Filter State -->
            <div x-show="visibleCount === 0" style="display: none;"
                class="py-8 text-center border border-dashed border-gray-200 rounded-xl">
                <p class="text-xs text-gray-700 mb-2">
                    Istilah "<span class="font-semibold text-gray-800" x-text="searchQuery"></span>" tidak ditemukan pada kategori ini.
                </p>
                <button type="button" @click="searchQuery = ''; activeCategory = 'semua'"
                    class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold cursor-pointer">
                    Tampilkan Semua Istilah
                </button>
            </div>
        </div>

@endsection