# DESIGN.md — JualanInsight

Arah desain orisinal dari ide sendiri: **"Pasar"** — warung yang rapi,
struk belanja, papan harga, dan nomor antrean. Dibuat dari nol pada
30 Nov 2026 setelah bos berkata tampilan sebelumnya terlalu mirip
plek-ketiplek dengan web personalnya. Gaya: **retro-brutalist**
(bukan minimalis) — brutalist dari garis tinta tebal dan bayangan
keras, retro dari struk, stempel, serif, dan kertas hangat.

> Reading this as: landing + dashboard SaaS untuk pemilik warung/toko
> kelontong, dalam bahasa visual pasar tradisional yang hangat dan
> berani, dial ENERGY 3 / RHYTHM 3 / MOTION 2.

Yang tetap dijaga: angka dan klaim hanya dari data nyata atau fakta
paket, kontras teks lolos AA, dan semua gerakan mati di reduced-motion.
Skill anti-slop tidak dipakai, atas perintah bos.

## Identitas

- **Suasana:** pasar pagi yang hangat dan ramai tapi teratur. Kertas
  krem, hijau daun, oranye, dan kuning — warna dagangan, bukan warna
  korporat.
- **Motif identitas:** struk belanja (hero), papan harga (strip mono),
  tiket antrean (langkah), kartu bergaris tebal dengan bayangan keras.

## Palet

