<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    /** Kasir hanya untuk owner toko; admin platform tidak punya toko. */
    private function tolakAdmin(Request $request): void
    {
        if ($request->user()->isAdmin()) {
            abort(403, 'Admin platform tidak bisa memakai Kasir toko.');
        }
    }

    public function index(Request $request)
    {
        $this->tolakAdmin($request);
        $store = $request->user()->store;
        $produks = Product::forStore($request->user()->store_id)->aktif()->orderBy('nama')->get();

        return view('kasir.index', [
            'toko' => $store,
            // Moderasi admin (1 Des 2026): toko diblokir ikut menonaktifkan
            // Kasir — flag 'dibekukan' yang sama dipakai JS untuk mengunci
            // tombol Bayar, jadi checkout tetap terkunci untuk keduanya.
            'dibekukan' => $store ? ($store->isDibekukan() || $store->isDiblokir()) : false,
            'diblokir' => $store ? $store->isDiblokir() : false,
            'alasanBlokir' => $store?->alasan_blokir,
            'produks' => $produks,
            'produksJson' => $produks->map(fn ($p) => [
                'id' => $p->id, 'nama' => $p->nama, 'harga' => $p->harga,
                'stok' => $p->stok, 'barcode' => $p->barcode,
            ])->values()->all(),
        ]);
    }

    public function bayar(Request $request)
    {
        $this->tolakAdmin($request);

        $data = $request->validate([
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.jumlah' => 'required|integer|min:1|max:1000',
            'metode_bayar' => 'required|in:tunai,qris,transfer',
            'tunai_diterima' => 'nullable|integer|min:0',
        ]);

        // Hari 10 SaaS: toko dibekukan tidak bisa tambah transaksi — aturan
        // yang sama dengan pencatatan manual (bisa login & lihat data).
        $store = $request->user()->store;
        if ($store && $store->isDibekukan()) {
            return back()->withErrors([
                'toko' => 'Akun tokomu dibekukan karena masa aktif sudah habis lebih dari 3 hari. Bayar Pro Rp49.000/bulan di halaman Langganan untuk mengaktifkan lagi. Datamu tetap tersimpan.',
            ])->withInput();
        }

        // Moderasi admin (1 Des 2026): toko diblokir juga tidak bisa
        // checkout Kasir — alasannya pelanggaran, bukan telat bayar.
        if ($store && $store->isDiblokir()) {
            return back()->withErrors([
                'toko' => 'Akun tokomu diblokir oleh admin: ' . ($store->alasan_blokir ?? 'pelanggaran ketentuan') . '. Datamu tetap tersimpan. Hubungi kami di suwito.officialmail@gmail.com bila ada yang perlu dijelaskan.',
            ])->withInput();
        }

        // Gabungkan baris yang produknya sama (mis. diketuk dua kali).
        $jumlahPerProduk = [];
        foreach ($data['items'] as $item) {
            $jumlahPerProduk[$item['product_id']] = ($jumlahPerProduk[$item['product_id']] ?? 0) + $item['jumlah'];
        }

        $produks = Product::whereIn('id', array_keys($jumlahPerProduk))->get()->keyBy('id');

        // Semua produk harus milik toko ini dan masih aktif.
        foreach ($jumlahPerProduk as $id => $jumlah) {
            $p = $produks[$id];
            if ($p->store_id !== $request->user()->store_id) {
                AuditLog::record($request->user(), 'akses_ditolak', "Mencoba menjual produk {$p->nama} milik toko lain lewat Kasir.", $p->store_id);
                abort(403, 'Produk ini milik toko lain.');
            }
            if (! $p->aktif) {
                return back()->withErrors(['items' => "Produk {$p->nama} sudah nonaktif dan tidak dijual lagi."])->withInput();
            }
        }

        // Harga selalu diambil dari database — harga di halaman kasir hanya
        // tampilan dan tidak boleh dipercaya.
        $total = 0;
        foreach ($jumlahPerProduk as $id => $jumlah) {
            $total += $produks[$id]->harga * $jumlah;
        }

        if ($data['metode_bayar'] === 'tunai' && (($data['tunai_diterima'] ?? 0) < $total)) {
            return back()->withErrors([
                'tunai_diterima' => 'Uang tunai yang diterima (Rp' . number_format($data['tunai_diterima'] ?? 0, 0, ',', '.') . ') kurang dari total Rp' . number_format($total, 0, ',', '.') . '.',
            ])->withInput();
        }

        try {
            $kodeStruk = DB::transaction(function () use ($jumlahPerProduk, $produks, $request, $data) {
                $sales = [];
                foreach ($jumlahPerProduk as $id => $jumlah) {
                    // Kunci baris produk supaya dua kasir bersamaan tidak
                    // menjual stok yang sama.
                    $p = Product::whereKey($id)->lockForUpdate()->first();
                    if ($jumlah > $p->stok) {
                        throw new \DomainException("Stok {$p->nama} hanya {$p->stok} pcs, tidak cukup untuk {$jumlah} pcs.");
                    }
                    $p->decrement('stok', $jumlah);

                    $sales[] = Sale::create([
                        'product_id' => $p->id,
                        'user_id' => $request->user()->id,
                        'sold_at' => now(),
                        'jumlah' => $jumlah,
                        'harga_saat_jual' => $p->harga,
                        'channel' => 'offline',
                        'metode_bayar' => $data['metode_bayar'],
                        'tunai_diterima' => $data['metode_bayar'] === 'tunai' ? $data['tunai_diterima'] : null,
                    ]);
                }

                // Kode struk dari ID penjualan pertama: unik tanpa perlu
                // menghitung nomor urut yang rawan tabrakan.
                $kode = 'STR-' . now()->format('Ymd') . '-' . str_pad((string) $sales[0]->id, 5, '0', STR_PAD_LEFT);
                Sale::whereIn('id', collect($sales)->pluck('id'))->update(['kode_struk' => $kode]);

                return $kode;
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['items' => $e->getMessage()])->withInput();
        }

        AuditLog::record($request->user(), 'kasir_bayar', "Kasir: {$kodeStruk} — " . count($jumlahPerProduk) . ' item, total Rp' . number_format($total, 0, ',', '.') . " ({$data['metode_bayar']}).");

        return redirect()->route('kasir.struk', $kodeStruk)->with('sukses', 'Pembayaran berhasil. Struk ' . $kodeStruk . ' sudah tersimpan dan masuk ke dashboard.');
    }

    public function struk(Request $request, string $kode)
    {
        $this->tolakAdmin($request);

        $sales = Sale::with('product')
            ->where('kode_struk', $kode)
            ->whereHas('product', fn ($p) => $p->where('store_id', $request->user()->store_id))
            ->orderBy('id')
            ->get();

        if ($sales->isEmpty()) {
            abort(404);
        }

        $toko = $request->user()->store;
        $total = $sales->sum(fn ($s) => $s->total());
        $metode = $sales->first()->metode_bayar;

        $teksWa = "Struk " . ($toko->nama ?? 'Toko') . " ({$kode})\n"
            . $sales->map(fn ($s) => "{$s->jumlah} × {$s->product->nama} — Rp" . number_format($s->total(), 0, ',', '.'))->implode("\n")
            . "\nTOTAL Rp" . number_format($total, 0, ',', '.') . ' (LUNAS)';

        return view('kasir.struk', [
            'toko' => $toko,
            'sales' => $sales,
            'kode' => $kode,
            'total' => $total,
            'metode' => $metode,
            'tunai' => $sales->first()->tunai_diterima,
            'waktu' => $sales->first()->sold_at,
            'teksWa' => $teksWa,
        ]);
    }
}
