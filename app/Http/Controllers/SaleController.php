<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    /** store_id pengguna login; null = admin platform (lihat semua toko). */
    private function storeId(Request $request): ?int
    {
        return $request->user()->isAdmin() ? null : $request->user()->store_id;
    }

    /** Batasi query penjualan ke produk milik satu toko. */
    private function scopeToStore($query, ?int $storeId)
    {
        return $storeId
            ? $query->whereHas('product', fn ($p) => $p->where('store_id', $storeId))
            : $query;
    }

    public function index(Request $request)
    {
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $productId = $request->query('produk');
        $channel = $request->query('channel');

        $q = $this->scopeToStore(Sale::with('product.store')->orderByDesc('sold_at'), $this->storeId($request));
        if ($dari) {
            $q->whereDate('sold_at', '>=', $dari);
        }
        if ($sampai) {
            $q->whereDate('sold_at', '<=', $sampai);
        }
        if ($productId) {
            $q->where('product_id', $productId);
        }
        if ($channel) {
            $q->where('channel', $channel);
        }

        $sales = $q->paginate(25)->withQueryString();
        $totalOmzet = (int) (clone $q)->sum(DB::raw('jumlah * harga_saat_jual'));

        return view('sales.index', [
            'sales' => $sales,
            'totalOmzet' => $totalOmzet,
            'produks' => Product::forStore($this->storeId($request))->orderBy('nama')->get(),
            'filter' => ['dari' => $dari, 'sampai' => $sampai, 'produk' => $productId, 'channel' => $channel],
        ]);
    }

    public function create(Request $request)
    {
        // Hanya produk aktif yang bisa dipilih — produk nonaktif tidak dijual lagi.
        return view('sales.create', ['produks' => Product::forStore($this->storeId($request))->aktif()->orderBy('nama')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'jumlah' => 'required|integer|min:1',
            'channel' => 'required|in:offline,online',
            'sold_at' => 'required|date|before_or_equal:now',
        ]);

        $product = Product::findOrFail($data['product_id']);

        // Hari 4 SaaS: admin tidak boleh mencatat transaksi ke toko mana pun.
        if ($request->user()->isAdmin()) {
            abort(403, 'Admin platform tidak bisa mencatat transaksi toko.');
        }

        // Hari 10 SaaS: toko dibekukan tidak bisa tambah transaksi (bisa login & lihat data).
        $store = $request->user()->store;
        if ($store && $store->isDibekukan()) {
            return back()->withErrors([
                'toko' => 'Akun tokomu dibekukan karena masa aktif sudah habis lebih dari 3 hari. Bayar Pro Rp49.000/bulan di halaman Langganan untuk mengaktifkan lagi. Datamu tetap tersimpan.',
            ])->withInput();
        }

        // Moderasi admin (1 Des 2026): toko diblokir juga tidak bisa tambah
        // transaksi — sama seperti dibekukan, tapi alasannya pelanggaran.
        if ($store && $store->isDiblokir()) {
            return back()->withErrors([
                'toko' => 'Akun tokomu diblokir oleh admin: ' . ($store->alasan_blokir ?? 'pelanggaran ketentuan') . '. Datamu tetap tersimpan. Hubungi kami di suwito.officialmail@gmail.com bila ada yang perlu dijelaskan.',
            ])->withInput();
        }

        // Hari 1-2 SaaS: tidak boleh menjual produk toko lain.
        if ($product->store_id !== $request->user()->store_id) {
            AuditLog::record($request->user(), 'akses_ditolak', "Mencoba menjual produk {$product->nama} milik toko lain.", $product->store_id);
            abort(403, 'Produk ini milik toko lain.');
        }

        if (! $product->aktif) {
            return back()->withErrors(['product_id' => "Produk {$product->nama} sudah nonaktif dan tidak dijual lagi."])->withInput();
        }

        if ($data['jumlah'] > $product->stok) {
            return back()->withErrors(['jumlah' => "Stok {$product->nama} hanya {$product->stok} pcs, tidak cukup untuk {$data['jumlah']} pcs."])->withInput();
        }

        $sale = DB::transaction(function () use ($data, $product, $request) {
            // Kunci baris produk supaya dua transaksi bersamaan tidak menjual stok yang sama.
            $product = Product::whereKey($product->id)->lockForUpdate()->first();
            if ($data['jumlah'] > $product->stok) {
                throw new \DomainException("Stok {$product->nama} hanya {$product->stok} pcs.");
            }
            $product->decrement('stok', $data['jumlah']);

            return Sale::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'sold_at' => $data['sold_at'],
                'jumlah' => $data['jumlah'],
                'harga_saat_jual' => $product->harga,
                'channel' => $data['channel'],
            ]);
        });

        AuditLog::record($request->user(), 'tambah_transaksi', "Jual {$sale->jumlah} × {$product->nama} (Rp" . number_format($sale->total(), 0, ',', '.') . ", {$sale->channel}).");

        return redirect()->route('sales.index')->with('sukses', 'Transaksi dicatat. Stok ' . $product->nama . ' berkurang ' . $sale->jumlah . ' pcs.');
    }

    /** Ekspor laporan CSV untuk periode yang difilter (kolom sama seperti daftar). */
    public function exportCsv(Request $request)
    {
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $productId = $request->query('produk');
        $channel = $request->query('channel');

        $q = $this->scopeToStore(Sale::with('product')->orderBy('sold_at'), $this->storeId($request));
        if ($dari) {
            $q->whereDate('sold_at', '>=', $dari);
        }
        if ($sampai) {
            $q->whereDate('sold_at', '<=', $sampai);
        }
        if ($productId) {
            $q->where('product_id', $productId);
        }
        if ($channel) {
            $q->where('channel', $channel);
        }
        $sales = $q->get();

        $namaFile = 'laporan-penjualan-' . ($dari ?? 'awal') . '-sd-' . ($sampai ?? 'akhir') . '.csv';

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Jam', 'Produk', 'Kategori', 'Jumlah', 'Harga Satuan (Rp)', 'Total (Rp)', 'Channel']);
            foreach ($sales as $s) {
                fputcsv($out, [
                    $s->sold_at->format('Y-m-d'),
                    $s->sold_at->format('H:i'),
                    $s->product->nama,
                    $s->product->kategori,
                    $s->jumlah,
                    $s->harga_saat_jual,
                    $s->total(),
                    $s->channel,
                ]);
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv']);
    }
}
