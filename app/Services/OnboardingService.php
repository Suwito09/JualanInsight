<?php

namespace App\Services;

use App\Models\Store;

/**
 * Onboarding toko baru — Hari 3 SaaS.
 *
 * 3 langkah, semuanya dihitung langsung dari data toko (tanpa kolom baru):
 *  1. Produk siap — toko punya minimal 1 produk (5 contoh dibuat saat daftar).
 *  2. Penjualan pertama — toko punya minimal 1 transaksi.
 *  3. Insight pertama — toko punya transaksi DAN ada minimal 1 insight
 *     pada 30 hari terakhir (insight dihitung dari data nyata, bukan contoh).
 */
class OnboardingService
{
    /**
     * @return array{langkah: array<int, array{key: string, judul: string, deskripsi: string, selesai: bool, tautan: string, tautan_teks: string}>, selesai: int, total: int, lengkap: bool}
     */
    public static function langkah(Store $store): array
    {
        $punyaProduk = $store->products()->count() > 0;
        $punyaPenjualan = $store->sales()->count() > 0;
        $punyaInsight = $punyaPenjualan && count(InsightService::semua(30, $store->id)) > 0;

        $langkah = [
            [
                'key' => 'produk',
                'judul' => 'Produkmu sudah siap',
                'deskripsi' => '5 produk contoh (Beras, Minyak, Gula, Mie, Air Mineral) sudah dibuat otomatis saat daftar. Tambah produkmu sendiri, atau ubah harga dan stoknya.',
                'selesai' => $punyaProduk,
                'tautan' => route('products.index'),
                'tautan_teks' => 'Lihat produk',
            ],
            [
                'key' => 'penjualan',
                'judul' => 'Catat penjualan pertamamu',
                'deskripsi' => 'Pilih salah satu produk contoh, isi jumlah yang terjual, dan simpan. Stok berkurang otomatis.',
                'selesai' => $punyaPenjualan,
                'tautan' => route('sales.create'),
                'tautan_teks' => 'Catat penjualan',
            ],
            [
                'key' => 'insight',
                'judul' => 'Lihat insight pertamamu',
                'deskripsi' => 'Setelah ada penjualan, JualanInsight menghitung otomatis: produk paling laku, yang paling lambat, dan yang stoknya menipis.',
                'selesai' => $punyaInsight,
                'tautan' => route('insights'),
                'tautan_teks' => 'Lihat insight',
            ],
        ];

        $selesai = count(array_filter($langkah, fn ($l) => $l['selesai']));

        return [
            'langkah' => $langkah,
            'selesai' => $selesai,
            'total' => count($langkah),
            'lengkap' => $selesai === count($langkah),
        ];
    }
}
