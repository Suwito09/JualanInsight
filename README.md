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

## Multi-toko / SaaS — Hari 1–2 (30 Nov 2026)

Satu instalasi dipakai banyak toko. Setiap toko punya baris sendiri di tabel
`stores` (nama, WA, `owner_id`, `status` trial/aktif/telat/dibekukan,
`plan` trial/pro, `trial_ends_at`), dan `products` + `users` punya
`store_id`. Daftar baru otomatis membuat 1 toko trial 14 hari
(`AuthController::register`, nama toko boleh kosong — default "Toko {nama}").
Dashboard, insight, daftar produk, dan transaksi selalu difilter ke toko
pengguna yang login (`InsightService::*($days, $storeId)`); admin platform
(`store_id` null) melihat semua toko. Membuka / mengedit / menjual produk
toko lain ditolak 403 di server, bukan cuma disembunyikan di tampilan.
Migrasi `2026_11_30_000002` memindahkan produk lama ke satu toko "Toko Demo"
supaya data lama tidak hilang. Status trial belum memblokir apa pun —
pembekuan & pembayaran baru di Hari 8–10 rencana SaaS.

## Onboarding — Hari 3 (30 Nov 2026)

Toko baru yang daftar langsung dapat 5 produk contoh (Beras Premium 5 kg,
Minyak Goreng 2 L, Gula Pasir 1 kg, Mie Instan, Air Mineral 600 ml —
`Store::seedContohProduk`, dipanggil dari `AuthController::register`),
bukan 12 produk seed demo. Halaman `/onboarding` memandu 3 langkah —
produk siap, catat penjualan pertama, lihat insight pertama — semuanya
dihitung langsung dari data toko (`OnboardingService::langkah`, tanpa kolom
baru; langkah 3 baru selesai kalau sudah ada transaksi DAN ada insight).
Dashboard menampilkan banner "Lanjutkan onboarding" selama belum lengkap.
Admin tidak punya toko, jadi diarahkan kembali ke dashboard bila membuka
`/onboarding`.

## Keamanan Antar-Toko — Hari 4 (30 Nov 2026)

Audit log dicatat per toko: `audit_logs.store_id` (migrasi
`2026_11_30_000003`, backfill dari toko si pelaku; null = kejadian admin
platform). `AuditLog::record()` mengisi `store_id` dari toko pengguna,
kecuali akses yang ditolak — dicatat ke toko yang datanya coba dibuka
(`akses_ditolak`). Halaman admin `/admin/audit` bisa difilter per toko
(`?toko={id}`) dan menampilkan kolom toko. Admin platform boleh MELIHAT
data semua toko, tapi TIDAK BOLEH menulis: tambah/edit/hapus/nonaktifkan
produk dan catat transaksi oleh admin ditolak 403 (sebelumnya tambah
produk oleh admin diam-diam memakai toko pertama). Percobaan membuka
produk atau menjual produk toko lain ditolak 403 dan dicatat di audit
log toko korban.

## Deploy — Hari 12 (30 Nov 2026)

Live di http://43.134.181.65 (Tencent Cloud CVM, Singapore, Ubuntu 26.04,
PHP 8.5.4, nginx 1.28.3, MySQL 8.4, Laravel 13.44.1 production). Repo
di-clone dari GitHub (commit 05a0169), `composer install --no-dev`,
migrasi MySQL jalan semua (14 tabel), database bersih tanpa seed —
pendaftaran dari HP adalah cara masuk pertama. Cron: `schedule:run`
tiap menit (pengingat & pembekuan Hari 10) + backup MySQL harian
02:00 (disimpan 7 hari di ~/backup). HTTPS sudah hidup: https://startup.click-noir.web.id (Let's Encrypt,
berlaku sampai 28 Feb 2027, auto-renew oleh certbot; HTTP dialihkan
ke HTTPS). Subdomain dipilih bos 30 Nov 2026; DNS A record sempat
salah ketik ke 43.143.181.65 lalu diperbaiki ke 43.134.181.65.
Catatan jujur: email masih mail driver `log` (SMTP asli belum
dipasang), dan tombol demo login di landing tidak berfungsi karena
tidak ada akun demo di database live (daftar akun baru saja).
Webhook Midtrans inbound bisa diuji di sini — tinggal set
notification URL di dashboard Midtrans ke
https://startup.click-noir.web.id/webhook/midtrans lalu bayar
sekali lewat aplikasi live.

## Dashboard Bos — Hari 11 (30 Nov 2026)

