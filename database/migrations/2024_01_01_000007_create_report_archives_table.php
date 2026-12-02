<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_archives', function (Blueprint $table) {
            $table->id();
            $table->string('document_name');
            $table->string('document_code')->unique(); // RPT-202410-0101
            $table->string('category'); // "Eksekutif", "Komparasi", "SEO & Data Mining", "Kampanye"
            $table->string('period_data'); // "01 Okt - 31 Okt 2024"
            $table->string('created_by'); // "Otomatisasi Sistem", "Admin Strategis", "Marketing Lead"
            $table->string('file_size')->default('1.2 MB');
            $table->string('format')->default('PDF'); // PDF, XLSX, CSV
            $table->dateTime('generated_at');
            $table->string('status')->default('Tersedia');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_archives');
    }
};

