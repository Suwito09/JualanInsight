@extends('layouts.app')

@section('content')
<h1>Admin</h1>
<div class="stat">
    <div class="kartu"><div class="label">Pengguna</div><div class="angka">{{ $totalUser }}</div></div>
    <div class="kartu"><div class="label">Produk</div><div class="angka">{{ $totalProduk }}</div></div>
    <div class="kartu"><div class="label">Transaksi</div><div class="angka">{{ $totalTransaksi }}</div></div>
</div>
<h2>Aktivitas terbaru</h2>
<table class="kartu">
    <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th></tr>
    @foreach($logTerbaru as $log)
        <tr>
            <td>{{ $log->created_at->format('d M Y H:i') }}</td>
            <td>{{ $log->user?->email ?? '—' }}</td>
            <td>{{ $log->aksi }}</td>
            <td>{{ $log->detail }}</td>
        </tr>
    @endforeach
</table>
<p><a class="btn ghost kecil" href="{{ route('admin.audit') }}">Lihat semua log audit →</a></p>
@endsection
