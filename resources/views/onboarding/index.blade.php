@extends('layouts.app')

@section('content')
<h1>Mulai berjualan: {{ $store->nama }}</h1>
<p class="meta">Tiga langkah, kurang dari 2 menit. Trial gratis 14 hari, berakhir {{ $store->trial_ends_at?->format('d M Y') ?? 'belum ditentukan' }}.</p>

<div class="kartu">
    <p style="margin-top:0"><strong>{{ $onboarding['selesai'] }} dari {{ $onboarding['total'] }} langkah selesai</strong></p>
    @if($onboarding['lengkap'])
        <div class="alert sukses" style="margin-bottom:0">Onboarding selesai. Selamat berjualan! Semua langkah sudah beres, datamu mulai dihitung otomatis.</div>
    @endif
</div>

@foreach($onboarding['langkah'] as $i => $l)
    <div class="kartu">
        <h2 style="margin-top:0">{{ $l['selesai'] ? '✓' : ($i + 1) . '.' }} {{ $l['judul'] }}</h2>
        <p>{{ $l['deskripsi'] }}</p>
        @if($l['selesai'])
            <p class="meta">Selesai.</p>
        @else
            <a class="btn" href="{{ $l['tautan'] }}">{{ $l['tautan_teks'] }}</a>
        @endif
    </div>
@endforeach

<p class="meta">Butuh bantuan? Produk contoh bisa dihapus atau diubah kapan saja dari halaman Produk. Datamu milik tokomu sendiri.</p>
@endsection
