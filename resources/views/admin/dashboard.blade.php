@extends('layouts.app')

@section('content')
<h1>Admin</h1>

{{-- Hari 11 SaaS: dashboard bisnis bos (bukan dashboard toko). --}}
<h2>Bisnis SaaS</h2>
<div class="stat">
    <div class="kartu"><div class="label">MRR</div><div class="angka">Rp{{ number_format($bisnis['mrr'], 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Toko Pro aktif</div><div class="angka">{{ $bisnis['toko_pro_aktif'] }}</div></div>
    <div class="kartu"><div class="label">Total toko</div><div class="angka">{{ $bisnis['total_toko'] }}</div></div>
    <div class="kartu"><div class="label">Langganan baru bulan ini</div><div class="angka">{{ $bisnis['langganan_baru_bulan_ini'] }}</div></div>
    <div class="kartu"><div class="label">Pendapatan bulan ini</div><div class="angka">Rp{{ number_format($bisnis['pendapatan_bulan_ini'], 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Total pendapatan</div><div class="angka">Rp{{ number_format($bisnis['total_pendapatan'], 0, ',', '.') }}</div></div>
</div>
<div class="stat">
    <div class="kartu"><div class="label">Toko trial</div><div class="angka">{{ $bisnis['toko_per_status']['trial'] }}</div></div>
    <div class="kartu"><div class="label">Toko aktif</div><div class="angka">{{ $bisnis['toko_per_status']['aktif'] }}</div></div>
    <div class="kartu"><div class="label">Toko telat</div><div class="angka">{{ $bisnis['toko_per_status']['telat'] }}</div></div>
    <div class="kartu"><div class="label">Toko dibekukan</div><div class="angka">{{ $bisnis['toko_per_status']['dibekukan'] }}</div></div>
    <div class="kartu"><div class="label">Toko diblokir</div><div class="angka">{{ $bisnis['toko_per_status']['diblokir'] }}</div></div>
</div>

<h2>Toko yang mau churn</h2>
@if($bisnis['toko_mau_churn']->isEmpty())
    <p class="kartu">Tidak ada toko yang masa aktifnya habis dalam waktu dekat.</p>
@else
    <div class="tabel-gulir kartu">
    <table>
        <tr><th>Toko</th><th>Paket</th><th>Sisa hari</th><th>Alasan</th></tr>
        @foreach($bisnis['toko_mau_churn'] as $toko)
            <tr>
                <td>{{ $toko->nama }}</td>
                <td>{{ $toko->plan }}</td>
                <td>{{ $toko->sisa_hari < 0 ? 'telat ' . abs($toko->sisa_hari) . ' hari' : $toko->sisa_hari . ' hari lagi' }}</td>
                <td>{{ $toko->alasan_churn }}</td>
            </tr>
        @endforeach
    </table>
    </div>
@endif

<h2>Semua toko</h2>
<p><a class="btn kecil" href="{{ route('admin.toko') }}">Kelola toko (blokir / reset kata sandi / hapus)</a></p>
<div class="tabel-gulir kartu">
<table>
    <tr><th>Toko</th><th>Pemilik</th><th>Paket</th><th>Status</th><th>Masa berakhir</th></tr>
    @foreach($bisnis['semua_toko'] as $toko)
        <tr>
            <td>{{ $toko->nama }}</td>
            <td>{{ $toko->owner?->email ?? 'Belum ada' }}</td>
            <td>{{ $toko->plan }}</td>
            <td>{{ $toko->status }}</td>
            <td>{{ $toko->masaBerakhir()?->format('d M Y') ?? 'Belum ada' }}</td>
        </tr>
    @endforeach
</table>
</div>

<h2>Penggunaan aplikasi</h2>
<div class="stat">
    <div class="kartu"><div class="label">Pengguna</div><div class="angka">{{ $totalUser }}</div></div>
    <div class="kartu"><div class="label">Produk</div><div class="angka">{{ $totalProduk }}</div></div>
    <div class="kartu"><div class="label">Transaksi</div><div class="angka">{{ $totalTransaksi }}</div></div>
</div>
<h2>Aktivitas terbaru</h2>
<div class="tabel-gulir kartu">
<table>
    <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th></tr>
    @foreach($logTerbaru as $log)
        <tr>
            <td>{{ $log->created_at->format('d M Y H:i') }}</td>
            <td>{{ $log->user?->email ?? 'Belum ada' }}</td>
            <td>{{ $log->aksi }}</td>
            <td>{{ $log->detail }}</td>
        </tr>
    @endforeach
</table>
</div>
<p><a class="btn ghost kecil" href="{{ route('admin.audit') }}">Lihat semua log audit</a></p>
@endsection
