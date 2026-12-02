<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clustering_results', function (Blueprint $table) {
            $table->id();
            $table->dateTime('run_at');
            $table->integer('k_value')->default(3);
            $table->json('features_used');
            $table->decimal('inertia', 12, 4)->nullable();
            $table->decimal('silhouette_score', 5, 4)->nullable();
            $table->integer('total_campaigns')->default(0);
            $table->json('clusters_summary')->nullable();
            $table->json('elbow_scores')->nullable();
            $table->boolean('is_latest')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clustering_results');
    }
};

