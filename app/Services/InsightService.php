<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Insight Otomatis dari Data — mesin insight BERBASIS ATURAN (rule-based).
 *
 * BUKAN model machine learning dan BUKAN layanan AI eksternal: semua angka
 * dihitung langsung dari tabel sales di database ini, tanpa API key apa pun.
 * Setiap insight menyertakan angka pendukung dan cara hitungnya supaya
 * transparan dan bisa diperiksa ulang.
 *
 * Rumus tiap insight (didokumentasikan juga di README):
 *  1. Pertumbuhan tercepat: bandingkan jumlah terjual produk pada periode
 *     terpilih dengan periode sebelumnya yang panjangnya sama.
 *     pertumbuhan = (terjual_sekarang - terjual_sebelumnya) / terjual_sebelumnya.
 *  2. Produk lambat: produk yang tidak ada penjualannya selama 14 hari terakhir.
 *  3. Hari & jam tersibuk: hari dalam seminggu dan jam dengan omzet tertinggi
 *     pada periode terpilih (dihitung dari sold_at).
 *  4. Anomali harian: hari yang omzetnya di luar rata-rata ± 2× simpangan baku
 *     omzet harian pada periode terpilih.
 *  5. Rekomendasi restock: produk yang sisa stoknya < 7 hari penjualan
 *     rata-rata (rata-rata pcs terjual per hari pada periode terpilih).
 */
class InsightService
{
    public const SLOW_DAYS = 14;
    public const RESTOCK_DAYS = 7;
    public const ANOMALY_SIGMA = 2.0;

    /** Rentang periode: ['dari' => Carbon, 'sampai' => Carbon] (inklusif, sampai akhir hari). */
    public static function periode(int $days): array
    {
        $sampai = Carbon::today()->endOfDay();
        $dari = Carbon::today()->subDays($days - 1)->startOfDay();

        return ['dari' => $dari, 'sampai' => $sampai];
    }

    /**
     * Hari 1-2 SaaS: semua hitung insight dibatasi ke satu toko.
     * $storeId null = semua toko (dipakai admin & test lama yang belum
     * mengenal toko). Controller selalu mengisi $storeId dari pengguna
     * yang login, jadi toko tidak pernah melihat data toko lain.
     */
    private static function salesQuery(?int $storeId)
    {
        $q = Sale::query();
        if ($storeId) {
            $q->whereHas('product', fn ($p) => $p->where('store_id', $storeId));
        }

        return $q;
    }

    private static function productsQuery(?int $storeId)
    {
        $q = Product::query();
        if ($storeId) {
            $q->where('store_id', $storeId);
        }

        return $q;
    }

    /**
     * Ekspresi SQL untuk hari dalam seminggu (0=Minggu..6=Sabtu) dan jam
     * (0-23) dari kolom sold_at, sesuai driver database.
     *
     * Awas: strftime() hanya ada di SQLite — di server live (MySQL) query
     * ini meledak 500 (kejadian 30 Nov 2026, dashboard admin). MySQL pakai
     * DAYOFWEEK() (1=Minggu..7=Sabtu, jadi dikurangi 1) dan HOUR().
     */
    public static function ekspresiHari(string $driver): string
    {
        return $driver === 'mysql' ? 'DAYOFWEEK(sold_at) - 1' : "strftime('%w', sold_at)";
    }

    public static function ekspresiJam(string $driver): string
    {
        return $driver === 'mysql' ? 'HOUR(sold_at)' : "CAST(strftime('%H', sold_at) AS INTEGER)";
    }

