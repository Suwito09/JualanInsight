@extends('layouts.app')

@section('content')
<section class="hero">
    <div class="hero-inner">
        <div>
            <span class="stiker">Gratis 14 hari · tanpa kartu kredit</span>
            <h1>Penjualan warungmu, akhirnya <span class="hl">tercatat rapi.<svg viewBox="0 0 320 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 8 Q 20 2, 40 8 T 80 8 T 120 8 T 160 8 T 200 8 T 240 8 T 280 8 T 318 8" /></svg></span></h1>
            <p class="hero-desc">JualanInsight mencatat penjualan, menjaga stok, dan memberi tahu produk apa yang laris, lambat, dan harus direstok. <strong>Tanpa buku tulis, tanpa Excel.</strong></p>
            <div class="hero-cta">
                <a class="btn" href="{{ route('register') }}">Coba 14 Hari Gratis →</a>
                <a class="btn ghost" href="#harga">Lihat harga</a>
            </div>
            <p class="meta">Setelah 14 hari, lanjut Pro Rp49.000/bulan atau berhenti. Data tokomu tetap milikmu.</p>
            <div class="papan">
                <span>TRIAL <b>14 HARI</b></span>
                <span>PRO <b>Rp49RB</b>/BLN</span>
                <span>TRIAL MAKS <b>50 PRODUK</b></span>
                <span>PRO <b>3 PENGGUNA</b></span>
            </div>
        </div>
        <div class="struk-wrap">
            <figure class="polaroid">
                <img src="https://images.unsplash.com/photo-1653222470894-f0c46e707ae4?ixid=M3w2OTEyOTF8MHwxfGFsbHx8fHx8fHx8fDE3OTIzNjE2MTB8&ixlib=rb-4.1.0&w=1600&h=1200&q=85&auto=format,compress&fm=webp" alt="Lorong buah dan sayur di toko kelontong">
                <figcaption>warung, pagi hari</figcaption>
            </figure>
            @php $total = collect($contoh)->sum('harga'); @endphp
            <div class="struk">
                <div class="struk-head">
                    <b>JUALANINSIGHT</b>
                    <p>Toko Contoh · Surabaya<br>{{ now()->format('d/m/Y') }} · Trial 14 hari</p>
                </div>
                <div>
                    @foreach($contoh as $p)
                        <div class="struk-item"><span>{{ $p['nama'] }}</span><span class="harga-struk">Rp{{ number_format($p['harga'], 0, ',', '.') }}</span></div>
                    @endforeach
                </div>
                <div class="struk-total"><span>TOTAL</span><span>Rp{{ number_format($total, 0, ',', '.') }}</span></div>
                <p class="struk-foot">Terima kasih.<br>Data tersimpan rapi di JualanInsight.</p>
                <span class="cap-lunas">LUNAS</span>
            </div>
            <p class="kredit-foto">Foto: Ella / Unsplash</p>
        </div>
    </div>
</section>

<div class="pita" aria-hidden="true">
    <div class="pita-track">
        <span>BERAS PREMIUM 5 KG — Rp62.500 <b>◆</b> MINYAK GORENG 2 L — Rp38.000 <b>◆</b> GULA PASIR 1 KG — Rp17.500 <b>◆</b> BAYAR QRIS <b>◆</b> TRIAL 14 HARI <b>◆</b></span>
        <span>BERAS PREMIUM 5 KG — Rp62.500 <b>◆</b> MINYAK GORENG 2 L — Rp38.000 <b>◆</b> GULA PASIR 1 KG — Rp17.500 <b>◆</b> BAYAR QRIS <b>◆</b> TRIAL 14 HARI <b>◆</b></span>
    </div>
</div>

<section class="section reveal">
    <div class="sec-head">
        <span class="sec-tag">Masalah</span>
        <h2>Kenapa warung <span class="hl">butuh ini?</span></h2>
        <p>Tiga hal yang paling sering bikin pemilik warung pusing soal catatan.</p>
    </div>
    <div class="grid">
        <div class="kartu keras">
            <h3>Catatan kertas hilang</h3>
            <p>Nota tercecer, tulisan tidak terbaca, omzet akhir bulan cuma kira-kira. Semua penjualan tersimpan rapi dan bisa diekspor ke CSV kapan saja.</p>
        </div>
        <div class="kartu keras">
            <h3>Tidak tahu produk laris</h3>
            <p>Stok dibeli berdasarkan feeling. JualanInsight menunjukkan produk terlaris, produk lambat, dan produk yang sudah 7 hari tidak terjual.</p>
        </div>
        <div class="kartu keras">
            <h3>Stok habis mendadak</h3>
            <p>Pelanggan kecewa karena barang yang dicari kosong. Sistem mengingatkan produk yang harus direstok sebelum kehabisan.</p>
        </div>
    </div>
