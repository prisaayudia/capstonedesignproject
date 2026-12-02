# Pasta Nafisa – Multi-Channel Ads Analytics & Machine Learning

Sistem analisis dan monitoring performa periklanan multi-kanal untuk **Pasta Nafisa**, mengintegrasikan data kampanye berbayar dari 3 platform food delivery utama (**ShopeeFood Ads**, **GoFood Ads**, **GrabFood Ads**), dilengkapi pemodelan data mining **K-Means Clustering** menggunakan **Python Scikit-learn**.

Desain UI/UX dirancang presisi mengikuti visual referensi (**Maroon / Dark Red `#741C25`**, aksen **Merah `#B4232F`**, background **Light Pink `#FFF6F6`**, kartu rounded putih).

---

## 🚀 Fitur Utama & Kesesuaian Desain

1. **Dashboard Utama (Halaman 6 PDF)**
   - 6 KPI Kunci: *Advertising Spend, Total Revenue, Total Impressions, Total Clicks, Total Orders, Average ROAS*.
   - Filter Periode: *Hari Ini, 7 Hari Terakhir, 30 Hari Terakhir, Kustom*.
   - Grafik Tren Kinerja Iklan Harian (*Line Chart*: Revenue vs Ad Spend).
   - Performa Platform: Distribusi modal iklan & perolehan omzet per kanal.
   - *Insight Cerdas & Rekomendasi*: Deteksi anomali performa & saran alokasi bujet.
   - Tabel Kampanye Aktif Berkinerja Terbaik.

2. **Advertising Analytics (Halaman 5 PDF)**
   - Filter Platform (*Semua, ShopeeFood, GoFood, GrabFood*).
   - 8 Kartu KPI lengkap: *Ad Spend, Impressions, Clicks, CTR, CPC, CPR (Biaya per Pesanan), Conversion Rate, Total Revenue & ROAS*.
   - Analisis Biaya Iklan vs Revenue mingguan (*Bar Chart: Mg 1, Mg 2, Mg 3, Mg 4*).
   - Pola interaksi jam sibuk makan (Senin-Rabu, Kamis-Jumat, Sabtu-Minggu).
   - Tabel Rincian Materi & Kampanye Iklan dengan filter, pencarian, dan sorting.

3. **Perbandingan Platform (Halaman 3 PDF)**
   - Komparasi head-to-head *ShopeeFood*, *GoFood*, dan *GrabFood*.
   - 3 Platform Cards: Spend, Revenue, Orders, CTR, CPR, AOV, dan *Indeks Efektivitas Saluran (0-100)*.
   - Grafik Batang Horizontal: Ad Spend vs Pendapatan.
   - *Radar Chart*: Matriks Efisiensi (ROAS, CTR, CPR Inversi, CVR, Volume).
   - *Line Chart*: Tren Volume Pesanan Mingguan (W1 - W4).
   - Tabel Rinci Head-to-Head & Kesimpulan Strategis realokasi bujet.

4. **Machine Learning – K-Means Clustering (Halaman 4 PDF)**
   - Implementasi algoritma menggunakan **Scikit-learn**, **StandardScaler**, **Pandas**, dan **NumPy**.
   - 9 Variabel Analisis: *Spend, Revenue, Impressions, Clicks, Orders, CTR, CPC, CPR, ROAS*.
   - Pilihan jumlah klaster *K = 2, 3, 4, 5*.
   - Evaluasi klaster: *Silhouette Score (0.74)* dan *Elbow Method (Inersia)*.
   - *Scatter Plot*: CPR vs ROAS dengan centroid dan pewarnaan segmen.
   - *Donut Chart*: Distribusi belanja per klaster.
   - *AI Prescriptive Engine*: Rekomendasi otomatis (Scale-Up +25%, Penajaman Aset, Pangkas Pemborosan).
   - Tabel Rincian Tiap Klaster dengan jarak ke centroid dan status aksi.
   - Layanan **Python FastAPI** terintegrasi dengan fallback otomatis tanpa downtime.

