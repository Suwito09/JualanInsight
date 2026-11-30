@extends('layouts.app')

@section('content')
<h1>Produk</h1>
{{-- Admin platform hanya melihat (semua toko, read-only): tombol tulis
     disembunyikan karena pasti ditolak 403, dan ada kolom Toko supaya
     jelas produk ini milik toko mana. --}}
@if(auth()->user()->isAdmin())
<p class="meta">{{ $produks->count() }} produk dari semua toko.</p>
@else
<p class="meta">{{ $produks->count() }} produk di katalog toko.</p>
@endif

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
        @if(! auth()->user()->isAdmin())
        <a class="btn" href="{{ route('products.create') }}">+ Tambah Produk</a>
        <a class="btn ghost" href="{{ route('products.importForm') }}">Impor CSV</a>
        @endif
    </div>
</form>

<div class="tabel-gulir kartu">
<table>
    <tr><th>Produk</th>@if(auth()->user()->isAdmin())<th>Toko</th>@endif<th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th>@if(! auth()->user()->isAdmin())<th>Aksi</th>@endif</tr>
    @forelse($produks as $p)
        <tr>
            <td><a href="{{ route('products.show', $p) }}">{{ $p->nama }}</a></td>
            @if(auth()->user()->isAdmin())<td>{{ $p->store->nama }}</td>@endif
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
            @if(! auth()->user()->isAdmin())
            <td>
                <a class="btn ghost kecil" href="{{ route('products.edit', $p) }}">Edit</a>
                <form method="POST" action="{{ route('products.destroy', $p) }}" style="display:inline" onsubmit="return confirm('Hapus produk {{ $p->nama }}? Produk yang sudah pernah terjual tidak bisa dihapus.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn bahaya kecil">Hapus</button>
                </form>
            </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="6">@if(auth()->user()->isAdmin())Belum ada produk di toko mana pun.@else Belum ada produk. <a href="{{ route('products.create') }}">Tambah produk pertamamu</a> atau <a href="{{ route('products.importForm') }}">impor dari CSV</a>.@endif</td></tr>
    @endforelse
</table>
</div>
@endsection
