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
        Schema::create('product_stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('product_id');
            $table->integer('wb_mp_stock')->nullable();
            $table->integer('ozon_mp_stock')->nullable();
            $table->integer('yandex_market_mp_stock')->nullable();
            $table->boolean('stocks_are_updated')->default(true);
            $table->string('mp_initiated_block')->nullable();
            $table->string('mp_initiated_transaction')->nullable();
            $table->timestamp('blocked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stock_transactions');
    }
};
