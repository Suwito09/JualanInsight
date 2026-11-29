<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'aksi', 'detail'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** Append-only: hanya mencatat, tidak pernah mengubah/menghapus. */
    public static function record(?User $user, string $aksi, string $detail): void
    {
        self::create([
            'user_id' => $user?->id,
            'aksi' => $aksi,
            'detail' => $detail,
        ]);
    }
}
