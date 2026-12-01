<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Services\ProductImportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Hari 1-2 SaaS: tolak akses ke produk toko lain (403), bukan cuma
     * sembunyikan dari daftar. Admin platform boleh MELIHAT semua toko.
     * Hari 4 SaaS: admin TIDAK BOLEH menulis ke data toko (tambah/edit/
     * hapus/nonaktifkan) — itu urusan owner toko itu sendiri. Percobaan
     * akses yang ditolak dicatat di audit log toko yang datanya dibuka.
     */
    private function authorizeProduct(Request $request, Product $product): void
    {
        $user = $request->user();
        if (! $user->isAdmin() && $product->store_id !== $user->store_id) {
            AuditLog::record($user, 'akses_ditolak', "Mencoba membuka produk {$product->nama} milik toko lain.", $product->store_id);
            abort(403, 'Produk ini milik toko lain.');
        }
    }

    /**
     * Moderasi admin (1 Des 2026): toko diblokir tidak bisa tambah, ubah,
     * hapus, atau impor produk — supaya barang yang melanggar tidak bisa
     * dipajang lagi. Penjualan sudah diblokir di SaleController/Kasir.
     */
    private function tolakBilaDiblokir(?\App\Models\Store $store): void
    {
        if ($store && $store->isDiblokir()) {
            abort(403, 'Toko diblokir oleh admin: ' . ($store->alasan_blokir ?? 'pelanggaran ketentuan') . '. Produk tidak bisa diubah selama diblokir.');
        }
    }

    /** Tulis ke produk: hanya owner toko pemilik produk; admin ditolak. */
    private function authorizeProductWrite(Request $request, Product $product): void
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            abort(403, 'Admin platform tidak bisa mengubah produk toko.');
        }
        $this->authorizeProduct($request, $product);
        $this->tolakBilaDiblokir($product->store);
    }

    private function storeId(Request $request): ?int
    {
        return $request->user()->isAdmin() ? null : $request->user()->store_id;
    }

    public function index(Request $request)
    {
        $kategori = $request->query('kategori');
        $status = $request->query('status', 'semua');
        $q = Product::forStore($this->storeId($request))->with('store')->orderBy('nama');
        if ($kategori) {
            $q->where('kategori', $kategori);
        }
        if ($status === 'aktif') {
            $q->where('aktif', true);
        } elseif ($status === 'nonaktif') {
            $q->where('aktif', false);
        }
        $kategoris = Product::forStore($this->storeId($request))->select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        // Hari 5 SaaS: banner upgrade bila paket trial hampir/ sudah penuh.
        $paket = null;
        if (! $request->user()->isAdmin() && $request->user()->store) {
            $paket = $request->user()->store->infoPaket();
        }

        return view('products.index', [
            'produks' => $q->get(),
            'kategoris' => $kategoris,
            'kategori' => $kategori,
            'status' => $status,
            'paket' => $paket,
        ]);
    }

    public function show(Product $product, Request $request)
    {
        $this->authorizeProduct($request, $product);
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

    /** Hari 6-7 SaaS: form impor CSV. */
    public function showImport()
    {
        return view('products.import');
    }

    /** Hari 6-7 SaaS: unduh template CSV. */
    public function template()
    {
        return response(ProductImportService::template(), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template-produk.csv"',
        ]);
    }

    /** Hari 6-7 SaaS: proses file CSV yang diunggah. */
    public function import(Request $request, ProductImportService $service)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $store = $request->user()->store;
        if (! $store) {
            abort(403, 'Akun ini belum punya toko. Daftar dulu sebagai pemilik toko.');
        }
        $this->tolakBilaDiblokir($store);

        try {
            $hasil = $service->impor($store, $request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        AuditLog::record($request->user(), 'impor_produk', "Impor CSV: {$hasil['berhasil']} produk berhasil, " . count($hasil['dilewati']) . ' baris dilewati.', $store->id);

        return back()->with('sukses', "Impor selesai: {$hasil['berhasil']} produk ditambahkan dari {$hasil['total']} baris.")
            ->with('hasil_impor', $hasil);
    }

    public function create()
    {
        return view('products.create');
    }

    public function store(Request $request)
    {
        // Barcode kosong dikirim sebagai string kosong oleh form; ubah ke
        // null supaya tidak bentrok dengan aturan unik per toko.
        $request->merge(['barcode' => $request->input('barcode') ?: null]);
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'barcode' => ['nullable', 'string', 'max:50', Rule::unique('products')->where('store_id', $request->user()->store_id)],
            'kategori' => 'required|string|max:50',
            'harga' => 'required|integer|min:100',
            'stok' => 'required|integer|min:0',
        ]);

        // Hari 4 SaaS: admin tidak punya toko dan tidak boleh menambah
        // produk ke toko orang lain (sebelumnya diam-diam memakai toko pertama).
        if ($request->user()->isAdmin()) {
            abort(403, 'Admin platform tidak bisa menambah produk ke toko.');
        }
        $storeId = $this->storeId($request);
        if (! $storeId) {
            abort(403, 'Akun ini belum punya toko. Daftar dulu sebagai pemilik toko.');
        }

        // Hari 5 SaaS: toko trial dibatasi 50 produk.
        $store = \App\Models\Store::find($storeId);
        $this->tolakBilaDiblokir($store);
        if ($store && ! $store->bolehTambahProduk()) {
            return back()->withErrors([
                'batas' => "Paket Trial dibatasi 50 produk dan tokomu sudah memakai semuanya. Upgrade ke Pro Rp49.000/bulan untuk produk tanpa batas. Buka halaman Langganan untuk bayar.",
            ])->withInput();
        }

        $data['store_id'] = $storeId;

        $product = Product::create($data);
        AuditLog::record($request->user(), 'tambah_produk', "Produk baru: {$product->nama} (Rp" . number_format($product->harga, 0, ',', '.') . ", stok {$product->stok}).");

        return redirect()->route('products.show', $product)->with('sukses', "Produk {$product->nama} ditambahkan.");
    }

    public function edit(Product $product, Request $request)
    {
        $this->authorizeProductWrite($request, $product);

        return view('products.edit', ['product' => $product]);
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProductWrite($request, $product);
        $request->merge(['barcode' => $request->input('barcode') ?: null]);
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'barcode' => ['nullable', 'string', 'max:50', Rule::unique('products')->where('store_id', $product->store_id)->ignore($product->id)],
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
        $this->authorizeProductWrite($request, $product);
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
        $this->authorizeProductWrite($request, $product);
        $product->update(['aktif' => ! $product->aktif]);
        $aksi = $product->aktif ? 'aktifkan_produk' : 'nonaktifkan_produk';
        $kata = $product->aktif ? 'diaktifkan kembali' : 'dinonaktifkan';
        AuditLog::record($request->user(), $aksi, "Produk {$product->nama} {$kata}.");

        return back()->with('sukses', "Produk {$product->nama} {$kata}.");
    }
}
