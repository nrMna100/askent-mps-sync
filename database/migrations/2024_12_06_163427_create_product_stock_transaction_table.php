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
            $table->boolean('wb_is_updated')->default(false);;
            $table->integer('ozon_mp_stock')->nullable();
            $table->boolean('ozon_is_updated')->default(false);;
            $table->integer('yandex_market_mp_stock')->nullable();
            $table->boolean('yandex_market_is_updated')->default(false);;
            $table->string('transaction_initiator')->nullable();
            $table->integer('transaction_initiator_stock')->nullable();
            $table->boolean('is_processing')->default(false);
            $table->timestamp('blocked_at')->nullable();
            $table->string('mp_initiated_block')->nullable();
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
