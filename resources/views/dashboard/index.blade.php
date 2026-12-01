@extends('layouts.app')

@section('content')
<h1>Dashboard Penjualan</h1>
<p class="meta">Ringkasan penjualan toko. Semua angka dihitung dari data transaksi di database.</p>

@if(! empty($onboarding) && ! $onboarding['lengkap'])
    <div class="kartu">
        <strong>Mulai berjualan dalam 2 menit</strong>. {{ $onboarding['selesai'] }} dari {{ $onboarding['total'] }} langkah onboarding selesai.
        <a class="btn kecil" href="{{ route('onboarding') }}" style="margin-left:8px">Lanjutkan onboarding</a>
    </div>
@endif

@include('partials.banner-paket')

{{-- Hari 10 SaaS: pengingat masa aktif. --}}
@if(! empty($langganan['level']))
    <div class="kartu">
        @if($langganan['level'] === 'h3')
            <strong>Trial berakhir 3 hari lagi.</strong> Upgrade ke Pro supaya tidak terputus.
        @elseif($langganan['level'] === 'h1')
            <strong>Trial berakhir besok.</strong> Upgrade ke Pro hari ini supaya tidak terputus.
        @elseif($langganan['level'] === 'habis')
            <strong>Masa trial sudah habis hari ini.</strong> Toko masih bisa dipakai 3 hari ke depan. Upgrade ke Pro sebelum dibekukan.
        @elseif($langganan['level'] === 'telat')
            <strong>Masa aktif sudah habis {{ $langganan['hari_telat'] }} hari.</strong> Akun dibekukan dalam {{ 3 - $langganan['hari_telat'] }} hari. Upgrade ke Pro sekarang.
        @elseif($langganan['level'] === 'dibekukan')
            <strong>Akun dibekukan.</strong> Kamu masih bisa melihat data, tapi tidak bisa tambah transaksi. Bayar Pro untuk mengaktifkan lagi.
        @elseif($langganan['level'] === 'diblokir')
            <strong>Akun diblokir oleh admin.</strong> Alasan: {{ $langganan['alasan'] ?? 'pelanggaran ketentuan' }}. Kamu masih bisa melihat data, tapi tidak bisa tambah transaksi, memakai Kasir, atau mengubah produk.
        @endif
        @if($langganan['level'] !== 'diblokir')
        <a href="{{ route('langganan.index') }}">Buka halaman Langganan</a>
        @endif
    </div>
@endif

{{-- Keputusan utama pemilik: apa yang harus direstok, di atas angka ringkasan. --}}
<div class="kartu">
    <h2 style="margin-top:0">Perlu direstok</h2>
    @if(! empty($restock))
        <ul class="daftar">
            @foreach($restock as $r)
                <li>
                    <h3>{{ $r['judul'] }}</h3>
                    <p>{{ $r['detail'] }}</p>
                </li>
            @endforeach
        </ul>
        <p><a href="{{ route('insights', ['periode' => $days]) }}">Lihat semua insight</a></p>
    @else
        <p class="meta">Semua stok aman untuk 7 hari ke depan berdasarkan penjualan {{ $days }} hari terakhir.</p>
    @endif
</div>

<div class="tabs">
    @foreach([7, 30, 90] as $p)
        <a href="{{ route('home', ['periode' => $p, 'kategori' => $kategori]) }}" class="{{ $days === $p ? 'aktif' : '' }}">{{ $p }} hari terakhir</a>
    @endforeach
    <a href="{{ route('insights', ['periode' => $days]) }}" class="btn kecil">Lihat Insight Otomatis</a>
</div>

<form class="filter kartu" method="GET" action="{{ route('home') }}">
    <input type="hidden" name="periode" value="{{ $days }}">
    <div>
        <label for="kategori">Kategori (grafik saja)</label>
        <select name="kategori" id="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach($kategoris as $k)
                <option value="{{ $k }}" {{ $kategori === $k ? 'selected' : '' }}>{{ $k }}</option>
            @endforeach
        </select>
    </div>
    @if($kategori)
        <div><a class="btn ghost kecil" href="{{ route('home', ['periode' => $days]) }}">Hapus filter</a></div>
    @endif
</form>

