@extends('layouts.app')

@section('content')
<h1>{{ $product->nama }}</h1>
<p class="meta"><span class="badge kategori">{{ $product->kategori }}</span> &nbsp; Harga: <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong> &nbsp; Stok: <strong>{{ $product->stok }} pcs</strong> &nbsp; @if($product->aktif)<span class="badge baik">Aktif</span>@else<span class="badge nonaktif">Nonaktif</span>@endif @if(auth()->user()->isAdmin()) &nbsp; Toko: <strong>{{ $product->store->nama }}</strong>@endif</p>

{{-- Admin platform hanya melihat: tombol tulis disembunyikan (pasti 403). --}}
@if(! auth()->user()->isAdmin())
<p>
    <a class="btn kecil" href="{{ route('products.edit', $product) }}">Edit Produk</a>
    <form method="POST" action="{{ route('products.toggleAktif', $product) }}" style="display:inline">
        @csrf
        <button type="submit" class="btn ghost kecil">{{ $product->aktif ? 'Nonaktifkan' : 'Aktifkan Kembali' }}</button>
    </form>
    <form method="POST" action="{{ route('products.destroy', $product) }}" style="display:inline" onsubmit="return confirm('Hapus produk {{ $product->nama }}? Produk yang sudah pernah terjual tidak bisa dihapus.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn bahaya kecil">Hapus</button>
    </form>
</p>
@endif
@if(! $product->aktif)
<p class="meta">Produk ini nonaktif: tidak muncul di pilihan tambah transaksi, tapi riwayat penjualannya tetap tersimpan di bawah.</p>
@endif

<div class="tabs">
    @foreach([7, 30, 90] as $p)
        <a href="{{ route('products.show', ['product' => $product, 'periode' => $p]) }}" class="{{ $days === $p ? 'aktif' : '' }}">{{ $p }} hari terakhir</a>
    @endforeach
</div>

<div class="stat">
    <div class="kartu"><div class="label">Terjual ({{ $days }} hari)</div><div class="angka">{{ $terjual }} pcs</div></div>
    <div class="kartu"><div class="label">Omzet ({{ $days }} hari)</div><div class="angka">Rp{{ number_format($omzet, 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Rata-rata / hari</div><div class="angka">{{ number_format($terjual / $days, 1, ',', '.') }} pcs</div></div>
</div>

<h2>Riwayat penjualan ({{ $days }} hari terakhir)</h2>
<div class="tabel-gulir kartu">
<table>
    <tr><th>Tanggal</th><th>Jam</th><th>Jumlah</th><th>Harga</th><th>Total</th><th>Channel</th></tr>
    @forelse($riwayat as $s)
        <tr>
            <td>{{ $s->sold_at->format('d M Y') }}</td>
            <td>{{ $s->sold_at->format('H:i') }}</td>
            <td>{{ $s->jumlah }} pcs</td>
            <td>Rp{{ number_format($s->harga_saat_jual, 0, ',', '.') }}</td>
            <td>Rp{{ number_format($s->total(), 0, ',', '.') }}</td>
            <td><span class="badge {{ $s->channel }}">{{ $s->channel }}</span></td>
        </tr>
    @empty
        <tr><td colspan="6">Tidak ada penjualan pada periode ini.</td></tr>
    @endforelse
</table>
</div>
<p><a class="btn ghost kecil" href="{{ route('products.index') }}">← Kembali ke daftar produk</a></p>
@endsection
