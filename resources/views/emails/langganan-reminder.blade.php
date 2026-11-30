Halo {{ $store->owner?->name ?? 'Pemilik Toko' }},

@if($jenis === 'h3')
Masa trial JualanInsight untuk toko {{ $store->nama }} berakhir 3 hari lagi ({{ $store->masaBerakhir()?->format('d M Y') }}). Upgrade ke Pro Rp49.000/bulan supaya penjualan, stok, dan insight tetap jalan tanpa putus.
@elseif($jenis === 'h1')
Masa trial JualanInsight untuk toko {{ $store->nama }} berakhir besok ({{ $store->masaBerakhir()?->format('d M Y') }}). Upgrade ke Pro Rp49.000/bulan hari ini supaya tidak terputus.
@elseif($jenis === 'habis')
Masa trial JualanInsight untuk toko {{ $store->nama }} sudah habis hari ini. Toko masih bisa dipakai 3 hari ke depan, tapi setelah itu akun dibekukan. Upgrade ke Pro Rp49.000/bulan untuk melanjutkan.
@elseif($jenis === 'dibekukan')
Akun JualanInsight untuk toko {{ $store->nama }} dibekukan karena masa aktif sudah habis lebih dari 3 hari. Kamu masih bisa masuk dan melihat data — data tersimpan 30 hari. Bayar Pro Rp49.000/bulan untuk mengaktifkan lagi.
@endif

Buka halaman Langganan di JualanInsight untuk upgrade.

Salam,
Tim JualanInsight
