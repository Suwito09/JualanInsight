<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data seed JualanInsight — SEMUA SIMULASI (bukan data toko sungguhan).
 *
 * - 12 produk sembako & kebutuhan harian, harga Rp4.000–Rp62.500.
 * - ~190 transaksi selama 90 hari terakhir, dibuat deterministik
 *   (mt_srand tetap) supaya angka dashboard bisa direproduksi.
 * - Pola yang disengaja supaya insight bisa diuji:
 *   akhir pekan lebih ramai; Susu UHT & Tepung Terigu lambat (tidak ada
 *   penjualan 14 hari terakhir); satu hari lonjakan besar (40 hari lalu)
 *   untuk memicu deteksi anomali; stok Beras/Minyak/Mie disetel tipis
 *   (< 7 hari penjualan rata-rata) untuk memicu rekomendasi restock.
 * - Stok akhir dihitung dari rata-rata penjualan harian × "cover" hari
 *   per produk, jadi angka restock selalu konsisten dengan datanya.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin JualanInsight',
            'email' => 'admin@demo.local',
            'password' => Hash::make('demo1234'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $owner = User::create([
            'name' => 'Pemilik Toko',
            'email' => 'owner@demo.local',
            'password' => Hash::make('demo1234'),
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        // Hari 1-2 SaaS: semua data seed milik 1 toko demo.
        $store = Store::create([
            'nama' => 'Toko Kelontong Demo',
            'telepon' => null,
            'owner_id' => $owner->id,
            'status' => Store::STATUS_TRIAL,
            'plan' => Store::PLAN_TRIAL,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $owner->update(['store_id' => $store->id]);

        // [nama, kategori, harga, bobot, cover stok (hari), lambat?]
        $daftar = [
            ['Beras Premium 5 kg', 'Sembako', 62500, 18, 4, false],
            ['Minyak Goreng 2 L', 'Sembako', 38000, 14, 5, false],
            ['Gula Pasir 1 kg', 'Sembako', 17500, 12, 20, false],
            ['Telur Ayam 1 kg', 'Sembako', 28000, 12, 12, false],
            ['Mie Instan', 'Makanan', 4000, 14, 6, false],
            ['Kopi Sachet', 'Minuman', 4500, 8, 20, false],
            ['Teh Celup', 'Minuman', 6500, 6, 25, false],
            ['Air Mineral 600 ml', 'Minuman', 4000, 10, 15, false],
            ['Kecap Manis 620 ml', 'Bumbu', 24000, 5, 25, false],
            ['Susu UHT 1 L', 'Minuman', 19500, 2, 30, true],
            ['Sabun Cuci Piring', 'Kebersihan', 12000, 6, 20, false],
            ['Tepung Terigu 1 kg', 'Sembako', 13000, 1, 30, true],
        ];

        $produks = [];
        foreach ($daftar as [$nama, $kategori, $harga, $bobot, $cover, $lambat]) {
            $produks[] = [
                'model' => Product::create(['store_id' => $store->id, 'nama' => $nama, 'kategori' => $kategori, 'harga' => $harga, 'stok' => 0]),
                'bobot' => $bobot,
                'cover' => $cover,
                'lambat' => $lambat,
            ];
        }
        $totalBobot = array_sum(array_column($produks, 'bobot'));

        mt_srand(20261129);
        $hariIni = Carbon::today();
        $totalTransaksi = 0;

        $pilihProduk = function (bool $bolehLambat) use ($produks, $totalBobot) {
            $r = mt_rand(1, $totalBobot);
            $jalan = 0;
            foreach ($produks as $p) {
                if (! $bolehLambat && $p['lambat']) {
                    continue;
                }
                $jalan += $p['bobot'];
                if ($r <= $jalan) {
                    return $p['model'];
                }
            }
            return $produks[0]['model'];
        };

        $jamTransaksi = function (): int {
            $r = mt_rand(1, 100);
            if ($r <= 15) return mt_rand(7, 11);
            if ($r <= 35) return mt_rand(12, 15);
            if ($r <= 85) return mt_rand(16, 20);
            return 21;
        };

        $buatJual = function (Product $produk, Carbon $waktu, int $jumlah, string $channel) use ($owner, &$totalTransaksi) {
            Sale::create([
                'product_id' => $produk->id,
                'user_id' => $owner->id,
                'sold_at' => $waktu,
                'jumlah' => $jumlah,
                'harga_saat_jual' => $produk->harga,
                'channel' => $channel,
            ]);
            $totalTransaksi++;
        };

        for ($mundur = 89; $mundur >= 0; $mundur--) {
            $tanggal = $hariIni->copy()->subDays($mundur);
            $dow = (int) $tanggal->format('w'); // 0=Minggu .. 6=Sabtu
            $pengali = match ($dow) {
                6 => 1.8, 0 => 1.7, 5 => 1.25, 1 => 0.8, default => 1.0,
            };
            $bolehLambat = $mundur >= 14; // produk lambat tidak dijual 14 hari terakhir
            $jumlahTransaksi = (int) round(1.3 * $pengali) + mt_rand(0, 1);

            for ($i = 0; $i < $jumlahTransaksi; $i++) {
                $produk = $pilihProduk($bolehLambat);
                $r = mt_rand(1, 10);
                $qty = $r <= 6 ? 1 : ($r <= 9 ? 2 : 3);
                $waktu = $tanggal->copy()->setTime($jamTransaksi(), mt_rand(0, 59));
                $buatJual($produk, $waktu, $qty, mt_rand(1, 100) <= 60 ? 'offline' : 'online');
            }

            // Hari lonjakan (40 hari lalu): borongan besar untuk memicu deteksi anomali.
            if ($mundur === 40) {
                $waktu = $tanggal->copy()->setTime(17, 30);
                $buatJual($produks[0]['model'], $waktu, 15, 'offline'); // Beras 15 pcs
                $buatJual($produks[1]['model'], $waktu, 10, 'offline'); // Minyak 10 pcs
                $buatJual($produks[2]['model'], $waktu, 12, 'offline'); // Gula 12 pcs
            }
        }

        // Pastikan produk lambat punya riwayat (tapi tetap di luar 14 hari terakhir).
        $buatJual($produks[9]['model'], $hariIni->copy()->subDays(70)->setTime(10, 15), 2, 'offline'); // Susu
        $buatJual($produks[9]['model'], $hariIni->copy()->subDays(50)->setTime(16, 40), 1, 'online');  // Susu
        $buatJual($produks[11]['model'], $hariIni->copy()->subDays(60)->setTime(9, 5), 1, 'offline');  // Tepung

        // Pastikan hari ini tidak kosong.
        if (! Sale::whereDate('sold_at', $hariIni->toDateString())->exists()) {
            $buatJual($produks[7]['model'], $hariIni->copy()->setTime(9, 0), 3, 'offline');
        }

        // Stok akhir = rata-rata terjual/hari × cover hari (deterministik).
        foreach ($produks as $p) {
            $totalQty = Sale::where('product_id', $p['model']->id)->sum('jumlah');
            $rataHarian = $totalQty / 90;
            $stok = max(2, (int) round($rataHarian * $p['cover']));
            $p['model']->update(['stok' => $stok]);
        }

        $this->command->info("Seed selesai: 1 toko, 2 pengguna, 12 produk, {$totalTransaksi} transaksi (90 hari).");
    }
}
