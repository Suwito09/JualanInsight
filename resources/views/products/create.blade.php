@extends('layouts.app')

@section('content')
<h1>Tambah Produk</h1>
<form method="POST" action="{{ route('products.store') }}" class="kartu">
    @csrf
    <label for="nama">Nama produk</label>
    <input type="text" name="nama" id="nama" value="{{ old('nama') }}" required maxlength="120">
    <label for="barcode">Barcode (opsional)</label>
    <input type="text" name="barcode" id="barcode" value="{{ old('barcode') }}" maxlength="50" placeholder="mis. 8991234567890 — isi supaya bisa di-scan di Kasir" inputmode="numeric">
    <label for="kategori">Kategori</label>
    <input type="text" name="kategori" id="kategori" value="{{ old('kategori') }}" required maxlength="50" placeholder="mis. Sembako, Minuman">
    <label for="harga">Harga jual (Rp)</label>
    <input type="number" name="harga" id="harga" value="{{ old('harga') }}" required min="100" step="100">
    <label for="stok">Stok awal (pcs)</label>
    <input type="number" name="stok" id="stok" value="{{ old('stok', 0) }}" required min="0">
    <p><button type="submit">Simpan Produk</button></p>
</form>
@endsection
