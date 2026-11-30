@extends('layouts.app')

@section('content')
<h1>Langganan Saya</h1>

<div class="kartu">
    <p><strong>Paket saat ini:</strong> {{ $store->plan === 'pro' ? 'Pro' : 'Trial' }} ({{ $store->status }})</p>
    @if($store->plan === 'trial')
        <p class="meta">Trial berakhir {{ $store->trial_ends_at ? $store->trial_ends_at->format('d M Y') : '-' }} (sisa {{ $store->trialDaysLeft() }} hari).</p>
    @elseif($aktif)
        <p class="meta">Pro aktif sampai {{ $aktif->paid_until->format('d M Y H:i') }}.</p>
    @endif
    @if($store->plan === 'trial')
        <form method="POST" action="{{ route('langganan.bayar') }}">@csrf
            <button type="submit">Upgrade ke Pro: Rp49.000/bulan</button>
        </form>
        <p class="meta">Bayar via QRIS atau transfer bank (Midtrans Snap). Pro: produk tanpa batas, 3 pengguna.</p>
    @else
        <form method="POST" action="{{ route('langganan.bayar') }}">@csrf
            <button type="submit">Perpanjang Pro: Rp49.000/bulan</button>
        </form>
    @endif
</div>

<h2>Riwayat Pembayaran</h2>
@if($langganan->isEmpty())
    <p class="meta">Belum ada pembayaran.</p>
@else
<div class="tabel-gulir kartu">
<table>
    <tr><th>Order</th><th>Jumlah</th><th>Status</th><th>Cara Bayar</th><th>Aktif Sampai</th><th>Tanggal</th></tr>
    @foreach($langganan as $s)
        <tr>
            <td>{{ $s->order_id }}</td>
            <td>Rp{{ number_format($s->gross_amount, 0, ',', '.') }}</td>
            <td>
                @if($s->status === 'lunas') <span class="badge baik">Lunas</span>
                @elseif($s->status === 'menunggu') <span class="badge peringatan">Menunggu bayar</span>
                @elseif($s->status === 'kedaluwarsa') <span class="badge nonaktif">Kedaluwarsa</span>
                @else <span class="badge nonaktif">Batal</span>
                @endif
            </td>
            <td>{{ $s->payment_type ?? '-' }}</td>
            <td>{{ $s->paid_until ? $s->paid_until->format('d M Y') : '-' }}</td>
            <td>{{ $s->created_at->format('d M Y H:i') }}</td>
        </tr>
    @endforeach
</table>
</div>
@endif
@endsection