Halaman `/admin` (khusus admin platform) menampilkan metrik bisnis yang
dihitung dari data lewat `App\Services\MetrikBisnis`: MRR = toko Pro
aktif (langganan lunas & `paid_until` belum lewat) × Rp49.000, jumlah
toko per status (trial/aktif/telat/dibekukan), langganan baru &
pendapatan bulan ini, total pendapatan, daftar toko yang mau churn
(trial habis <= 3 hari atau Pro habis <= 7 hari, kecuali yang sudah
dibekukan), dan tabel semua toko dengan pemilik, paket, status, dan
masa berakhir. Pemilik toko tidak bisa membuka halaman ini (403).

## Pengingat & Pembekuan — Hari 10 (30 Nov 2026)

Perintah `app:periksa-langganan` (terjadwal tiap hari 08:00, lihat
`routes/console.php`) memeriksa masa aktif tiap toko
(`Store::masaBerakhir()` — trial pakai `trial_ends_at`, Pro pakai
`paid_until` langganan lunas terakhir): H-3 dan H-1 kirim email
pengingat, hari habis kirim email "sudah habis", telat 1-2 hari status
jadi `telat` (masih bisa transaksi), telat >= 3 hari status jadi
`dibekukan` + email. Pengingat yang sama tidak terkirim dua kali di
hari yang sama (dicatat di audit log). Toko dibekukan masih bisa login
dan melihat semua data, tapi tidak bisa tambah transaksi
(`SaleController` menolak dengan pesan yang jelas). Banner dashboard
menampilkan H-3, H-1, habis, telat, dan dibekukan, semua mengarah ke
halaman Langganan. Catatan jujur: email saat ini memakai mail driver
`log` (masuk ke `storage/logs/laravel.log`) — SMTP asli baru dipasang
saat deploy; dan penjadwalan butuh cron `* * * * * php artisan
schedule:run` di server. Data toko dibekukan tidak dihapus otomatis
(kebijakan: disimpan 30 hari).

## Pembayaran Midtrans — Hari 8–9 (30 Nov 2026)

Tabel `subscriptions` (toko, order_id, plan, status menunggu/lunas/
kedaluwarsa/batal, gross_amount, payment_type, paid_until). Bayar Pro
Rp49.000/bulan lewat Midtrans Snap (QRIS + transfer bank) di halaman
`/langganan` ("Langganan Saya": status paket, tanggal habis, tombol
bayar/perpanjang, riwayat bayar). Webhook `POST /webhook/midtrans`
(tanpa login/CSRF, diverifikasi `signature_key` SHA512): settlement →
status lunas, `paid_until` +30 hari, toko trial → Pro aktif; pending
tetap menunggu; deny/cancel → batal; expire → kedaluwarsa; capture
kartu kredit hanya lunas bila `fraud_status` accept. Notifikasi
settlement kedua tidak memperpanjang lagi (idempotent). Banner upgrade
sekarang mengarah ke halaman Langganan. **Teruji live di sandbox
30 Nov 2026**: kunci sandbox bos terpasang di `.env` (tidak di-push),
Snap token asli berhasil dibuat, bayar QRIS Rp49.000 via simulator
sampai settlement 13:51 WIB (order JI-LIVE-2-20261130064847), webhook
dengan data + signature asli Midtrans mengembalikan 200 dan toko uji
jadi Pro aktif sampai 30 Des 2026. Catatan jujur: lompatan terakhir
(notifikasi Midtrans → server) tidak bisa diuji dari VM ini karena
tidak ada alamat publik (terowongan Cloudflare/SSH diblokir jaringan);
bagian itu baru terbukti saat deploy Hari 12. Tanpa kunci, halaman
bayar menolak dengan pesan yang jelas. Jangan pakai kunci production
sebelum ada warung beneran mau bayar.

## Landing + Impor CSV — Hari 6–7 (30 Nov 2026)

Root `/` sekarang landing publik: masalah warung, 3 fitur utama
(dashboard, insight otomatis, impor CSV), harga Trial gratis 14 hari dan
Pro Rp49.000/bulan, tombol "Coba 14 Hari Gratis" dan "Lihat Demo"
(login demo satu klik sebagai owner@demo.local). Pengguna login
dialihkan dari `/` ke `/dashboard` (dulu dashboard ada di `/`).
Impor produk dari CSV di `/produk/impor` dengan template yang bisa
diunduh (`/produk/template.csv`, kolom nama, kategori, harga, stok):
baris rusak (nama kosong, harga/stok tidak valid, produk sudah ada,
batas paket trial tercapai) dilewati dan dilaporkan per baris, bukan
menggagalkan seluruh file. Impor menghormati batas paket Hari 5.

## Batas Paket — Hari 5 (30 Nov 2026)