<div class="stat">
    <div class="kartu"><div class="label">Omzet hari ini</div><div class="angka">Rp{{ number_format($ringkasan['omzet_hari_ini'], 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Omzet 7 hari</div><div class="angka">Rp{{ number_format($ringkasan['omzet_7_hari'], 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Omzet 30 hari</div><div class="angka">Rp{{ number_format($ringkasan['omzet_30_hari'], 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Transaksi ({{ $days }} hari)</div><div class="angka">{{ $ringkasan['total_transaksi'] }}</div></div>
    <div class="kartu"><div class="label">Rata-rata / transaksi</div><div class="angka">Rp{{ number_format($ringkasan['rata_per_transaksi'], 0, ',', '.') }}</div></div>
    <div class="kartu"><div class="label">Produk terlaris ({{ $days }} hari)</div><div class="angka" style="font-size:1.1rem">{{ $ringkasan['produk_terlaris']?->nama ?? 'Belum ada' }}</div><div class="meta">{{ $ringkasan['produk_terlaris_qty'] }} pcs terjual</div></div>
</div>

<div class="kartu">
    <h2 style="margin-top:0">Tren omzet harian, {{ $days }} hari terakhir{{ $kategori ? " (kategori: $kategori)" : '' }}</h2>
    @php
        $maks = max(1, collect($tren)->max('omzet'));
        $lebar = count($tren) * 20;
    @endphp
    <div class="chart">
        <svg viewBox="0 0 {{ $lebar }} 210" width="{{ $lebar }}" height="210" role="img" aria-label="Grafik batang omzet harian">
            <line x1="0" y1="180" x2="{{ $lebar }}" y2="180" stroke="#e5e7eb" />
            @foreach($tren as $i => $hari)
                @php $tinggi = $hari['omzet'] > 0 ? max(2, round($hari['omzet'] / $maks * 170)) : 0; @endphp
                <rect x="{{ $i * 20 + 3 }}" y="{{ 180 - $tinggi }}" width="14" height="{{ $tinggi }}" fill="#1d4ed8" rx="2">
                    <title>{{ \Carbon\Carbon::parse($hari['tanggal'])->format('d M Y') }}: Rp{{ number_format($hari['omzet'], 0, ',', '.') }}</title>
                </rect>
            @endforeach
            <text x="0" y="200" font-size="11" fill="#6b7280">{{ \Carbon\Carbon::parse($tren[0]['tanggal'])->format('d M') }}</text>
            <text x="{{ $lebar - 40 }}" y="200" font-size="11" fill="#6b7280">{{ \Carbon\Carbon::parse($tren[count($tren) - 1]['tanggal'])->format('d M') }}</text>
            <text x="0" y="12" font-size="11" fill="#6b7280">Tertinggi: Rp{{ number_format($maks, 0, ',', '.') }}</text>
        </svg>
    </div>
    <p class="meta">Grafik menampilkan hari terbaru. Geser grafik ke kiri untuk melihat hari sebelumnya; arahkan kursor ke batang untuk melihat omzet per hari. Grafik dibuat dari data transaksi (SVG murni, tanpa library luar).</p>
</div>

<div class="grid">
    <div class="kartu">
        <h2 style="margin-top:0">Produk terlaris ({{ $days }} hari)</h2>
        <div class="tabel-gulir">
        <table>
            <tr><th>Produk</th><th>Terjual</th><th>Omzet</th></tr>
            @forelse($terlaris as $t)
                <tr>
                    <td><a href="{{ route('products.show', $t['produk']) }}">{{ $t['produk']->nama }}</a></td>
                    <td>{{ $t['qty'] }} pcs</td>
                    <td>Rp{{ number_format($t['omzet'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada penjualan pada periode ini.</td></tr>
            @endforelse
        </table>
        </div>
    </div>
    <div class="kartu">
        <h2 style="margin-top:0">Produk paling lambat ({{ $days }} hari)</h2>
        <div class="tabel-gulir">
        <table>
            <tr><th>Produk</th><th>Terjual</th><th>Stok</th></tr>
            @foreach($lambat as $l)
                <tr>
                    <td><a href="{{ route('products.show', $l['produk']) }}">{{ $l['produk']->nama }}</a></td>
                    <td>{{ $l['qty'] }} pcs</td>
                    <td>{{ $l['produk']->stok }} pcs</td>
                </tr>
            @endforeach
        </table>
        </div>
        <p class="meta">Produk dengan penjualan paling sedikit pada periode ini. Kandidat untuk dicek di halaman Insight.</p>
    </div>
</div>
@endsection
