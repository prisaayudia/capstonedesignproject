<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clustering_result_id')->constrained('clustering_results')->onDelete('cascade');
            $table->foreignId('campaign_id')->constrained('campaigns')->onDelete('cascade');
            $table->integer('cluster_label'); // 0, 1, 2
            $table->string('cluster_name'); // "Klaster 1: High Performance", etc.
            $table->decimal('distance_to_centroid', 8, 4)->default(0);
            $table->json('features_values')->nullable();
            $table->string('action_recommendation')->nullable(); // "Scale +25%", "Aset Visual", "Hentikan Segera"
            $table->timestamps();

            $table->index(['clustering_result_id', 'cluster_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_details');
    }
};

