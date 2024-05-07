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
            $table->renameColumn('`ozon`', '`ozon_barcode`');
            $table->renameColumn('`wb`', '`wb_barcode`');
            $table->renameColumn('`yandex`', '`yandex_barcode`');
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
            $table->renameColumn('`ozon_barcode`', '`ozon`');
            $table->renameColumn('`wb_barcode`', '`wb`');
            $table->renameColumn('`yandex_barcode`', '`yandex`');
            $table->dropColumn('product_barcode');
            $table->dropColumn('ozon_sku');
            $table->dropColumn('wb_sku');
            $table->dropColumn('yandex_sku');
        });
    }
};