</section>

<section class="section reveal">
    <div class="sec-head">
        <span class="sec-tag">Fitur</span>
        <h2>3 fitur <span class="hl">utama</span></h2>
        <p>Yang dikerjakan setiap hari, tanpa perlu dipelajari dulu.</p>
    </div>
    <div class="fitur-utama">
        <div class="kartu keras">
            <h3>1. Dashboard penjualan</h3>
            <p>Semua angka toko dalam satu layar, dihitung langsung dari transaksi yang dicatat.</p>
            <p class="meta">Omzet hari ini · Tren 30 hari · Penjualan per kategori · Penjualan per channel toko dan online</p>
        </div>
        <div class="kartu keras">
            <h3>2. Insight otomatis</h3>
            <p>Setiap hari sistem membaca datamu dan memberi saran konkret: apa yang harus direstok, produk apa yang sedang naik, dan kapan penjualanmu tidak wajar.</p>
        </div>
        <div class="kartu keras">
            <h3>3. Impor dari CSV</h3>
            <p>Pindah dari catatan Excel dalam hitungan menit: unduh template, isi daftar produkmu, unggah, selesai. Tidak perlu ketik satu per satu.</p>
        </div>
    </div>
</section>

<section class="section reveal">
    <div class="sec-head">
        <span class="sec-tag">Mulai</span>
        <h2>Ambil nomor antreanmu, <span class="hl">mulai dalam 2 menit</span></h2>
        <p>Tidak ada instalasi, tidak ada kartu kredit, tidak ada setting yang rumit.</p>
    </div>
    <div class="tiket-grid">
        <div class="kartu keras tiket">
            <span class="nomor">No. 001</span>
            <h3>Daftar</h3>
            <p>Isi nama, nama toko, dan email. Tokomu langsung dibuat dengan masa trial 14 hari.</p>
        </div>
        <div class="kartu keras tiket">
            <span class="nomor">No. 002</span>
            <h3>Produk contoh siap</h3>
            <p>Lima produk contoh sudah ada di tokomu. Ubah harganya, hapus yang tidak perlu, atau tambah produkmu sendiri.</p>
        </div>
        <div class="kartu keras tiket">
            <span class="nomor">No. 003</span>
            <h3>Catat penjualan pertama</h3>
            <p>Pilih produk, isi jumlah, simpan. Omzet hari ini dan insight pertamamu langsung terhitung.</p>
        </div>
    </div>
</section>

<section class="section reveal" id="harga">
    <div class="sec-head">
        <span class="sec-tag">Harga</span>
        <h2>Harga yang <span class="hl">jujur</span></h2>
        <p>Coba dulu 14 hari. Lanjut Pro kalau memang membantu, berhenti kapan saja.</p>
    </div>
    <div class="grid-dua">
        <div class="kartu">
            <h3>Trial, gratis 14 hari</h3>
            <p class="harga">Rp0</p>
            <p>1 toko · maks 50 produk · 1 pengguna · semua fitur.</p>
        </div>
        <div class="kartu unggulan">
            <span class="label-pro">PRO</span>
            <h3>Pro, Rp49.000/bulan</h3>
            <p class="harga">Rp49.000<span class="meta">/bulan</span></p>
            <p>1 toko · produk tanpa batas · 3 pengguna · semua fitur.</p>
        </div>
    </div>
</section>

<section class="cta-band reveal">
    <h2>Siap merapikan <em>penjualan warungmu?</em></h2>
    <p>Punya toko kelontong, warung sembako, atau toko ATK? JualanInsight dibuat untukmu.</p>
    <a class="btn kuning" href="{{ route('register') }}">Coba 14 Hari Gratis</a>
</section>
@endsection
