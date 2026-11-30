@extends('layouts.app')

@section('content')
<section class="hero">
    <div class="hero-grid">
        <div>
            <h1>Penjualan warungmu, akhirnya tercatat rapi.</h1>
            <p>JualanInsight mencatat penjualan, menjaga stok, dan memberi tahu produk apa yang laris, lambat, dan harus direstok. Tanpa buku tulis, tanpa Excel.</p>
            <p>
                <a class="btn" href="{{ route('register') }}">Coba 14 Hari Gratis →</a>
            </p>
            <p class="meta">Tanpa kartu kredit. Setelah 14 hari, lanjut Pro Rp49.000/bulan atau berhenti. Data tokomu tetap milikmu.</p>
        </div>
        <div class="contoh-kartu">
            <h3>Contoh isi toko</h3>
            <ul>
                @foreach($contoh as $p)
                    <li><span>{{ $p['nama'] }}</span><span class="harga-contoh">Rp{{ number_format($p['harga'], 0, ',', '.') }}</span></li>
                @endforeach
            </ul>
            <p class="keterangan">Lima produk contoh ini otomatis dibuat saat toko baru daftar, supaya langsung bisa dicoba.</p>
        </div>
    </div>
    <p class="kredit-foto">Foto latar: Ella / Unsplash</p>
</section>

<h2 class="reveal">Kenapa warung butuh ini?</h2>
<ul class="daftar reveal">
    <li>
        <h3>Catatan kertas hilang</h3>
        <p>Nota tercecer, tulisan tidak terbaca, omzet akhir bulan cuma kira-kira. Semua penjualan tersimpan rapi dan bisa diekspor ke CSV kapan saja.</p>
    </li>
    <li>
        <h3>Tidak tahu produk laris</h3>
        <p>Stok dibeli berdasarkan feeling. JualanInsight menunjukkan produk terlaris, produk lambat, dan produk yang sudah 7 hari tidak terjual.</p>
    </li>
    <li>
        <h3>Stok habis mendadak</h3>
        <p>Pelanggan kecewa karena barang yang dicari kosong. Sistem mengingatkan produk yang harus direstok sebelum kehabisan.</p>
    </li>
</ul>

<h2 class="reveal">3 fitur utama</h2>
<div class="fitur-utama reveal">
    <div class="kartu">
        <h3>1. Dashboard penjualan</h3>
        <p>Semua angka toko dalam satu layar, dihitung langsung dari transaksi yang dicatat.</p>
        <p class="meta">Omzet hari ini · Tren 30 hari · Penjualan per kategori · Penjualan per channel toko dan online</p>
    </div>
    <div class="kartu">
        <h3>2. Insight otomatis</h3>
        <p>Setiap hari sistem membaca datamu dan memberi saran konkret: apa yang harus direstok, produk apa yang sedang naik, dan kapan penjualanmu tidak wajar.</p>
    </div>
    <div class="kartu">
        <h3>3. Impor dari CSV</h3>
        <p>Pindah dari catatan Excel dalam hitungan menit: unduh template, isi daftar produkmu, unggah, selesai. Tidak perlu ketik satu per satu.</p>
    </div>
</div>

<h2 class="reveal">Harga</h2>
<div class="grid reveal">
    <div class="kartu">
        <h3>Trial, gratis 14 hari</h3>
        <p class="harga">Rp0</p>
        <p>1 toko · maks 50 produk · 1 pengguna · semua fitur.</p>
    </div>
    <div class="kartu unggulan">
        <h3>Pro, Rp49.000/bulan</h3>
        <p class="harga">Rp49.000<span class="meta">/bulan</span></p>
        <p>1 toko · produk tanpa batas · 3 pengguna · semua fitur.</p>
    </div>
</div>

<p class="reveal" style="text-align:center; margin-top: 28px;">
    <a class="btn" href="{{ route('register') }}">Coba 14 Hari Gratis</a>
</p>
<p class="meta reveal" style="text-align:center">Punya toko kelontong, warung sembako, atau toko ATK? JualanInsight dibuat untukmu.</p>
@endsection