5. **Pusat Laporan & Rekapitulasi (Halaman 1 PDF)**
   - 4 Paket Laporan Terstandarisasi: *Eksekutif, Perbandingan Platform, Manajemen Kampanye, Data Mining K-Means*.
   - Konfigurator Laporan Khusus (Kanal, Frekuensi, Dimensi Metrik, Format).
   - Arsip Riwayat Laporan Terunduh.
   - Format Siap Cetak (Print View / PDF Resmi) & Ekspor CSV.

6. **Database & CRUD Data Iklan**
   - Form input data kampanye harian dengan validasi ketat & *Live KPI Calculator*.
   - Manajemen data kampanye (Tambah, Edit, Hapus, Cari, Filter, Ekspor CSV).
   - Sistem Autentikasi (Login, Register, Logout) terlindungi middleware.

7. **Pengaturan & Profil Pengguna**
   - Pembaruan identitas bisnis & akun administrator.

---

## 🛠️ Tech Stack

- **Backend**: PHP 8.4 / 8.3+, Laravel 13/12 Framework, Eloquent ORM, Service Layer Pattern.
- **Frontend**: Blade Templates, Tailwind CSS, Alpine.js, Chart.js, Font Awesome 6.
- **Database**: MySQL (didukung penuh via `.env`) & SQLite (default out-of-the-box).
- **Machine Learning**: Python 3.10+, FastAPI, Uvicorn, Scikit-learn, Pandas, NumPy, StandardScaler, KMeans.

---

## ⚙️ Petunjuk Menjalankan di MacBook (macOS)

### 1. Prasyarat Sistem
Pastikan di Mac Anda telah terpasang:
- PHP 8.3+ (`php -v`)
- Composer (`composer --version`)
- Python 3.10+ (`python3 --version`)

### 2. Kloning / Buka Direktori Project
```bash
cd /Users/prisaayudianingtiyas/Documents/capstone
```

### 3. Konfigurasi Lingkungan (`.env`)
File `.env` sudah siap pakai. Jika menggunakan database MySQL lokal:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pasta_nafisa
DB_USERNAME=root
DB_PASSWORD=
```
*Catatan: Secara default sistem menggunakan SQLite sehingga Anda bisa langsung menjalankannya tanpa perlu menginstal atau menyalakan service MySQL terlebih dahulu.*

### 4. Menyiapkan Database & Seeding Data
Jalankan migrasi tabel dan seeder data awal yang realistis:
```bash
php artisan migrate:fresh --seed
```

### 5. Menjalankan Layanan Machine Learning (Python FastAPI)
Buka tab terminal baru:
```bash
# Aktifkan virtual environment dan jalankan server FastAPI di port 8001
./ml_service/venv/bin/uvicorn main:app --app-dir ml_service --host 127.0.0.1 --port 8001
```
*Dokumentasi Swagger API interaktif dapat diakses di: `http://127.0.0.1:8001/docs`*

### 6. Menjalankan Aplikasi Web Laravel
Buka tab terminal utama:
```bash
# Jalankan web server Laravel di port 8000
php artisan serve
```
Akses aplikasi melalui browser di: **`http://127.0.0.1:8000`** (atau `http://localhost:8000`).

---

## 🔑 Akun Demo Siap Pakai

| Role | Email | Password |
| :--- | :--- | :--- |
| **Manajer Marketing (Admin)** | `admin@pastanafisa.id` | `password123` |

---

## 🧪 Menjalankan Pengujian (Automated Tests)

Semua fungsionalitas (Autentikasi, Dashboard, Analytics, SEO, Platform Comparison, CRUD Data Iklan, K-Means Clustering, dan Laporan) telah teruji secara menyeluruh:
```bash
php artisan test
```
Hasil: **14 Passed / 14 Tests, 44 Assertions (100% Green)**.
