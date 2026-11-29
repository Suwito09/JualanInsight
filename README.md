# JualanInsight — Dashboard Monitoring Penjualan + AI Insight

Dashboard penjualan untuk toko kelontong/sembako: ringkasan omzet, tren harian,
produk terlaris & lambat, dan **Insight Otomatis dari Data** — temuan yang
dihitung langsung dari data penjualan (berbasis aturan, bukan model AI
eksternal dan tanpa API key apa pun).

> Catatan nama: "JualanInsight" adalah nama yang dipilih untuk proyek
> portfolio ini. Bila ada produk lain dengan nama mirip, itu kebetulan —
> proyek ini dibuat dari nol oleh Suwito sebagai latihan/portfolio.

## Cara menjalankan

```bash
cd dashboard-penjualan-ai
php artisan migrate:fresh --seed
php artisan serve
php artisan test
```

- PHP 8.5, Laravel 13.44.1, SQLite, Blade + CSS polos (tanpa library JS/CSS luar).
- Mail driver `log` — link verifikasi email tercatat di `storage/logs/laravel.log`.

## Akun demo (password: `demo1234`)

| Peran | Email |
|---|---|
| Admin | admin@demo.local |
| Pemilik toko (owner) | owner@demo.local |

Registrasi publik hanya membuat akun owner; admin hanya dari seeder.

## Fitur

- **Dashboard** — kartu ringkasan (omzet hari ini, 7 hari, 30 hari, total
  transaksi, rata-rata per transaksi, produk terlaris), grafik tren omzet
  harian 30 hari (SVG murni, dibuat sendiri), tabel produk terlaris &
  produk lambat, filter periode (7/30/90 hari) dan kategori.
- **Insight Otomatis dari Data** (`/insight`) — 5 jenis insight, masing-masing
  dengan angka pendukung dan penjelasan cara hitungnya (lihat bawah).
- **Produk** — daftar + filter kategori dan status (aktif/nonaktif), detail
  produk dengan riwayat penjualan, tambah produk, **edit produk** (nama,
  kategori, harga, stok, status aktif), dan **hapus produk dengan pengaman**:
  produk yang sudah punya riwayat penjualan **tidak bisa dihapus** (transaksi
  lama harus tetap bisa dilacak) — solusinya **nonaktifkan** produk: produk
  nonaktif tidak muncul lagi di pilihan tambah transaksi, tapi riwayat
  penjualannya tetap tersimpan dan detail produk tetap bisa dibuka. Produk
  yang belum pernah terjual boleh dihapus (dengan konfirmasi). Harga baru
  hanya berlaku untuk transaksi berikutnya; transaksi lama tetap mencatat
  harga saat itu. Semua perubahan produk dicatat di audit log.
- **Transaksi** — daftar dengan filter tanggal/produk/channel, catat transaksi
  manual (stok otomatis berkurang, transaksi melebihi stok ditolak), ekspor
  laporan CSV per periode.
- **Admin** — ringkasan pengguna/produk/transaksi + log audit (append-only).

## Cara kerja insight (rumus tiap jenis)

Semua dihitung di `app/Services/InsightService.php` dari tabel `sales`.
Tidak ada machine learning, tidak ada panggilan API eksternal.

1. **Pertumbuhan tercepat** — bandingkan jumlah pcs terjual pada periode
   terpilih dengan periode sebelumnya yang panjangnya sama:
   `pertumbuhan = (terjual_sekarang − terjual_sebelumnya) ÷ terjual_sebelumnya`.
   Hanya produk dengan penjualan sebelumnya > 0 dan terjual sekarang ≥ 5 pcs.
2. **Produk lambat** — produk yang tidak ada satu pun transaksi dalam
   14 hari terakhir.
3. **Hari & jam tersibuk** — omzet dikelompokkan per hari dalam seminggu dan
   per jam transaksi (`sold_at`), diambil yang tertinggi.
4. **Anomali harian** — hari yang omzetnya di luar `rata-rata ± 2× simpangan
   baku` omzet harian pada periode terpilih.
5. **Rekomendasi restock** — `sisa hari = stok ÷ rata-rata pcs terjual per hari`.
   Peringatan muncul bila sisa hari < 7 hari.

## Data seed (simulasi, deterministik)

`database/seeders/DatabaseSeeder.php` memakai `mt_srand(20261129)` sehingga
angka dashboard bisa direproduksi setiap kali `migrate:fresh --seed` dijalankan:

- 12 produk sembako & kebutuhan harian (Rp4.000–Rp62.500).
- 187 transaksi selama 90 hari terakhir, dengan pola: akhir pekan lebih
  ramai, jam sore/malam (16.00–20.00) paling sibuk.
- Pola yang disengaja supaya insight teruji: Susu UHT & Tepung Terigu tidak
  terjual 14 hari terakhir; satu hari lonjakan borongan (20 Okt 2026,
  Rp1.564.500) untuk deteksi anomali; stok Beras/Minyak/Mie disetel tipis
  (< 7 hari penjualan rata-rata) untuk rekomendasi restock.
- Stok akhir = rata-rata terjual/hari × "cover" hari per produk.

Angka hasil seed (29 Nov 2026): omzet 30 hari Rp2.365.000 (65 transaksi),
produk terlaris Beras Premium 5 kg (19 pcs), 8 insight muncul pada periode
30 hari, 7 insight pada periode 90 hari.

## Batasan (jujur)

- **Insight berbasis aturan, bukan model ML** — tidak ada prediksi statistik
  di luar rumus di atas, dan tidak ada integrasi AI eksternal.
- **Data seed adalah simulasi**, bukan data toko sungguhan — cocok untuk demo
  dan portfolio, bukan untuk keputusan bisnis nyata.
- **Toko tunggal** — semua pengguna melihat data toko yang sama (tidak ada
  pemisahan multi-toko).
- **Harga jual tetap** — tidak ada riwayat perubahan harga produk; transaksi
  mencatat harga produk saat itu.
- **Tidak ada gateway pembayaran** — aplikasi ini hanya mencatat penjualan,
  bukan memproses pembayaran.
- Insight pertumbuhan butuh data periode sebelumnya; pada periode 90 hari
  pertama (belum ada data sebelumnya) insight itu tidak muncul.

## Pertanyaan terbuka (belum diputuskan)

- Apakah perlu multi-toko (satu akun owner = satu toko) atau tetap toko tunggal?
- Apakah harga produk boleh berubah dan riwayat harganya perlu disimpan?
- Apakah perlu target omzet bulanan dan peringatan bila di bawah target?
- Apakah perlu notifikasi (mis. email) saat stok menipis, atau cukup tampil di dashboard?
- Apakah perlu impor transaksi dari file (CSV/Excel) atau cukup input manual?

## Test

23 test, 84 assertions — `tests/Feature/DashboardTest.php`,
`tests/Feature/InsightTest.php`, `tests/Feature/SaleTest.php`,
`tests/Feature/ProductTest.php`.
Mencakup: angka ringkasan dihitung benar dari seed, kelima jenis insight
terdeteksi, tambah transaksi mengurangi stok, transaksi melebihi stok ditolak,
ekspor CSV, dan guest tidak bisa mengakses dashboard tanpa login. ProductTest
mencakup: edit produk berhasil, edit dengan harga tidak valid ditolak, hapus
produk tanpa riwayat berhasil, hapus produk ber-riwayat ditolak dan produk
tetap ada, produk nonaktif hilang dari tambah transaksi tapi riwayat tetap
ada (dan bisa diaktifkan kembali), serta guest tidak bisa akses edit/hapus.
