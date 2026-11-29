<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $kategori = $request->query('kategori');
        $status = $request->query('status', 'semua');
        $q = Product::query()->orderBy('nama');
        if ($kategori) {
            $q->where('kategori', $kategori);
        }
        if ($status === 'aktif') {
            $q->where('aktif', true);
        } elseif ($status === 'nonaktif') {
            $q->where('aktif', false);
        }
        $kategoris = Product::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('products.index', [
            'produks' => $q->get(),
            'kategoris' => $kategoris,
            'kategori' => $kategori,
            'status' => $status,
        ]);
    }

    public function show(Product $product, Request $request)
    {
        $days = (int) $request->query('periode', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }
        $p = \App\Services\InsightService::periode($days);

        $riwayat = $product->sales()
            ->whereDate('sold_at', '>=', $p['dari']->toDateString())
            ->whereDate('sold_at', '<=', $p['sampai']->toDateString())
            ->orderByDesc('sold_at')->limit(50)->get();

        return view('products.show', [
            'product' => $product,
            'days' => $days,
            'terjual' => $product->terjual($p['dari']->toDateString(), $p['sampai']->toDateString()),
            'omzet' => $product->omzet($p['dari']->toDateString(), $p['sampai']->toDateString()),
            'riwayat' => $riwayat,
        ]);
    }

    public function create()
    {
        return view('products.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'kategori' => 'required|string|max:50',
            'harga' => 'required|integer|min:100',
            'stok' => 'required|integer|min:0',
        ]);

        $product = Product::create($data);
        AuditLog::record($request->user(), 'tambah_produk', "Produk baru: {$product->nama} (Rp" . number_format($product->harga, 0, ',', '.') . ", stok {$product->stok}).");

        return redirect()->route('products.show', $product)->with('sukses', "Produk {$product->nama} ditambahkan.");
    }

    public function edit(Product $product)
    {
        return view('products.edit', ['product' => $product]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'kategori' => 'required|string|max:50',
            'harga' => 'required|integer|min:100',
            'stok' => 'required|integer|min:0',
        ]);
        $data['aktif'] = $request->boolean('aktif');

        $lama = "{$product->nama} (Rp" . number_format($product->harga, 0, ',', '.') . ", stok {$product->stok})";
        $product->update($data);
        AuditLog::record($request->user(), 'edit_produk', "Produk diubah: {$lama} → {$product->nama} (Rp" . number_format($product->harga, 0, ',', '.') . ", stok {$product->stok}" . ($product->aktif ? '' : ', nonaktif') . ').');

        return redirect()->route('products.show', $product)->with('sukses', "Produk {$product->nama} diperbarui.");
    }

    /**
     * Hapus produk HANYA bila belum pernah terjual. Produk yang sudah punya
     * riwayat penjualan tidak boleh dihapus — transaksi lama harus tetap
     * bisa dilacak. Alternatif yang benar: nonaktifkan produk.
     */
    public function destroy(Request $request, Product $product)
    {
        if ($product->punyaRiwayat()) {
            return back()->withErrors([
                'hapus' => "Produk {$product->nama} tidak bisa dihapus karena sudah ada riwayat penjualan. Nonaktifkan saja supaya tidak muncul lagi di tambah transaksi, riwayatnya tetap tersimpan.",
            ]);
        }

        $nama = $product->nama;
        $product->delete();
        AuditLog::record($request->user(), 'hapus_produk', "Produk dihapus: {$nama}.");

        return redirect()->route('products.index')->with('sukses', "Produk {$nama} dihapus.");
    }

    /** Alihkan status aktif/nonaktif. Riwayat penjualan produk tetap ada. */
    public function toggleAktif(Request $request, Product $product)
    {
        $product->update(['aktif' => ! $product->aktif]);
        $aksi = $product->aktif ? 'aktifkan_produk' : 'nonaktifkan_produk';
        $kata = $product->aktif ? 'diaktifkan kembali' : 'dinonaktifkan';
        AuditLog::record($request->user(), $aksi, "Produk {$product->nama} {$kata}.");

        return back()->with('sukses', "Produk {$product->nama} {$kata}.");
    }
}
