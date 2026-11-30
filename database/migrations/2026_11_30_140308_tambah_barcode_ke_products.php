<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Barcode produk untuk Mode Kasir: scanner USB mengetik kode + Enter,
     * jadi kasir cukup scan kemasan tanpa mengetik nama. Barcode unik per
     * toko (toko lain boleh memakai kode yang sama); null = tanpa barcode.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 50)->nullable()->after('nama');
            $table->unique(['store_id', 'barcode']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['store_id', 'barcode']);
            $table->dropColumn('barcode');
        });
    }
};