    /** Kartu ringkasan dashboard. Semua angka dihitung dari database. */
    public static function ringkasan(int $days, ?int $storeId = null): array
    {
        $p = self::periode($days);
        $dari = $p['dari']->toDateString();
        $sampai = $p['sampai']->toDateString();

        $omzetHariIni = (int) self::salesQuery($storeId)->whereDate('sold_at', Carbon::today()->toDateString())
            ->sum(DB::raw('jumlah * harga_saat_jual'));
        $omzet7 = (int) self::salesQuery($storeId)->whereDate('sold_at', '>=', Carbon::today()->subDays(6)->toDateString())
            ->sum(DB::raw('jumlah * harga_saat_jual'));
        $omzet30 = (int) self::salesQuery($storeId)->whereDate('sold_at', '>=', Carbon::today()->subDays(29)->toDateString())
            ->sum(DB::raw('jumlah * harga_saat_jual'));

        $transaksi = self::salesQuery($storeId)->whereDate('sold_at', '>=', $dari)->whereDate('sold_at', '<=', $sampai)->count();
        $omzetPeriode = (int) self::salesQuery($storeId)->whereDate('sold_at', '>=', $dari)->whereDate('sold_at', '<=', $sampai)
            ->sum(DB::raw('jumlah * harga_saat_jual'));

        $terlaris = self::salesQuery($storeId)->select('product_id', DB::raw('SUM(jumlah) as total_qty'))
            ->whereDate('sold_at', '>=', $dari)->whereDate('sold_at', '<=', $sampai)
            ->groupBy('product_id')->orderByDesc('total_qty')->first();

        return [
            'omzet_hari_ini' => $omzetHariIni,
            'omzet_7_hari' => $omzet7,
            'omzet_30_hari' => $omzet30,
            'omzet_periode' => $omzetPeriode,
            'total_transaksi' => $transaksi,
            'rata_per_transaksi' => $transaksi > 0 ? (int) round($omzetPeriode / $transaksi) : 0,
            'produk_terlaris' => $terlaris ? Product::find($terlaris->product_id) : null,
            'produk_terlaris_qty' => $terlaris ? (int) $terlaris->total_qty : 0,
        ];
    }

    /** Omzet per hari pada periode (untuk grafik tren). */
    public static function trenHarian(int $days, ?int $storeId = null): array
    {
        $p = self::periode($days);
        $rows = self::salesQuery($storeId)->select(DB::raw("DATE(sold_at) as tanggal"), DB::raw('SUM(jumlah * harga_saat_jual) as omzet'))
            ->whereDate('sold_at', '>=', $p['dari']->toDateString())
            ->whereDate('sold_at', '<=', $p['sampai']->toDateString())
            ->groupBy('tanggal')->orderBy('tanggal')->pluck('omzet', 'tanggal')->all();

        $out = [];
        for ($d = clone $p['dari']; $d <= $p['sampai']; $d->addDay()) {
            $key = $d->toDateString();
            $out[] = ['tanggal' => $key, 'omzet' => (int) ($rows[$key] ?? 0)];
        }

        return $out;
    }

    /** Produk terlaris pada periode (urut jumlah pcs). */
    public static function produkTerlaris(int $days, int $limit = 5, ?int $storeId = null): array
    {
        $p = self::periode($days);
        $rows = self::salesQuery($storeId)->select('product_id', DB::raw('SUM(jumlah) as qty'), DB::raw('SUM(jumlah * harga_saat_jual) as omzet'))
            ->whereDate('sold_at', '>=', $p['dari']->toDateString())
            ->whereDate('sold_at', '<=', $p['sampai']->toDateString())
            ->groupBy('product_id')->orderByDesc('qty')->limit($limit)->get();

        return $rows->map(fn ($r) => [
            'produk' => Product::find($r->product_id),
            'qty' => (int) $r->qty,
            'omzet' => (int) $r->omzet,
        ])->all();
    }

    /** Produk dengan penjualan paling sedikit pada periode (termasuk yang 0). */
    public static function produkLambat(int $days, int $limit = 5, ?int $storeId = null): array
    {
        $p = self::periode($days);
        $terjual = self::salesQuery($storeId)->select('product_id', DB::raw('SUM(jumlah) as qty'))
            ->whereDate('sold_at', '>=', $p['dari']->toDateString())
            ->whereDate('sold_at', '<=', $p['sampai']->toDateString())
            ->groupBy('product_id')->pluck('qty', 'product_id')->all();

        $out = [];
        foreach (self::productsQuery($storeId)->orderBy('nama')->get() as $produk) {
            $out[] = ['produk' => $produk, 'qty' => (int) ($terjual[$produk->id] ?? 0)];
        }
        usort($out, fn ($a, $b) => $a['qty'] <=> $b['qty']);

        return array_slice($out, 0, $limit);
    }

