<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // GoFood, GrabFood, ShopeeFood
            $table->string('code')->unique(); // gofood, grabfood, shopeefood
            $table->string('badge_color')->default('#EF4444');
            $table->string('bg_color')->default('#FEF2F2');
            $table->string('icon')->default('fa-utensils');
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platforms');
    }
};

