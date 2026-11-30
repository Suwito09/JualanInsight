@extends('layouts.app')

@section('content')
<h1>Transaksi Penjualan</h1>

<form class="filter kartu" method="GET" action="{{ route('sales.index') }}">
    <div>
        <label for="dari">Dari tanggal</label>
        <input type="date" name="dari" id="dari" value="{{ $filter['dari'] }}">
    </div>
    <div>
        <label for="sampai">Sampai tanggal</label>
        <input type="date" name="sampai" id="sampai" value="{{ $filter['sampai'] }}">
    </div>
    <div>
        <label for="produk">Produk</label>
        <select name="produk" id="produk">
            <option value="">Semua produk</option>
            @foreach($produks as $p)
                <option value="{{ $p->id }}" {{ (string) $filter['produk'] === (string) $p->id ? 'selected' : '' }}>{{ $p->nama }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="channel">Channel</label>
        <select name="channel" id="channel">
            <option value="">Semua</option>
            <option value="offline" {{ $filter['channel'] === 'offline' ? 'selected' : '' }}>Toko (offline)</option>
            <option value="online" {{ $filter['channel'] === 'online' ? 'selected' : '' }}>Online</option>
        </select>
    </div>
    <div><button type="submit">Filter</button></div>
    <div><a class="btn ghost" href="{{ route('sales.exportCsv', request()->query()) }}">Unduh CSV</a></div>
    @if(! auth()->user()->isAdmin())
    <div><a class="btn" href="{{ route('sales.create') }}">+ Catat Transaksi</a></div>
    @endif
</form>

<p class="meta">Total omzet pada filter ini: <strong>Rp{{ number_format($totalOmzet, 0, ',', '.') }}</strong>. {{ $sales->total() }} transaksi.</p>

<div class="tabel-gulir kartu">
<table>
    <tr><th>Tanggal</th><th>Produk</th>@if(auth()->user()->isAdmin())<th>Toko</th>@endif<th>Jumlah</th><th>Harga</th><th>Total</th><th>Channel</th></tr>
    @forelse($sales as $s)
        <tr>
            <td>{{ $s->sold_at->format('d M Y H:i') }}</td>
            <td><a href="{{ route('products.show', $s->product) }}">{{ $s->product->nama }}</a></td>
            @if(auth()->user()->isAdmin())<td>{{ $s->product->store->nama }}</td>@endif
            <td>{{ $s->jumlah }} pcs</td>
            <td>Rp{{ number_format($s->harga_saat_jual, 0, ',', '.') }}</td>
            <td>Rp{{ number_format($s->total(), 0, ',', '.') }}</td>
            <td><span class="badge {{ $s->channel }}">{{ $s->channel }}</span></td>
        </tr>
    @empty
        <tr><td colspan="{{ auth()->user()->isAdmin() ? 7 : 6 }}">Tidak ada transaksi yang cocok dengan filter.</td></tr>
    @endforelse
</table>
</div>
{{ $sales->links() }}
@endsection
