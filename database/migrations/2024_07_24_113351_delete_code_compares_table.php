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
        Schema::dropIfExists('code_compares');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('code_compares', function (Blueprint $table) {
            $table->id();
            $table->string('product_id');
            $table->string('product_barcode')->nullable();
            $table->string('ozon_barcode')->nullable();
            $table->string('wb_barcode')->nullable();
            $table->string('yandex_barcode')->nullable();
            $table->string('ozon_id')->nullable();
            $table->string('wb_id')->nullable();
            $table->string('yandex_id')->nullable();
            $table->string('ozon_sku')->nullable();
            $table->string('wb_sku')->nullable();
            $table->string('yandex_sku')->nullable();
            $table->timestamps();
        });
    }
};
