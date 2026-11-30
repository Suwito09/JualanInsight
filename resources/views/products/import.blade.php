@extends('layouts.app')

@section('content')
<h1>Impor Produk dari CSV</h1>
<p class="meta">Pindah dari Excel atau catatan kertas: isi file CSV, unggah, selesai. Kolom yang dibutuhkan: <strong>nama, kategori, harga, stok</strong>.</p>

<p><a class="btn ghost" href="{{ route('products.template') }}">Unduh Template CSV</a></p>

<form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" class="kartu">
    @csrf
    <label for="file">File CSV (maks 2 MB)</label>
    <input type="file" name="file" id="file" accept=".csv,.txt" required>
    <p class="meta">Baris pertama harus header: nama,kategori,harga,stok. Baris yang gagal (nama kosong, harga tidak valid, produk sudah ada, atau batas paket tercapai) dilewati dan dilaporkan di bawah. Impor tidak gagal total.</p>
    <p><button type="submit">Impor Produk</button></p>
</form>

@if(session('hasil_impor'))
    @php($hasil = session('hasil_impor'))
    <div class="kartu">
        <strong>Hasil impor:</strong> {{ $hasil['berhasil'] }} produk ditambahkan dari {{ $hasil['total'] }} baris.
        @if(count($hasil['dilewati']))
            <p>{{ count($hasil['dilewati']) }} baris dilewati:</p>
            <div class="tabel-gulir">
            <table>
                <tr><th>Baris</th><th>Alasan</th></tr>
                @foreach($hasil['dilewati'] as $d)
                    <tr><td>{{ $d['baris'] }}</td><td>{{ $d['alasan'] }}</td></tr>
                @endforeach
            </table>
            </div>
        @endif
    </div>
@endif
@endsection
