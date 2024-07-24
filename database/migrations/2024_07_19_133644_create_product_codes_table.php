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
        Schema::create('product_codes', function (Blueprint $table) {
            $table->id();
            $table->string('product_id');
            $table->string('wb_article')->nullable();
            $table->string('wb_barcode')->nullable();
            $table->string('wb_id')->nullable();
            $table->string('ozon_article')->nullable();
            $table->string('ozon_barcode')->nullable();
            $table->string('ozon_id')->nullable();
            $table->string('yandex_article')->nullable();
            $table->string('yandex_barcode')->nullable();
            $table->string('yandex_sku')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_codes');
    }
};
