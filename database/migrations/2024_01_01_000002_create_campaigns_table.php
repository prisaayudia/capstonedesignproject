<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained('platforms')->onDelete('cascade');
            $table->string('campaign_code')->unique(); // e.g. AAD-SPF-01
            $table->string('name');
            $table->string('product_menu'); // e.g. "Spaghetti Carbonara", "Beef Lasagna", "Pasta Mentai"
            $table->string('objective'); // "Meningkatkan Penjualan", "Flash Sale", etc.
            $table->string('target_audience')->nullable(); // "Segmen Pelajar & Pekerja Muda"
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('budget', 15, 2)->default(0);
            $table->enum('status', ['active', 'paused', 'completed'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};

