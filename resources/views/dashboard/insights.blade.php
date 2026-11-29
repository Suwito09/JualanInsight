@extends('layouts.app')

@section('content')
<h1>Insight Otomatis dari Data</h1>
<p class="meta">Temuan yang dihitung langsung dari data penjualan toko — <strong>bukan</strong> dari model AI eksternal dan tanpa layanan berbayar. Setiap insight menampilkan angka pendukung dan cara hitungnya supaya bisa diperiksa ulang.</p>

<div class="tabs">
    @foreach([7, 30, 90] as $p)
        <a href="{{ route('insights', ['periode' => $p]) }}" class="{{ $days === $p ? 'aktif' : '' }}">{{ $p }} hari terakhir</a>
    @endforeach
</div>

@if(count($insights) === 0)
    <div class="kartu"><p>Tidak ada insight untuk periode {{ $days }} hari ini — data belum cukup atau tidak ada pola yang menonjol.</p></div>
@else
    <p class="meta">{{ count($insights) }} insight ditemukan untuk {{ $days }} hari terakhir.</p>
    @foreach($insights as $ins)
        <div class="kartu insight {{ $ins['level'] }}">
            <span class="badge {{ $ins['level'] }}">
                @if($ins['level'] === 'baik') Kabar baik
                @elseif($ins['level'] === 'peringatan') Perlu perhatian
                @else Info @endif
            </span>
            <h3>{{ $ins['judul'] }}</h3>
            <p>{{ $ins['detail'] }}</p>
            <p class="cara"><strong>Cara hitung:</strong> {{ $ins['cara_hitung'] }}</p>
        </div>
    @endforeach
@endif

<div class="kartu">
    <h2 style="margin-top:0">Lima jenis insight yang dihitung</h2>
    <ol>
        <li><strong>Pertumbuhan tercepat</strong> — produk yang penjualannya paling naik/turun dibanding periode sebelumnya yang panjangnya sama.</li>
        <li><strong>Produk lambat</strong> — produk yang tidak terjual sama sekali dalam 14 hari terakhir.</li>
        <li><strong>Hari &amp; jam tersibuk</strong> — hari dalam seminggu dan jam dengan omzet tertinggi.</li>
        <li><strong>Anomali harian</strong> — hari yang omzetnya di luar rata-rata ± 2× simpangan baku.</li>
        <li><strong>Rekomendasi restock</strong> — produk yang stoknya tinggal kurang dari 7 hari penjualan rata-rata.</li>
    </ol>
    <p class="meta">Rumus lengkap tiap insight ada di <code>app/Services/InsightService.php</code> dan README proyek.</p>
</div>
@endsection
