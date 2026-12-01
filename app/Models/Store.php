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
    /** Moderasi admin (1 Des 2026): diblokir karena pelanggaran, bukan telat bayar. */
    public const STATUS_DIBLOKIR = 'diblokir';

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

    protected $fillable = ['nama', 'telepon', 'owner_id', 'status', 'plan', 'trial_ends_at', 'alasan_blokir', 'status_sebelum_blokir'];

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

    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }

    public function isTrial(): bool { return $this->status === self::STATUS_TRIAL; }

    public function isAktif(): bool { return in_array($this->status, [self::STATUS_TRIAL, self::STATUS_AKTIF], true); }

    public function isDibekukan(): bool { return $this->status === self::STATUS_DIBEKUKAN; }

    /** Moderasi admin (1 Des 2026): diblokir karena pelanggaran. */
    public function isDiblokir(): bool { return $this->status === self::STATUS_DIBLOKIR; }

    /** Sisa hari trial; null bila bukan trial atau tidak ada tanggal akhir. */
    public function trialDaysLeft(): ?int
    {
        if (! $this->isTrial() || ! $this->trial_ends_at) {
            return null;
        }

        return max(0, (int) Carbon::today()->diffInDays($this->trial_ends_at, false));
    }

    /**
     * Hari 10 SaaS: kapan masa aktif toko ini berakhir.
     * Trial → trial_ends_at; Pro → paid_until langganan lunas terakhir.
     */
    public function masaBerakhir(): ?Carbon
    {
        if ($this->plan === self::PLAN_PRO) {
            $paidUntil = $this->subscriptions()
                ->where('status', Subscription::STATUS_LUNAS)
                ->orderByDesc('paid_until')
                ->value('paid_until');

            return $paidUntil ? Carbon::parse($paidUntil) : null;
        }

        return $this->trial_ends_at;
    }

    /**
     * Sisa hari masa aktif; positif = masih sisa, 0 = habis hari ini,
     * negatif = sudah telat sekian hari. Null bila tidak ada tanggal akhir.
     */
    public function sisaHari(): ?int
    {
        $akhir = $this->masaBerakhir();
        if (! $akhir) {
            return null;
        }

        return (int) Carbon::today()->diffInDays($akhir, false);
    }

    /** Berapa hari sudah lewat dari masa berakhir (0 bila belum habis). */
    public function hariTelat(): int
    {
        $sisa = $this->sisaHari();

        return $sisa === null ? 0 : max(0, -$sisa);
    }

    /** Level pengingat untuk banner dashboard: h3, h1, habis, telat, dibekukan, diblokir, atau null. */
    public function infoLangganan(): array
    {
        $sisa = $this->sisaHari();
        $level = null;
        if ($this->isDiblokir()) {
            $level = 'diblokir';
        } elseif ($this->isDibekukan()) {
            $level = 'dibekukan';
        } elseif ($sisa !== null) {
            $level = match (true) {
                $sisa === 3 => 'h3',
                $sisa === 1 => 'h1',
                $sisa === 0 => 'habis',
                $sisa < 0 && $sisa >= -2 => 'telat',
                default => null,
            };
        }

        return ['sisa_hari' => $sisa, 'hari_telat' => $this->hariTelat(), 'level' => $level, 'alasan' => $this->alasan_blokir];
    }
}
