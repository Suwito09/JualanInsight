@extends('layouts.app')

@section('content')
<h1>Produk</h1>
<p class="meta">{{ $produks->count() }} produk di katalog toko.</p>

@include('partials.banner-paket')

<form class="filter kartu" method="GET" action="{{ route('products.index') }}">
    <div>
        <label for="kategori">Kategori</label>
        <select name="kategori" id="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach($kategoris as $k)
                <option value="{{ $k }}" {{ $kategori === $k ? 'selected' : '' }}>{{ $k }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select name="status" id="status" onchange="this.form.submit()">
            <option value="semua" {{ $status === 'semua' ? 'selected' : '' }}>Semua</option>
            <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </div>
    <div>
        <a class="btn" href="{{ route('products.create') }}">+ Tambah Produk</a>
        <a class="btn ghost" href="{{ route('products.importForm') }}">Impor CSV</a>
    </div>
</form>

<div class="tabel-gulir kartu">
<table>
    <tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
    @forelse($produks as $p)
        <tr>
            <td><a href="{{ route('products.show', $p) }}">{{ $p->nama }}</a></td>
            <td><span class="badge kategori">{{ $p->kategori }}</span></td>
            <td>Rp{{ number_format($p->harga, 0, ',', '.') }}</td>
            <td>{{ $p->stok }} pcs</td>
            <td>
                @if($p->aktif)
                    <span class="badge baik">Aktif</span>
                @else
                    <span class="badge nonaktif">Nonaktif</span>
                @endif
            </td>
            <td>
                <a class="btn ghost kecil" href="{{ route('products.edit', $p) }}">Edit</a>
                <form method="POST" action="{{ route('products.destroy', $p) }}" style="display:inline" onsubmit="return confirm('Hapus produk {{ $p->nama }}? Produk yang sudah pernah terjual tidak bisa dihapus.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn bahaya kecil">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6">Belum ada produk. <a href="{{ route('products.create') }}">Tambah produk pertamamu</a> atau <a href="{{ route('products.importForm') }}">impor dari CSV</a>.</td></tr>
    @endforelse
</table>
</div>
@endsection
