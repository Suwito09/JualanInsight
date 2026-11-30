@extends('layouts.app')

@section('content')
<h1>Edit Produk: {{ $product->nama }}</h1>
<form method="POST" action="{{ route('products.update', $product) }}" class="kartu">
    @csrf
    @method('PUT')
    <label for="nama">Nama produk</label>
    <input type="text" name="nama" id="nama" value="{{ old('nama', $product->nama) }}" required maxlength="120">
    <label for="barcode">Barcode (opsional)</label>
    <input type="text" name="barcode" id="barcode" value="{{ old('barcode', $product->barcode) }}" maxlength="50" placeholder="mis. 8991234567890 — isi supaya bisa di-scan di Kasir" inputmode="numeric">
    <label for="kategori">Kategori</label>
    <input type="text" name="kategori" id="kategori" value="{{ old('kategori', $product->kategori) }}" required maxlength="50" placeholder="mis. Sembako, Minuman">
    <label for="harga">Harga jual (Rp)</label>
    <input type="number" name="harga" id="harga" value="{{ old('harga', $product->harga) }}" required min="100" step="100">
    <p class="meta">Harga baru hanya berlaku untuk transaksi berikutnya. Transaksi lama tetap mencatat harga saat itu.</p>
    <label for="stok">Stok (pcs)</label>
    <input type="number" name="stok" id="stok" value="{{ old('stok', $product->stok) }}" required min="0">
    <p>
        <label style="display:inline; font-weight:600;">
            <input type="checkbox" name="aktif" value="1" {{ old('aktif', $product->aktif) ? 'checked' : '' }}>
            Produk aktif (bisa dijual)
        </label>
    </p>
    <p class="meta">Matikan centang ini bila produk sudah tidak dijual lagi. Riwayat penjualannya tetap tersimpan.</p>
    <p>
        <button type="submit">Simpan Perubahan</button>
        <a class="btn ghost" href="{{ route('products.show', $product) }}">Batal</a>
    </p>
</form>
@endsection
