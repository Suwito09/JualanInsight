<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    public const STATUS_TRIAL = 'trial';
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_TELAT = 'telat';
    public const STATUS_DIBEKUKAN = 'dibekukan';

    public const PLAN_TRIAL = 'trial';
    public const PLAN_PRO = 'pro';

    /** Hari 5 SaaS: batas paket. Pro = produk tanpa batas. */
    public const BATAS_PRODUK_TRIAL = 50;
    public const BATAS_PENGGUNA_TRIAL = 1;
    public const BATAS_PENGGUNA_PRO = 3;
    public const HARGA_PRO_PER_BULAN = 49000;

    /** Batas produk paket ini; null = tanpa batas (Pro). */
    public function batasProduk(): ?int
    {
        return $this->plan === self::PLAN_PRO ? null : self::BATAS_PRODUK_TRIAL;
    }

    public function batasPengguna(): int
    {
        return $this->plan === self::PLAN_PRO ? self::BATAS_PENGGUNA_PRO : self::BATAS_PENGGUNA_TRIAL;
    }

    public function jumlahProduk(): int
    {
        return $this->products()->count();
    }

    public function jumlahPengguna(): int
    {
        return $this->users()->count();
    }

    public function bolehTambahProduk(): bool
    {
        $batas = $this->batasProduk();

        return $batas === null || $this->jumlahProduk() < $batas;
    }

    public function bolehTambahPengguna(): bool
    {
        return $this->jumlahPengguna() < $this->batasPengguna();
    }

    /** Sisa slot produk; null bila tanpa batas. */
    public function sisaProduk(): ?int
    {
        $batas = $this->batasProduk();

        return $batas === null ? null : max(0, $batas - $this->jumlahProduk());
    }

    /**
     * Ringkasan paket untuk banner upgrade.
     * dekat = sudah memakai >= 80% batas (40 dari 50 di trial).
     */
    public function infoPaket(): array
    {
        $batas = $this->batasProduk();
        $jumlah = $this->jumlahProduk();

        return [
            'plan' => $this->plan,
            'batas' => $batas,
            'jumlah' => $jumlah,
            'sisa' => $this->sisaProduk(),
            'penuh' => ! $this->bolehTambahProduk(),
            'dekat' => $batas !== null && $jumlah >= (int) ceil($batas * 0.8),
            'harga_pro' => self::HARGA_PRO_PER_BULAN,
        ];
    }

    /**
     * Hari 3 SaaS: 5 produk contoh untuk toko baru yang daftar.
     * Harga sama dengan katalog demo; stok awal wajar untuk warung kecil.
     * Bukan 12 produk seed lama — toko baru mulai dari yang paling laku saja.
     */
    public const CONTOH_PRODUK = [
        ['nama' => 'Beras Premium 5 kg', 'kategori' => 'Sembako', 'harga' => 62500, 'stok' => 20],
        ['nama' => 'Minyak Goreng 2 L', 'kategori' => 'Sembako', 'harga' => 38000, 'stok' => 12],
        ['nama' => 'Gula Pasir 1 kg', 'kategori' => 'Sembako', 'harga' => 17500, 'stok' => 10],
        ['nama' => 'Mie Instan', 'kategori' => 'Makanan', 'harga' => 4000, 'stok' => 24],
        ['nama' => 'Air Mineral 600 ml', 'kategori' => 'Minuman', 'harga' => 4000, 'stok' => 24],
    ];

    /** Buat 5 produk contoh untuk toko ini (dipanggil saat register). */
    public static function seedContohProduk(Store $store): void
    {
        foreach (self::CONTOH_PRODUK as $p) {
            Product::create([
                'store_id' => $store->id,
                'nama' => $p['nama'],
                'kategori' => $p['kategori'],
                'harga' => $p['harga'],
                'stok' => $p['stok'],
            ]);
        }
    }

    protected $fillable = ['nama', 'telepon', 'owner_id', 'status', 'plan', 'trial_ends_at'];

    protected $attributes = ['status' => self::STATUS_TRIAL, 'plan' => self::PLAN_TRIAL];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }

    public function users(): HasMany { return $this->hasMany(User::class); }

    public function products(): HasMany { return $this->hasMany(Product::class); }

    /** Penjualan toko ini, lewat produk-produknya. */
    public function sales()
    {
        return $this->hasManyThrough(Sale::class, Product::class, 'store_id', 'product_id');
    }

    public function isTrial(): bool { return $this->status === self::STATUS_TRIAL; }

    public function isAktif(): bool { return in_array($this->status, [self::STATUS_TRIAL, self::STATUS_AKTIF], true); }

    public function isDibekukan(): bool { return $this->status === self::STATUS_DIBEKUKAN; }

    /** Sisa hari trial; null bila bukan trial atau tidak ada tanggal akhir. */
    public function trialDaysLeft(): ?int
    {
        if (! $this->isTrial() || ! $this->trial_ends_at) {
            return null;
        }

        return max(0, (int) Carbon::today()->diffInDays($this->trial_ends_at, false));
    }
}
