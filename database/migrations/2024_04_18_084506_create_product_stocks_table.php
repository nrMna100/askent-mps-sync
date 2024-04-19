<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('product_id');
            $table->json('wb_fbo')->nullable();
            $table->json('wb_fbs')->nullable();
            $table->json('ozon_fbo')->nullable();
            $table->json('ozon_fbs')->nullable();
            $table->json('yandex_market_fbo')->nullable();
            $table->json('yandex_market_fbs')->nullable();
            $table->boolean('sync_stocks')->default(1)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stocks');
    }
};
