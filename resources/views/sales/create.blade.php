@extends('layouts.app')

@section('content')
<h1>Catat Transaksi</h1>
<p class="meta">Stok produk akan otomatis berkurang sesuai jumlah yang dijual. Harga yang dicatat adalah harga produk saat ini.</p>
<form method="POST" action="{{ route('sales.store') }}" class="kartu">
    @csrf
    <label for="product_id">Produk</label>
    <select name="product_id" id="product_id" required>
        <option value="">— Pilih produk —</option>
        @foreach($produks as $p)
            <option value="{{ $p->id }}" {{ old('product_id') == $p->id ? 'selected' : '' }}>{{ $p->nama }} — Rp{{ number_format($p->harga, 0, ',', '.') }} (stok {{ $p->stok }})</option>
        @endforeach
    </select>
    <label for="jumlah">Jumlah (pcs)</label>
    <input type="number" name="jumlah" id="jumlah" value="{{ old('jumlah', 1) }}" required min="1">
    <label for="channel">Channel</label>
    <select name="channel" id="channel" required>
        <option value="offline" {{ old('channel') === 'offline' ? 'selected' : '' }}>Toko (offline)</option>
        <option value="online" {{ old('channel') === 'online' ? 'selected' : '' }}>Online</option>
    </select>
    <label for="sold_at">Tanggal &amp; jam transaksi</label>
    <input type="datetime-local" name="sold_at" id="sold_at" value="{{ old('sold_at', now()->format('Y-m-d\TH:i')) }}" required>
    <p><button type="submit">Simpan Transaksi</button></p>
</form>
@endsection
