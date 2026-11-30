@extends('layouts.app')

@section('content')
<div class="struk-solo">
    <div class="struk">
        <div class="struk-head">
            <b>{{ $toko->nama ?? 'JualanInsight' }}</b>
            <p>{{ $kode }} · {{ $waktu->format('d/m/Y H:i') }}</p>
            <p>Kasir: {{ auth()->user()->name }}</p>
        </div>
        @foreach($sales as $s)
            <div class="struk-item"><span>{{ $s->jumlah }} × {{ $s->product->nama }}</span><span class="harga-struk">Rp{{ number_format($s->total(), 0, ',', '.') }}</span></div>
        @endforeach
        <div class="struk-total"><span>TOTAL</span><span>Rp{{ number_format($total, 0, ',', '.') }}</span></div>
        <p class="struk-bayar">Bayar: {{ ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'][$metode] ?? $metode }}</p>
        @if($metode === 'tunai' && $tunai !== null)
            <p class="struk-bayar">Tunai: Rp{{ number_format($tunai, 0, ',', '.') }} · Kembalian: Rp{{ number_format($tunai - $total, 0, ',', '.') }}</p>
        @endif
        <p class="struk-foot">Terima kasih sudah belanja.<br>Struk tersimpan di JualanInsight.</p>
        <span class="cap-lunas">LUNAS</span>
    </div>
</div>
<p class="no-cetak" style="margin-top:28px; text-align:center">
    <button type="button" onclick="window.print()">Cetak Struk</button>
    <a class="btn" href="https://wa.me/?text={{ urlencode($teksWa) }}" target="_blank" rel="noopener">Bagikan ke WhatsApp</a>
    <a class="btn ghost" href="{{ route('kasir.index') }}">Kasir Lagi</a>
</p>
<p class="meta no-cetak" style="text-align:center"><a href="{{ route('sales.index') }}">Lihat di daftar transaksi</a></p>
@endsection
