<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // pencatat transaksi
            $table->dateTime('sold_at'); // tanggal + jam transaksi
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('harga_saat_jual'); // rupiah per pcs saat transaksi
            $table->string('channel', 20)->default('offline'); // offline | online
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
