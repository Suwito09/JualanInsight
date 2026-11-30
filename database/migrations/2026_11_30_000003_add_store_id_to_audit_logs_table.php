<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hari 4 SaaS: audit log dicatat per toko.
     * store_id null = kejadian admin platform (bukan milik toko mana pun).
     */
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        // Backfill: log lama ikut toko si pelaku (bila punya).
        DB::statement('UPDATE audit_logs SET store_id = (SELECT store_id FROM users WHERE users.id = audit_logs.user_id)');
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('store_id');
        });
    }
};
