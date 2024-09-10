<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_stocks', function (Blueprint $table) {
            $table->integer('wb_fbs')->nullable()->change();
            $table->integer('ozon_fbo')->nullable()->change();
            $table->integer('ozon_fbs')->nullable()->change();
            $table->integer('yandex_market_fbs_reserved')->nullable()->change();
            $table->integer('yandex_market_fbs')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_stocks', function (Blueprint $table) {
            $table->json('wb_fbs')->nullable()->change();
            $table->json('ozon_fbo')->nullable()->change();
            $table->json('ozon_fbs')->nullable()->change();
            $table->json('yandex_market_fbs_reserved')->nullable()->change();
            $table->json('yandex_market_fbs')->nullable()->change();
        });
    }
};
