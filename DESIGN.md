# DESIGN.md — JualanInsight

Arah desain dari referensi pilihan pemilik: beranda Trello (diamati 30 Nov 2026).
Bukan untuk meniru Trello, tapi mengambil bahasanya: bersih, tegas, ramah.

> Reading this as: landing + dashboard SaaS untuk pemilik warung/toko kelontong,
> dalam bahasa visual Trello yang bersih, dial ENERGY 2 / RHYTHM 2 / MOTION 2.
> MOTION naik dari 1 ke 2 pada 30 Nov 2026 karena pemilik minta tampilan
> lebih animatif: animasi masuk yang halus dan satu gerakan latar yang pelan.

## Identitas

- **Suasana:** bersih dan tenang, banyak ruang kosong, tipografi tebal yang tegas,
  tetap playful lewat sedikit warna cerah. Bukan korporat kaku, bukan pula ramai.
- **Motif identitas:** kartu putih dengan label warna kecil (seperti kartu to-do),
  dipakai konsisten di landing dan dashboard. Satu aksen amber (warna logo) hanya
  di momen kunci.

## Palet (maks 2-3 warna inti + 1 aksen)

- Latar: putih dan abu-abu sangat muda (#F4F5F7).
- Teks: navy gelap (#172B4D), alasan: kontras kuat tapi lembut, terbaca di HP warung.
- Aksen utama: biru cerah Trello (#0C66E4), alasan: satu warna aksi yang konsisten
  untuk semua tombol dan tautan.
- Aksen merek: amber (#F59E0B) hanya di logo dan satu momen kunci per layar.
- Label status kecil (hijau/kuning/merah) hanya untuk status nyata, bukan hiasan.

## Tipografi

- Sans-serif sistem, judul tebal warna navy, rata kiri, bukan rata tengah.
- Label section kecil huruf kapital tebal (contoh: "KENAPA WARUNG BUTUH INI").
- Alasan: judul besar rata kiri memberi hierarki yang jelas tanpa dekorasi.

## Komponen

- Tombol: persegi panjang solid biru, sudut sedikit membulat (bukan pil),
  teks putih. Alasan: bentuk tombol tetap terbaca sebagai tombol, bukan hiasan.
- Kartu: putih, sudut membulat ringan, bayangan lembut secukupnya.
  Alasan: bayangan menandai elevasi, bukan membuat semua elemen melayang.
- Hero: dua kolom (teks kiri, visual kanan). Visualnya adalah produk nyata
  (kartu contoh produk dari data seed), bukan ilustrasi generik.
- Latar hero: foto asli lorong buah dan sayur di toko kelontong (Ella,
  Unsplash, photo-1653222470894) dengan lapisan biru tua rata di atasnya
  supaya teks putih tetap terbaca; fotonya bergerak sangat pelan (ken-burns
  24 detik). Alasan: foto nyata memberi suasana warung tanpa mengarang visual.
- Gerakan: animasi masuk hero (naik 0,6 detik), section muncul halus saat
  digulir (IntersectionObserver), tombol naik 1px saat hover. Semua gerakan
  mati bila pengguna memilih reduced-motion.
- Section bergantian putih dan abu-abu muda; SATU section biru besar saja
  sebagai momen penegas. Alasan: variasi ritme tanpa kehilangan ketenangan.

## Yang TIDAK dipakai

- Gradient biru-ungu sebagai latar atau tombol (ciri hasil AI).
- Semua elemen bentuk pil.
- Badge "Paling populer" dan emoji sebagai ikon.
- Statistik dan testimoni palsu; angka hanya dari data nyata.
- Bento grid, terminal palsu, dan grid/dot sebagai latar.

## Dial

- ENERGY 2 (seimbang: judul tegas, keseluruhan tenang).
- RHYTHM 2 (section bervariasi secukupnya: hero 2 kolom, section biru, 3 kolom).
- MOTION 2 (animasi masuk + reveal saat gulir + satu ken-burns pelan di hero;
  tanpa animasi berulang yang cepat atau berkedip).
