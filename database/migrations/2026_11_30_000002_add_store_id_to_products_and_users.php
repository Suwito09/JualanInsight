<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hari 1-2 SaaS: kaitkan produk & pengguna ke sebuah toko.
     *
     * products.store_id dibuat nullable di skema supaya migrasi di database
     * lama tidak gagal sebelum backfill; secara aplikasi, produk baru
     * selalu dibuat dengan store_id (lihat ProductController).
     * Backfill: bila sudah ada produk tapi belum ada toko, buatkan satu
     * toko "Toko Demo" milik owner pertama, lalu kaitkan semua produk lama
     * ke toko itu — supaya data seed / data lama tidak hilang.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('role')->constrained('stores')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('id')->constrained('stores')->cascadeOnDelete();
            $table->index('store_id');
        });

        if (Schema::hasTable('products') && DB::table('products')->count() > 0 && DB::table('stores')->count() === 0) {
            $ownerId = DB::table('users')->where('role', 'owner')->orderBy('id')->value('id');
            $storeId = DB::table('stores')->insertGetId([
                'nama' => 'Toko Demo',
                'telepon' => null,
                'owner_id' => $ownerId,
                'status' => 'trial',
                'plan' => 'trial',
                'trial_ends_at' => now()->addDays(14),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('products')->whereNull('store_id')->update(['store_id' => $storeId]);
            if ($ownerId) {
                DB::table('users')->where('id', $ownerId)->update(['store_id' => $storeId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropColumn('store_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropColumn('store_id');
        });
    }
};
