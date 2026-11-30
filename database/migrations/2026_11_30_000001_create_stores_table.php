<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hari 1-2 SaaS: satu baris = satu toko (satu warung / toko kelontong).
     * Semua produk & penjualan milik sebuah toko, tidak pernah tercampur
     * dengan toko lain. Status dipakai nanti di Hari 10 (pengingat &
     * pembekuan); di Hari 1-2 status tidak memblokir apa pun.
     */
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('telepon', 20)->nullable(); // nomor WA pemilik
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('trial'); // trial | aktif | telat | dibekukan
            $table->string('plan', 20)->default('trial'); // trial | pro
            $table->dateTime('trial_ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
