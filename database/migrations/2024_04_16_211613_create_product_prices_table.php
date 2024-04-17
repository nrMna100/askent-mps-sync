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
        Schema::create('product_prices', function (Blueprint $table) {
            $table->id();
            $table->string('product_id');
            $table->integer('wb_old_price')->nullable();
            $table->integer('wb_discount')->nullable();
            $table->integer('wb_price')->nullable();
            $table->integer('ozon_old_price')->nullable();
            $table->integer('ozon_discount')->nullable();
            $table->integer('ozon_price')->nullable();
            $table->integer('ya_market_old_price')->nullable();
            $table->integer('ya_market_discount')->nullable();
            $table->integer('ya_market_price')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
