# DESIGN.md — JualanInsight

Arah desain dari referensi pilihan pemilik: **web personal bos sendiri,
https://click-noir.web.id/** (diamati 30 Nov 2026). Bukan meniru isinya, tapi
mengambil bahasanya: krem hangat, merah-emas, tipografi tebal, dan animasi
yang hidup.

> Reading this as: landing + dashboard SaaS untuk pemilik warung/toko kelontong,
> dalam bahasa visual web personal bos, dial ENERGY 3 / RHYTHM 3 / MOTION 3.

Catatan: pada 30 Nov 2026 bos berkata "tidak perlu pakai skill ai slop",
jadi arah ini dibuat langsung dari referensi web personal, tanpa aturan
skill anti-slop. Yang tetap dijaga: angka dan klaim hanya dari data nyata,
kontras teks lolos AA, dan semua gerakan mati di reduced-motion.

## Identitas

- **Suasana:** hangat dan padat isi, krem dengan aksen merah-emas yang tegas.
  Halaman terasa penuh tapi teratur, tanpa ruang kosong yang menganga.
- **Motif identitas:** kartu putih dengan garis hangat, label mono kecil,
  dan satu aksen emas. Dipakai konsisten di landing dan dashboard.

## Palet

- Latar: krem hangat (#F8F4EF), permukaan putih (#FFFFFF).
- Teks: cokelat-hitam hangat (#1D130D), sekunder (#3E322A), muted (#756355).
- Garis: krem gelap (#E7DACB).
- Merah: #A61C22 (aksi), #C1272D (hover), #7E1218 (dalam), tint #F9E8E4.
- Emas: #9A7208 (label), #C79A1B (aksen terang), tint #F7EDD3.
- Label status hanya untuk status nyata (hijau, emas, merah).

## Tipografi

- Plus Jakarta Sans (judul tebal, tracking rapat) + JetBrains Mono
  (label section, baris peran, marquee).
- Judul hero besar (clamp 2.4–3.6rem), kata kunci merah dengan garis
  bawah emas yang tergambar sendiri saat halaman dibuka.
- Label section mono huruf kapital emas dengan garis merah di depannya.

## Komponen

- Header: krem tembus pandang + blur, dotmark merah berisi huruf J,
  bilah progress merah-ke-emas di paling atas.
- Tombol: merah solid, sudut 14px, bayangan hangat, naik 2px saat hover.
  Ghost: putih dengan garis krem, hover garis emas.
- Kartu: putih, garis krem, sudut 16px, bayangan hangat lembut.
- Hero: dua kolom (teks kiri, foto kanan). Kiri: status pill dengan titik
  hijau berdenyut, judul besar, baris peran yang mengetik sendiri,
  4 kartu statistik kecil dari fakta paket (bukan angka karangan).
  Kanan: bingkai foto (foto asli lorong buah dan sayur, Ella/Unsplash)
  dengan garis emas di belakangnya, 2 chip mengambang, dan kartu contoh
  isi toko dari data seed.
- Marquee: pita merah tua miring -1.1 derajat, teks mono berjalan pelan,
  berhenti saat di-hover.
- Section: tag mono emas, judul besar dengan kata merah, isi padat
  (kartu, langkah 3 kolom, harga, pita CTA merah tua).
- Footer: garis atas krem, brand, tagline, tahun.

## Gerakan

- Efek ketik di baris peran hero (ketik, jeda, hapus, ganti).
- Garis bawah emas tergambar sendiri (drawLine).
- Chip mengambang naik-turun pelan, marquee berjalan 30 detik,
  section muncul halus saat digulir (reveal + delay bertingkat).
- Semua gerakan mati bila pengguna memilih reduced-motion.

## Yang TIDAK dipakai

- Statistik dan testimoni palsu; angka hanya dari data nyata atau fakta paket.
- Foto atau ilustrasi hasil karangan; visual hero adalah foto asli.
- Ruang kosong besar antar section; halaman diisi section yang berurutan rapat.

## Dial

- ENERGY 3 (tegas dan hidup: judul besar, warna kuat, marquee).
- RHYTHM 3 (hero padat, marquee, section berurutan, pita CTA).
- MOTION 3 (ketik, gambar garis, chip mengambang, marquee, reveal).