    /**
     * Semua insight untuk periode terpilih.
     * Setiap insight: ['jenis', 'level' (baik|info|peringatan), 'judul', 'detail', 'cara_hitung'].
     */
    public static function semua(int $days, ?int $storeId = null): array
    {
        $insights = [];
        $p = self::periode($days);
        $dari = $p['dari']->toDateString();
        $sampai = $p['sampai']->toDateString();

        // --- 1. Pertumbuhan tercepat vs periode sebelumnya ---
        $sebelumDari = $p['dari']->copy()->subDays($days)->toDateString();
        $sebelumSampai = $p['dari']->copy()->subDay()->toDateString();
        $terbaik = null;
        foreach (self::productsQuery($storeId)->get() as $produk) {
            $sekarang = $produk->terjual($dari, $sampai);
            $lalu = $produk->terjual($sebelumDari, $sebelumSampai);
            if ($lalu > 0 && $sekarang >= 5) {
                $tumbuh = ($sekarang - $lalu) / $lalu;
                if ($terbaik === null || $tumbuh > $terbaik['tumbuh']) {
                    $terbaik = ['produk' => $produk, 'sekarang' => $sekarang, 'lalu' => $lalu, 'tumbuh' => $tumbuh];
                }
            }
        }
        if ($terbaik !== null) {
            $pct = round($terbaik['tumbuh'] * 100);
            $arah = $pct >= 0 ? 'naik' : 'turun';
            $insights[] = [
                'jenis' => 'pertumbuhan',
                'level' => $pct >= 0 ? 'baik' : 'peringatan',
                'judul' => "Penjualan {$terbaik['produk']->nama} {$arah} {$pct}%: paling cepat berubah",
                'detail' => "Terjual {$terbaik['sekarang']} pcs dalam {$days} hari terakhir, dibanding {$terbaik['lalu']} pcs pada {$days} hari sebelumnya.",
                'cara_hitung' => "Pertumbuhan = (terjual periode ini − terjual periode sebelumnya) ÷ terjual periode sebelumnya. Periode sebelumnya: {$sebelumDari} s.d. {$sebelumSampai}.",
            ];
        }

        // --- 2. Produk lambat: tidak terjual 14 hari terakhir ---
        $batasLambat = Carbon::today()->subDays(self::SLOW_DAYS - 1)->toDateString();
        foreach (self::productsQuery($storeId)->orderBy('nama')->get() as $produk) {
            $terakhir = Sale::where('product_id', $produk->id)->max('sold_at');
            $hariSejak = $terakhir ? Carbon::parse($terakhir)->startOfDay()->diffInDays(Carbon::today()) : null;
            if ($hariSejak === null || $hariSejak >= self::SLOW_DAYS) {
                $sejak = $hariSejak === null
                    ? 'belum pernah terjual'
                    : "terakhir terjual {$hariSejak} hari lalu (" . Carbon::parse($terakhir)->format('d M Y') . ')';
                $insights[] = [
                    'jenis' => 'produk_lambat',
                    'level' => 'peringatan',
                    'judul' => "{$produk->nama} tidak laku ({$sejak})",
                    'detail' => "Tidak ada penjualan {$produk->nama} dalam " . self::SLOW_DAYS . " hari terakhir. Stok saat ini: {$produk->stok} pcs. Pertimbangkan diskon, bundling, atau pajang di tempat yang lebih terlihat.",
                    'cara_hitung' => 'Produk dianggap lambat bila tidak ada satu pun transaksi dalam ' . self::SLOW_DAYS . ' hari terakhir (sejak ' . $batasLambat . ').',
                ];
            }
        }

        // --- 3. Hari & jam tersibuk ---
        $driver = DB::connection()->getDriverName();
        $perHari = self::salesQuery($storeId)->select(DB::raw(self::ekspresiHari($driver).' as hari'), DB::raw('SUM(jumlah * harga_saat_jual) as omzet'), DB::raw('COUNT(*) as transaksi'))
            ->whereDate('sold_at', '>=', $dari)->whereDate('sold_at', '<=', $sampai)
            ->groupBy('hari')->orderByDesc('omzet')->get();
        $perJam = self::salesQuery($storeId)->select(DB::raw(self::ekspresiJam($driver).' as jam'), DB::raw('SUM(jumlah * harga_saat_jual) as omzet'), DB::raw('COUNT(*) as transaksi'))
            ->whereDate('sold_at', '>=', $dari)->whereDate('sold_at', '<=', $sampai)
            ->groupBy('jam')->orderByDesc('omzet')->get();
        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        if ($perHari->isNotEmpty() && $perJam->isNotEmpty()) {
            $h = $perHari->first();
            $j = $perJam->first();
            $insights[] = [
                'jenis' => 'tersibuk',
                'level' => 'info',
                'judul' => "Hari tersibuk: {$namaHari[(int) $h->hari]}, jam tersibuk: {$j->jam}.00–" . ($j->jam + 1) . '.00',
                'detail' => "Pada {$days} hari terakhir, omzet hari {$namaHari[(int) $h->hari]} mencapai Rp" . number_format($h->omzet, 0, ',', '.') . " dari {$h->transaksi} transaksi. Jam {$j->jam}.00–" . ($j->jam + 1) . ".00 menyumbang Rp" . number_format($j->omzet, 0, ',', '.') . " ({$j->transaksi} transaksi).",
                'cara_hitung' => 'Omzet dikelompokkan per hari dalam seminggu dan per jam transaksi (dari kolom sold_at), lalu diambil yang tertinggi.',
            ];
        }

        // --- 4. Anomali harian: omzet di luar rata-rata ± 2× simpangan baku ---
        $tren = self::trenHarian($days, $storeId);
        $nilai = array_column($tren, 'omzet');
        $n = count($nilai);
        if ($n >= 7) {
            $rata = array_sum($nilai) / $n;
            $varians = array_sum(array_map(fn ($v) => ($v - $rata) ** 2, $nilai)) / $n;
            $sd = sqrt($varians);
            $atas = $rata + self::ANOMALY_SIGMA * $sd;
            $bawah = $rata - self::ANOMALY_SIGMA * $sd;
            foreach ($tren as $hari) {
                if ($hari['omzet'] > $atas) {
                    $insights[] = [
                        'jenis' => 'anomali',
                        'level' => 'baik',
                        'judul' => 'Omzet melonjak pada ' . Carbon::parse($hari['tanggal'])->format('d M Y'),
                        'detail' => 'Omzet hari itu Rp' . number_format($hari['omzet'], 0, ',', '.') . ', jauh di atas rata-rata harian Rp' . number_format((int) $rata, 0, ',', '.') . '.',
                        'cara_hitung' => 'Hari dianggap anomali bila omzetnya di atas rata-rata + 2× simpangan baku (batas atas: Rp' . number_format((int) $atas, 0, ',', '.') . '). Rata-rata harian: Rp' . number_format((int) $rata, 0, ',', '.') . ', simpangan baku: Rp' . number_format((int) $sd, 0, ',', '.') . '.',
                    ];
                } elseif ($hari['omzet'] < $bawah && $hari['omzet'] > 0) {
                    $insights[] = [
                        'jenis' => 'anomali',
                        'level' => 'peringatan',
                        'judul' => 'Omzet anjlok pada ' . Carbon::parse($hari['tanggal'])->format('d M Y'),
                        'detail' => 'Omzet hari itu hanya Rp' . number_format($hari['omzet'], 0, ',', '.') . ', jauh di bawah rata-rata harian Rp' . number_format((int) $rata, 0, ',', '.') . '.',
                        'cara_hitung' => 'Hari dianggap anomali bila omzetnya di bawah rata-rata − 2× simpangan baku (batas bawah: Rp' . number_format((int) $bawah, 0, ',', '.') . ').',
                    ];
                }
            }
        }

        // --- 5. Rekomendasi restock: stok < 7 hari penjualan rata-rata ---
        foreach (self::productsQuery($storeId)->orderBy('nama')->get() as $produk) {
            $terjualPeriode = $produk->terjual($dari, $sampai);
            $rataHarian = $terjualPeriode / $days;
            if ($rataHarian > 0) {
                $sisaHari = $produk->stok / $rataHarian;
                if ($sisaHari < self::RESTOCK_DAYS) {
                    $insights[] = [
                        'jenis' => 'restock',
                        'level' => 'peringatan',
                        'judul' => "Restock {$produk->nama}: stok habis dalam ±" . max(1, (int) round($sisaHari)) . ' hari',
                        'detail' => "Stok tersisa {$produk->stok} pcs, rata-rata terjual " . number_format($rataHarian, 1, ',', '.') . " pcs/hari dalam {$days} hari terakhir ({$terjualPeriode} pcs). Segera pesan ulang sebelum kehabisan.",
                        'cara_hitung' => 'Sisa hari = stok ÷ rata-rata pcs terjual per hari. Peringatan muncul bila sisa hari < ' . self::RESTOCK_DAYS . ' hari.',
                    ];
                }
            }
        }

        return $insights;
    }
}
