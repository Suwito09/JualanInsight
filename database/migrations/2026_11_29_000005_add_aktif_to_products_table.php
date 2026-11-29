<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Produk yang sudah punya riwayat penjualan tidak boleh dihapus
     * (transaksi lama harus tetap bisa dilacak). Sebagai gantinya produk
     * bisa dinonaktifkan: tidak muncul lagi di pilihan tambah transaksi,
     * tapi riwayat penjualan dan datanya tetap ada.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('aktif')->default(true)->after('stok');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('aktif');
        });
    }
};
