<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['nama', 'kategori', 'harga', 'stok', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    /** Hanya produk yang masih dijual (bisa dipilih saat mencatat transaksi). */
    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /** Apakah produk ini sudah pernah terjual (punya riwayat penjualan). */
    public function punyaRiwayat(): bool
    {
        return $this->sales()->exists();
    }

    public function sales(): HasMany { return $this->hasMany(Sale::class); }

    /** Total pendapatan dari produk ini dalam rentang tanggal (inklusif). */
    public function omzet(string $dari, string $sampai): int
    {
        return (int) $this->sales()
            ->whereDate('sold_at', '>=', $dari)
            ->whereDate('sold_at', '<=', $sampai)
            ->sum(\DB::raw('jumlah * harga_saat_jual'));
    }

    /** Total pcs terjual dalam rentang tanggal (inklusif). */
    public function terjual(string $dari, string $sampai): int
    {
        return (int) $this->sales()
            ->whereDate('sold_at', '>=', $dari)
            ->whereDate('sold_at', '<=', $sampai)
            ->sum('jumlah');
    }
}