Trial: maks 50 produk dan 1 pengguna; Pro Rp49.000/bulan: produk tanpa
batas dan 3 pengguna (`Store::batasProduk()`, `batasPengguna()`,
`bolehTambahProduk()`, `bolehTambahPengguna()`, `infoPaket()`). Produk
ke-51 di toko trial ditolak dengan pesan yang jelas (bukan error kasar)
dan jumlah produk tetap 50. Banner upgrade muncul di dashboard dan
halaman produk saat pemakaian >= 80% batas ("hampir penuh") atau sudah
penuh. Catatan jujur: belum ada alur tambah pengguna ke toko (pendaftaran
selalu membuat toko baru), jadi batas pengguna baru terpasang sebagai
aturan di model (`bolehTambahPengguna()`), belum ada UI yang memakainya.
Tombol upgrade belum mengarah ke mana-mana — pembayaran online baru
dibangun di Hari 8–9.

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
- **Multi-toko sudah ada, pembayaran belum** — data sudah dipisah per toko
  (Hari 1–2), tapi belum ada langganan berbayar, pengingat trial, atau
  pembekuan akun. Itu Hari 8–10 rencana SaaS.
- **Harga jual tetap** — tidak ada riwayat perubahan harga produk; transaksi
  mencatat harga produk saat itu.
- **Tidak ada gateway pembayaran** — aplikasi ini hanya mencatat penjualan,
  bukan memproses pembayaran.
- Insight pertumbuhan butuh data periode sebelumnya; pada periode 90 hari
  pertama (belum ada data sebelumnya) insight itu tidak muncul.

## Pertanyaan terbuka (belum diputuskan)

- Multi-toko sudah diputuskan (Hari 1–2): satu akun owner = satu toko.
- Apakah harga produk boleh berubah dan riwayat harganya perlu disimpan?
- Apakah perlu target omzet bulanan dan peringatan bila di bawah target?
- Apakah perlu notifikasi (mis. email) saat stok menipis, atau cukup tampil di dashboard?
- Apakah perlu impor transaksi dari file (CSV/Excel) atau cukup input manual?

## Test

80 test, 368 assertions — `tests/Feature/DashboardTest.php`,
`tests/Feature/InsightTest.php`, `tests/Feature/SaleTest.php`,
`tests/Feature/ProductTest.php`,
`tests/Feature/StoreIsolationTest.php`,
`tests/Feature/OnboardingTest.php`,
`tests/Feature/AuditPerTokoTest.php`,
`tests/Feature/BatasPaketTest.php`,
`tests/Feature/AlurTest.php` (alur end-to-end warung baru: daftar →
verifikasi email → onboarding → produk → penjualan → insight → keluar →
masuk lagi),
`tests/Feature/LandingTest.php`,
`tests/Feature/ImporCsvTest.php`,
`tests/Feature/LanggananTest.php` (Snap dipalsukan, webhook diuji dengan
signature asli),
`tests/Feature/PengingatPembekuanTest.php`,
`tests/Feature/DashboardBosTest.php`. Terakhir lulus semua pada
30 Nov 2026 dengan PHP 8.4.28 (`php8.4 artisan test`).
Mencakup: angka ringkasan dihitung benar dari seed, kelima jenis insight
terdeteksi, tambah transaksi mengurangi stok, transaksi melebihi stok ditolak,
ekspor CSV, dan guest tidak bisa mengakses dashboard tanpa login. ProductTest
mencakup: edit produk berhasil, edit dengan harga tidak valid ditolak, hapus
produk tanpa riwayat berhasil, hapus produk ber-riwayat ditolak dan produk
tetap ada, produk nonaktif hilang dari tambah transaksi tapi riwayat tetap
ada (dan bisa diaktifkan kembali), serta guest tidak bisa akses edit/hapus.
StoreIsolationTest (Hari 1–2) mencakup: daftar membuat toko trial 14 hari,
produk / transaksi toko lain ditolak 403, daftar produk & dashboard hanya
menampilkan toko sendiri, produk baru otomatis milik toko sendiri, dan
insight hanya menghitung toko sendiri.

> Catatan verifikasi 30 Nov 2026: PHP 8.4.28 dipasang di mesin ini dari
> repo Sury (atas perintah bos, setelah peringatan keamanan keyring).
> `php8.4 artisan test` lulus 30/30, `php8.4 artisan migrate:fresh --seed`
> jalan (1 toko, 2 pengguna, 12 produk). Perintah test ke depan:
> `php8.4 artisan test` — `php` biasa masih 8.3 dan akan ditolak vendor
> (butuh >= 8.4.1).
