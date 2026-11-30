<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = ['product_id', 'user_id', 'sold_at', 'jumlah', 'harga_saat_jual', 'channel', 'kode_struk', 'metode_bayar', 'tunai_diterima'];

    protected function casts(): array
    {
        return ['sold_at' => 'datetime'];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function total(): int { return $this->jumlah * $this->harga_saat_jual; }
}