- Latar: kertas hangat (#FDF3E3), permukaan (#FFFDF7).
- Teks: hijau-hitam (#1F2A1D), sekunder (#3D4A38), muted (#6B7561).
- Garis: krem gelap (#E8DCC4).
- Hijau: #1E6B3A (aksi), #14532D (dalam), tint #E2F2E7.
- Oranye: #C2410C (teks aksen), #E8590C (stempel dan garis bawah besar).
- Kuning: #FFC53D (stiker dan tombol CTA), tint #FFF3C4.
- Label status hanya untuk status nyata.

## Tipografi

- Fraunces (serif, judul besar) — kata kunci miring hijau dengan
  garis bawah oranye bergelombang yang tergambar sendiri.
- Plus Jakarta Sans (teks dan tombol).
- JetBrains Mono (struk, papan harga, nomor tiket, label section).

## Komponen

- Header: kertas tembus pandang + blur, logo mark (awning warung + grafik menanjak + koin, dibuat di Canva, `public/img/logo-jualaninsight.png`),
  bilah progress hijau-ke-oranye.
- Tombol: hijau solid, garis 2px warna tinta, bayangan keras 3px,
  hover geser -2px. Ghost: kertas dengan garis tinta. CTA akhir:
  kuning dengan teks tinta.
- Kartu: putih, garis krem, sudut 18px, bayangan lembut. Kartu
  landing: garis tinta 2px + bayangan keras 6px, hover geser.
- Email (notifikasi reset/verifikasi, `resources/views/vendor/mail`,
  `resources/views/vendor/notifications/email.blade.php`): latar kertas,
  kartu putih bergaris hijau tua 2px + sudut 12px, logo mark di header,
  tombol hijau, subcopy Bahasa Indonesia.
- Hero: dua kolom. Kiri: stiker kuning miring, judul serif besar,
  CTA, strip papan harga mono. Kanan: struk belanja yang "tercetak"
  (item muncul berurutan), total dihitung dari data contoh, stempel
  LUNAS oranye, ujung struk zigzag, dan polaroid foto toko yang
  mengintip dari belakang.
- Pita harga: strip hijau tua miring -1 derajat, teks mono berjalan
  pelan berisi nama dan harga produk contoh asli, berhenti saat di-hover.
- Langkah: tiga tiket antrean (No. 001–003) dengan garis putus-putus.
- Harga: kartu Pro bergaris hijau 3px dengan label PRO.
- Pita CTA: hijau tua, judul serif krem dengan kata kuning miring.
- Footer: hijau-hitam dengan teks krem.

## Gerakan

- Struk "mencetak": item muncul satu per satu, lalu total, lalu
  stempel LUNAS menghentak masuk.
- Garis bawah oranye tergambar sendiri saat halaman dibuka.
- Pita harga berjalan 32 detik, section muncul halus saat digulir.
- Semua gerakan mati bila pengguna memilih reduced-motion.

## Mode Kasir (30 Nov 2026)

Alur: ketuk produk atau scan barcode → keranjang → pilih cara bayar
(Tunai / QRIS / Transfer) → Bayar → struk LUNAS keluar (cetak atau
bagikan ke WhatsApp). Satu checkout = satu kode struk (STR-TANGGAL-ID),
beberapa baris Sale dengan kode yang sama. Penjualan kasir langsung
masuk dashboard dan insight — tabel Sale yang sama, tidak ada jalur
data kedua.

- Web dulu, bukan aplikasi terpisah. Scanner USB mengetik kode + Enter
  ke kolom cari; kamera HP dan printer Bluetooth belum (nanti).
- Barcode produk opsional, unik per toko, diisi di form tambah/edit
  produk. Produk tanpa barcode tetap bisa diketuk.
- Tunai dulu: uang diterima + kembalian dihitung di kasir. QRIS yang
  didukung v1 adalah QRIS statis toko (dicatat sebagai metode bayar),
  bukan QRIS dinamis per transaksi.
- Harga selalu dihitung ulang dari database saat bayar; angka di
  halaman hanya tampilan. Stok dikunci per baris di transaksi database.
- Kasir hanya untuk owner; admin tidak bisa (403), toko dibekukan
  tidak bisa bayar. Pencatatan manual tetap ada untuk koreksi/hutang.

## Syarat & Ketentuan v1.0 (1 Des 2026)

Dokumen legal seperti perusahaan profesional, ditulis Bahasa
Indonesia, **disajikan sebagai dokumen PDF** (`/syarat-ketentuan`
mengembalikan `public/syarat-ketentuan.pdf` secara inline, bukan
halaman HTML — perintah bos 1 Des 2026). PDF dibuat dengan
`~/workspace/tools/buat_pdf_syarat.py` (fpdf2, A4, logo, header/footer
+ nomor halaman, kotak ringkasan kuning); jalankan ulang skrip itu
setiap kali isi berubah, lalu upload ulang PDF-nya (file biner tidak
bisa lewat push helper — pakai upload web GitHub seperti logo dulu).
Isinya mengikuti perilaku aplikasi yang sebenarnya: trial 14 hari
(maks 50 produk, 1 pengguna), Pro Rp49.000/bulan (tanpa batas produk,
maks 3 pengguna), bayar lewat Midtrans, pengingat H-3/H-1, toko telat
1-2 hari lalu dibekukan >=3 hari (data tetap bisa dilihat, tidak bisa
tambah penjualan), data milik pengguna dan tidak dijual, batas tanggung
jawab maksimal 1 bulan biaya langganan, hukum Indonesia dengan
Pengadilan Negeri Surabaya.

- Form daftar wajib mencentang "Saya sudah membaca dan menyetujui
  Syarat & Ketentuan" (checkbox `setuju_syarat`, tautan buka tab baru).
  Validasi server `accepted`; tanpa centang, pendaftaran ditolak.
- Waktu persetujuan dicatat di `users.terms_accepted_at` dan di audit
  log aksi `registrasi` ("Menyetujui Syarat & Ketentuan v1.0").
- Halaman syarat memakai gaya Pasar: ringkasan bahasa sederhana di
  kartu kuning, pasal bernomor dengan judul serif hijau.

## Yang TIDAK dipakai

- Statistik dan testimoni palsu; angka hanya dari data nyata atau fakta paket.
- Tiruan web personal bos atau referensi lain; ini bahasa visual sendiri.
- Foto atau ilustrasi hasil karangan; visual hero adalah foto asli
  (Ella/Unsplash) dan struk dari data contoh nyata.

## Dial

- ENERGY 3 (tegas dan hidup: serif besar, warna kuat, stempel).
- RHYTHM 3 (hero struk, pita berjalan, section berurutan, pita CTA).
- MOTION 2 (cetak struk, gambar garis, pita, reveal; tanpa animasi
  berulang yang cepat atau berkedip).

## Moderasi toko admin (1 Des 2026)

Alasan: toko yang menjual produk ilegal atau melanggar ketentuan harus
bisa ditindak dari dashboard admin, tanpa harus utak-atik database.

- Halaman baru `/admin/toko` (menu nav "Toko" untuk admin, tombol
  "Kelola toko" di dashboard admin): daftar semua toko (pemilik, paket,
  status, jumlah produk/transaksi, masa berakhir) dengan tiga aksi.
- **Blokir**: status baru `diblokir` (kolom `status`, string — bukan
  enum), terpisah dari `dibekukan` (telat bayar). Alasan wajib diisi
  (`alasan_blokir`), status sebelum diblokir disimpan di
  `status_sebelum_blokir` supaya buka blokir mengembalikan status yang
  benar. Pemilik dikirimi email (`TokoDiblokirMail`, lewat Brevo) dan
  aksinya dicatat di audit log (`blokir_toko`).
- Toko diblokir: pemilik tetap bisa login & lihat data, tapi tidak bisa
  tambah transaksi (SaleController), checkout Kasir (KasirController +
  flag JS yang sama), atau tambah/ubah/hapus/impor produk
  (ProductController). Banner dashboard pemilik menampilkan alasan blokir
  dan menyembunyikan tautan ke halaman Langganan.
- `app:periksa-langganan` melewati toko diblokir: status blokir tidak
  boleh tertimpa pembekuan telat bayar, dan tidak ada pengingat.
- **Reset kata sandi pemilik**: kirim tautan atur ulang ke email pemilik
  lewat broker reset yang sama dengan "Lupa kata sandi?" — admin tidak
  pernah memegang kata sandi siapa pun. Kata sandi lama tetap berlaku
  sampai pemilik memakai tautan itu; yang langsung berhenti adalah
  penjualan, lewat Blokir. Audit `reset_kata_sandi_pemilik`.
- **Hapus toko**: permanen, dengan konfirmasi. Produk & penjualan ikut
  terhapus (cascade), langganan ikut terhapus, DAN akun pemilik ikut
  dihapus — hapus toko = hapus akun (keputusan bos 1 Des 2026: akun
  yang tokonya dihapus tidak boleh bisa login lagi). Token atur ulang
  kata sandi si pemilik ikut dibersihkan. Jejak audit tetap tersimpan:
  baris audit milik pemilik jadi tanpa `user_id` (nullOnDelete), dan
  audit `hapus_toko` dicatat tanpa `store_id` — nama toko + email
  pemilik ditulis di detail supaya jejaknya tetap bisa dibaca. Toko
  milik admin tidak bisa dihapus dari sini.
- Dashboard admin: kartu "Toko diblokir" di metrik status; toko diblokir
  tidak dihitung sebagai "mau churn".
- Tes: `AdminModerasiTest` (9 tes) — akses admin saja, blokir +
  pemblokiran jualan, blokir tanpa alasan ditolak, buka blokir, perintah
  periksa-langganan tidak mengubah toko diblokir, reset mengirim tautan,
  hapus beserta akun pemiliknya (termasuk token reset dibersihkan,
  jejak audit tetap tersimpan), toko milik admin tidak bisa dihapus.

## Kirim ulang link verifikasi — 1 menit sekali (1 Des 2026)

- Route `verification.send` dibatasi `throttle:1,1`: satu email
  verifikasi per menit per pengguna (sebelumnya 3 per menit).
- Kalau diklik lagi sebelum satu menit, pengguna kembali ke halaman
  verifikasi dengan pesan ramah ("baru bisa dikirim ulang 1 menit
  sekali"), bukan halaman error 429 polos — penanganan khusus
  `ThrottleRequestsException` di `bootstrap/app.php`, hanya untuk
  route ini; route lain yang kena throttle tetap memakai bawaan.
- Halaman verifikasi menampilkan aturannya ("Tautan hanya bisa dikirim
  ulang 1 menit sekali").
- Tes: `VerifikasiEmailTest` (3 tes) — kirim pertama terkirim, kirim
  kedua dalam satu menit ditolak + hanya 1 email, bisa lagi setelah
  61 detik.
