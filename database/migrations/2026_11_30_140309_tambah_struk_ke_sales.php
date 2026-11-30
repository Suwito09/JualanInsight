<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom struk untuk Mode Kasir: satu checkout kasir membuat beberapa
     * baris Sale yang dikelompokkan oleh kode_struk yang sama, supaya bisa
     * ditampilkan/dicetak ulang sebagai satu struk. metode_bayar dan
     * tunai_diterima hanya diisi transaksi kasir; pencatatan manual
     * membiarkannya null.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('kode_struk', 30)->nullable()->after('channel')->index();
            $table->string('metode_bayar', 20)->nullable()->after('kode_struk');
            $table->unsignedInteger('tunai_diterima')->nullable()->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['kode_struk', 'metode_bayar', 'tunai_diterima']);
        });
    }
};
