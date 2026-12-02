<?php

namespace Database\Seeders;

use App\Models\ReportArchive;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReportArchiveSeeder extends Seeder
{
    public function run(): void
    {
        $reports = [
            [
                'document_name' => 'Rekapitulasi Kinerja Iklan Bulanan - Oktober 2024.pdf',
                'document_code' => 'RPT-202410-0101',
                'category' => 'Eksekutif',
                'period_data' => '01 Okt - 31 Okt 2024',
                'created_by' => 'Otomatisasi Sistem',
                'file_size' => '3.4 MB',
                'format' => 'PDF',
                'generated_at' => Carbon::now()->subHours(2),
            ],
            [
                'document_name' => 'Audit Head-to-Head Platform Q4.xlsx',
                'document_code' => 'RPT-202410-0112',
                'category' => 'Komparasi',
                'period_data' => '01 Okt - 25 Okt 2024',
                'created_by' => 'Admin Strategis',
                'file_size' => '840 KB',
                'format' => 'XLSX',
                'generated_at' => Carbon::now()->subDay(),
            ],
            [
                'document_name' => 'Data Mentah Klasterisasi K-Means.csv',
                'document_code' => 'RPT-202410-0125',
                'category' => 'SEO & Data Mining',
                'period_data' => 'Bulan Oktober 2024',
                'created_by' => 'Marketing Lead',
                'file_size' => '1.2 MB',
                'format' => 'CSV',
                'generated_at' => Carbon::now()->subDays(2),
            ],
            [
                'document_name' => 'Laporan Mingguan Jam Makan Siang W4.pdf',
                'document_code' => 'RPT-202410-0144',
                'category' => 'Kampanye',
                'period_data' => '21 Okt - 27 Okt 2024',
                'created_by' => 'Otomatisasi Sistem',
                'file_size' => '2.1 MB',
                'format' => 'PDF',
                'generated_at' => Carbon::now()->subDays(3),
            ],
            [
                'document_name' => 'Laporan Harian Payday Sale 25-27 Okt.xlsx',
                'document_code' => 'RPT-202410-0156',
                'category' => 'Kampanye',
                'period_data' => '25 Okt - 27 Okt 2024',
                'created_by' => 'Admin Strategis',
                'file_size' => '620 KB',
                'format' => 'XLSX',
                'generated_at' => Carbon::now()->subDays(4),
            ],
        ];

        foreach ($reports as $r) {
            ReportArchive::updateOrCreate(['document_code' => $r['document_code']], $r);
        }
    }
}

