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
            $table->string('ozon_id')->nullable();
            $table->string('wb_id')->nullable();
            $table->string('yandex_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('code_compares', function (Blueprint $table) {
            $table->dropColumn('ozon_id');
            $table->dropColumn('wb_id');
            $table->dropColumn('yandex_id');
        });
    }
};
