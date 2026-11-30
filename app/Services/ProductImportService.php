<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

/**
 * Hari 6-7 SaaS: impor produk dari CSV.
 * Kolom: nama, kategori, harga, stok (baris pertama = header).
 * Setiap baris yang gagal dicatat alasannya, bukan menggagalkan seluruh file.
 */
class ProductImportService
{
    public const HEADER = ['nama', 'kategori', 'harga', 'stok'];

    /** Contoh isi template CSV (header + 2 baris contoh). */
    public static function template(): string
    {
        $baris = [self::HEADER, ['Kopi Gula Aren', 'Minuman', '8000', '24'], ['Teh Melati', 'Minuman', '5000', '30']];
        $out = '';
        foreach ($baris as $b) {
            $out .= implode(',', $b) . "\n";
        }

        return $out;
    }

    /**
     * @return array{total:int, berhasil:int, dilewati:array<int, array{baris:int, alasan:string}>}
     */
    public function impor(Store $store, string $path): array
    {
        $hasil = ['total' => 0, 'berhasil' => 0, 'dilewati' => []];

        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new \RuntimeException('File CSV tidak bisa dibaca.');
        }

        try {
            $header = $this->bacaHeader($handle);
            if (! $header || ! in_array('nama', $header, true)) {
                throw new \RuntimeException('Header CSV tidak dikenali. Pakai template: nama, kategori, harga, stok.');
            }

            $namaSudahAda = Product::where('store_id', $store->id)->pluck('nama')->map(fn ($n) => mb_strtolower(trim($n)))->all();
            $barisKe = 1;

            DB::transaction(function () use ($handle, $header, $store, &$hasil, &$namaSudahAda, &$barisKe) {
                while (($row = fgetcsv($handle)) !== false) {
                    $barisKe++;
                    if ($this->barisKosong($row)) {
                        continue;
                    }
                    $hasil['total']++;
                    $data = $this->petakan($header, $row);

                    $alasan = $this->validasi($data, $store, $namaSudahAda);
                    if ($alasan) {
                        $hasil['dilewati'][] = ['baris' => $barisKe, 'alasan' => $alasan];
                        continue;
                    }

                    Product::create([
                        'store_id' => $store->id,
                        'nama' => $data['nama'],
                        'kategori' => $data['kategori'] ?: 'Lainnya',
                        'harga' => (int) $data['harga'],
                        'stok' => (int) $data['stok'],
                        'aktif' => true,
                    ]);
                    $namaSudahAda[] = mb_strtolower($data['nama']);
                    $hasil['berhasil']++;
                }
            });
        } finally {
            fclose($handle);
        }

        return $hasil;
    }

    /** @return array<int, string>|null */
    private function bacaHeader($handle): ?array
    {
        $row = fgetcsv($handle);
        if ($row === false) {
            return null;
        }

        return array_map(function ($h) {
            // Hapus BOM di awal file.
            $h = trim((string) $h);

            return ltrim($h, "\xEF\xBB\xBF");
        }, $row);
    }

    private function barisKosong(array $row): bool
    {
        return count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0;
    }

    private function petakan(array $header, array $row): array
    {
        $data = ['nama' => '', 'kategori' => '', 'harga' => '', 'stok' => ''];
        foreach ($header as $i => $kolom) {
            $kolom = mb_strtolower(trim($kolom));
            if (array_key_exists($kolom, $data)) {
                $data[$kolom] = trim((string) ($row[$i] ?? ''));
            }
        }

        return $data;
    }

    private function validasi(array $data, Store $store, array $namaSudahAda): ?string
    {
        if ($data['nama'] === '') {
            return 'Nama produk kosong.';
        }
        if (in_array(mb_strtolower($data['nama']), $namaSudahAda, true)) {
            return "Produk '{$data['nama']}' sudah ada di toko.";
        }
        if ($data['harga'] !== '' && (! is_numeric($data['harga']) || (float) $data['harga'] < 0)) {
            return "Harga '{$data['harga']}' tidak valid.";
        }
        if ($data['stok'] !== '' && ! ctype_digit($data['stok'])) {
            return "Stok '{$data['stok']}' harus bilangan bulat.";
        }
        // Hari 5 SaaS: batas paket tetap berlaku saat impor.
        if (! $store->fresh()->bolehTambahProduk()) {
            return 'Batas paket tercapai (trial maks 50 produk). Upgrade ke Pro untuk produk tanpa batas.';
        }

        return null;
    }
}
