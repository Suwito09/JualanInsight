<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'store_id', 'aksi', 'detail'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** Toko yang kejadiannya dicatat; null = kejadian admin platform. */
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }

    /**
     * Append-only: hanya mencatat, tidak pernah mengubah/menghapus.
     * store_id diambil dari toko si pelaku, kecuali $storeId diisi
     * (mis. akses ditolak — dicatat ke toko yang datanya coba dibuka).
     */
    public static function record(?User $user, string $aksi, string $detail, ?int $storeId = null): void
    {
        self::create([
            'user_id' => $user?->id,
            'store_id' => $storeId ?? $user?->store_id,
            'aksi' => $aksi,
            'detail' => $detail,
        ]);
    }
}
