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
        Schema::table('code_compares', function (Blueprint $table) {
            $table->dropColumn('product_code');
            $table->string('product_barcode')->nullable();
            $table->string('ozon_sku')->nullable();
            $table->string('wb_sku')->nullable();
            $table->string('yandex_sku')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('code_compares', function (Blueprint $table) {
            $table->string('product_code')->nullable();
            $table->dropColumn('product_barcode');
            $table->dropColumn('ozon_sku');
            $table->dropColumn('wb_sku');
            $table->dropColumn('yandex_sku');
        });
    }
};
