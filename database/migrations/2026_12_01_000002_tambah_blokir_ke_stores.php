<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moderasi toko oleh admin (1 Des 2026): blokir toko yang melanggar
 * (mis. menjual produk ilegal). Alasan blokir ditampilkan ke pemilik;
 * status sebelum diblokir disimpan supaya buka blokir mengembalikan
 * status yang benar (mis. toko yang tadinya dibekukan karena telat
 * bayar tetap dibekukan setelah blokir dibuka).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->text('alasan_blokir')->nullable()->after('status');
            $table->string('status_sebelum_blokir', 20)->nullable()->after('alasan_blokir');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['alasan_blokir', 'status_sebelum_blokir']);
        });
    }
};
