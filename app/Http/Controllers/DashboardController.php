<?php

namespace App\Http\Controllers;

use App\Services\InsightService;
use App\Services\OnboardingService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** store_id pengguna login (dashboard ini khusus owner). */
    private function storeId(Request $request): ?int
    {
        return $request->user()->store_id;
    }

    public function index(Request $request)
    {
        // Dashboard toko (stok/omzet pemilik) tidak ada di menu admin:
        // admin langsung diarahkan ke dashboard bos (/admin).
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $days = (int) $request->query('periode', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }
        $kategori = $request->query('kategori');
        $storeId = $this->storeId($request);

        $ringkasan = InsightService::ringkasan($days, $storeId);
        $tren = InsightService::trenHarian($days, $storeId);
        $terlaris = InsightService::produkTerlaris($days, 5, $storeId);
        $lambat = InsightService::produkLambat($days, 5, $storeId);
        $kategoris = \App\Models\Product::forStore($storeId)->select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        // Keputusan utama pemilik di atas angka: produk yang harus direstok,
        // diambil dari insight yang sama dengan halaman Insight.
        $restock = collect(InsightService::semua($days, $storeId))
            ->where('jenis', 'restock')->take(5)->values()->all();

        // Tren difilter kategori bila diminta (untuk grafik saja).
        if ($kategori) {
            $tren = $this->trenPerKategori($days, $kategori, $storeId);
        }

        // Hari 3 SaaS: banner onboarding untuk owner yang belum selesai.
        // Hari 5 SaaS: banner batas paket trial.
        // Hari 10 SaaS: banner pengingat masa aktif (H-3, H-1, habis, telat, dibekukan).
        $onboarding = null;
        $paket = null;
        $langganan = null;
        if (! $request->user()->isAdmin() && $request->user()->store) {
            $onboarding = OnboardingService::langkah($request->user()->store);
            $paket = $request->user()->store->infoPaket();
            $langganan = $request->user()->store->infoLangganan();
        }

        return view('dashboard.index', compact('days', 'kategori', 'kategoris', 'ringkasan', 'tren', 'terlaris', 'lambat', 'restock', 'onboarding', 'paket', 'langganan'));
    }

    public function insights(Request $request)
    {
        $days = (int) $request->query('periode', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }

        return view('dashboard.insights', [
            'days' => $days,
            'insights' => InsightService::semua($days, $this->storeId($request)),
        ]);
    }

    /** Tren harian yang hanya menghitung penjualan produk dari satu kategori. */
    private function trenPerKategori(int $days, string $kategori, ?int $storeId = null): array
    {
        $p = InsightService::periode($days);
        $rows = \App\Models\Sale::join('products', 'products.id', '=', 'sales.product_id')
            ->select(\DB::raw("DATE(sold_at) as tanggal"), \DB::raw('SUM(jumlah * harga_saat_jual) as omzet'))
            ->where('products.kategori', $kategori)
            ->when($storeId, fn ($q) => $q->where('products.store_id', $storeId))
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
