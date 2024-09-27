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
        Schema::create('product_unsync_wb_codes', function (Blueprint $table) {
            $table->id();
            $table->string('wb_article');
            $table->string('wb_barcode');
            $table->string('wb_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_unsync_wb_codes');
    }
};
