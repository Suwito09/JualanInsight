<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hari 8-9 SaaS: riwayat pembayaran langganan per toko. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('order_id')->unique();
            $table->string('plan')->default('pro');
            $table->string('status')->default('menunggu'); // menunggu, lunas, kedaluwarsa, batal
            $table->unsignedInteger('gross_amount');
            $table->string('payment_type')->nullable();
            $table->string('transaction_status')->nullable();
            $table->dateTime('paid_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
