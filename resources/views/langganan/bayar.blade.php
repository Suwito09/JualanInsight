@extends('layouts.app')

@section('content')
<h1>Bayar Pro — Rp49.000</h1>
<p class="meta">Order {{ $subscription->order_id }} · JualanInsight Pro 1 bulan untuk {{ $store->nama }}. Pilih QRIS atau transfer bank di jendela pembayaran.</p>

<p><button type="button" id="tombol-bayar">Bayar Sekarang</button>
<a class="btn ghost" href="{{ route('langganan.index') }}">Kembali ke Langganan</a></p>
<p class="meta" id="status-bayar"></p>

<script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
<script>
document.getElementById('tombol-bayar').addEventListener('click', function () {
    snap.pay('{{ $snap['token'] }}', {
        onSuccess: function () {
            document.getElementById('status-bayar').textContent = 'Pembayaran berhasil. Status langgananmu diperbarui otomatis.';
            setTimeout(function () { window.location.href = '{{ route('langganan.index') }}'; }, 1500);
        },
        onPending: function () {
            document.getElementById('status-bayar').textContent = 'Menunggu pembayaran. Selesaikan pembayaranmu, lalu cek halaman Langganan.';
        },
        onError: function () {
            document.getElementById('status-bayar').textContent = 'Pembayaran gagal. Coba lagi.';
        },
        onClose: function () {
            document.getElementById('status-bayar').textContent = 'Jendela pembayaran ditutup sebelum selesai. Kamu bisa coba bayar lagi dari halaman Langganan.';
        }
    });
});
</script>
@endsection
