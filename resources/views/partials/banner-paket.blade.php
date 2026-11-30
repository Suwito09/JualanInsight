{{-- Hari 5 SaaS: banner upgrade paket trial. Dipakai dashboard & daftar produk. --}}
@if(! empty($paket) && $paket['plan'] === 'trial' && ($paket['penuh'] || $paket['dekat']))
    <div class="kartu">
        @if($paket['penuh'])
            <strong>Paket Trial sudah penuh</strong> — {{ $paket['jumlah'] }} dari {{ $paket['batas'] }} produk terpakai, tidak bisa tambah produk baru.
        @else
            <strong>Paket Trial hampir penuh</strong> — {{ $paket['jumlah'] }} dari {{ $paket['batas'] }} produk terpakai, sisa {{ $paket['sisa'] }} slot.
        @endif
        <a href="{{ route('langganan.index') }}">Upgrade ke Pro Rp{{ number_format($paket['harga_pro'], 0, ',', '.') }}/bulan</a> untuk produk tanpa batas.
    </div>
@endif
