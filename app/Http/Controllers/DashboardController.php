<?php

namespace App\Http\Controllers;

use App\Services\InsightService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $days = (int) $request->query('periode', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }
        $kategori = $request->query('kategori');

        $ringkasan = InsightService::ringkasan($days);
        $tren = InsightService::trenHarian($days);
        $terlaris = InsightService::produkTerlaris($days);
        $lambat = InsightService::produkLambat($days);
        $kategoris = \App\Models\Product::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        // Tren difilter kategori bila diminta (untuk grafik saja).
        if ($kategori) {
            $tren = $this->trenPerKategori($days, $kategori);
        }

        return view('dashboard.index', compact('days', 'kategori', 'kategoris', 'ringkasan', 'tren', 'terlaris', 'lambat'));
    }

    public function insights(Request $request)
    {
        $days = (int) $request->query('periode', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }

        return view('dashboard.insights', [
            'days' => $days,
            'insights' => InsightService::semua($days),
        ]);
    }

    /** Tren harian yang hanya menghitung penjualan produk dari satu kategori. */
    private function trenPerKategori(int $days, string $kategori): array
    {
        $p = InsightService::periode($days);
        $rows = \App\Models\Sale::join('products', 'products.id', '=', 'sales.product_id')
            ->select(\DB::raw("DATE(sold_at) as tanggal"), \DB::raw('SUM(jumlah * harga_saat_jual) as omzet'))
            ->where('products.kategori', $kategori)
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
}
