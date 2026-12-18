<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_params', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->nullable()->constrained('platforms')->onDelete('cascade');
            $table->decimal('commission_rate', 5, 4)->default(0.2000); // e.g. 20% = 0.2000
            $table->decimal('hpp_rate', 5, 4)->default(0.3500);        // e.g. 35% = 0.3500
            $table->decimal('roas_breakeven', 6, 2)->default(2.22);    // 1 / (1 - 0.20 - 0.35)
            $table->decimal('min_spend_threshold', 12, 2)->default(10000);
            $table->unsignedInteger('min_clicks_threshold')->default(10);
            $table->unsignedInteger('min_impressions_threshold')->default(100);
            $table->json('weights')->nullable();
            $table->timestamps();
        });

        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clustering_result_id')->nullable()->constrained('clustering_results')->onDelete('cascade');
            $table->foreignId('campaign_id')->constrained('campaigns')->onDelete('cascade');
            $table->foreignId('platform_id')->constrained('platforms')->onDelete('cascade');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedSmallInteger('health_score')->default(0); // 0 - 100
            $table->string('status', 50);                             // Skala, Pertahankan, Optimasi, Evaluasi, Hentikan, Data Belum Cukup
            $table->string('action_title');
            $table->string('priority', 20)->default('Sedang');        // Tinggi, Sedang, Rendah, Info
            $table->string('confidence', 20)->default('Sedang');      // Tinggi, Sedang, Rendah
            $table->integer('cluster_label')->nullable();
            $table->string('cluster_name', 60)->nullable();           // Bintang, Potensial, Boros, Tidak Aktif
            $table->json('kpi_evidence')->nullable();
            $table->text('narrative');
            $table->string('narrative_source', 20)->default('template'); // template | llm
            $table->string('rule_version', 20)->default('v1.0');
            $table->boolean('is_latest')->default(true);
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('recommendation_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recommendation_id')->constrained('recommendations')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('decision', 30); // Diterima, Ditolak, Ditunda
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_feedback');
        Schema::dropIfExists('recommendations');
        Schema::dropIfExists('business_params');
    }
};
