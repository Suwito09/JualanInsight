@extends('layouts.app')

@section('content')
<h1>Kelola Toko</h1>
<p class="meta">Moderasi toko: blokir toko yang melanggar ketentuan, kirim tautan atur ulang kata sandi ke pemiliknya, atau hapus toko beserta akun pemiliknya.</p>
<p><a class="btn ghost kecil" href="{{ route('admin.dashboard') }}">← Kembali ke Admin</a></p>

@if($tokos->isEmpty())
    <p class="kartu">Belum ada toko.</p>
@else
    <div class="tabel-gulir kartu">
    <table>
        <tr><th>Toko</th><th>Pemilik</th><th>Paket</th><th>Status</th><th>Produk</th><th>Transaksi</th><th>Masa berakhir</th><th>Aksi</th></tr>
        @foreach($tokos as $toko)
            <tr>
                <td>{{ $toko->nama }}</td>
                <td>{{ $toko->owner?->email ?? 'Belum ada' }}</td>
                <td>{{ $toko->plan }}</td>
                <td>{{ $toko->status }}@if($toko->isDiblokir())<br><span class="meta">Alasan: {{ $toko->alasan_blokir }}</span>@endif</td>
                <td>{{ $toko->products_count }}</td>
                <td>{{ $toko->sales_count }}</td>
                <td>{{ $toko->masaBerakhir()?->format('d M Y') ?? 'Belum ada' }}</td>
                <td>
                    @if($toko->isDiblokir())
                        <form method="POST" action="{{ route('admin.toko.bukaBlokir', $toko) }}" style="display:inline" onsubmit="return confirm('Buka blokir toko {{ $toko->nama }}?')">
                            @csrf
                            <button type="submit" class="btn kecil">Buka Blokir</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.toko.blokir', $toko) }}" style="display:inline" onsubmit="return confirm('Blokir toko {{ $toko->nama }}? Pemilik tidak bisa jualan sampai blokir dibuka.')">
                            @csrf
                            <input type="text" name="alasan" placeholder="Alasan, mis. menjual produk ilegal" required maxlength="500" style="width:220px">
                            <button type="submit" class="btn kecil">Blokir</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.toko.resetKataSandi', $toko) }}" style="display:inline" onsubmit="return confirm('Kirim tautan atur ulang kata sandi ke {{ $toko->owner?->email ?? 'pemilik' }}?')">
                        @csrf
                        <button type="submit" class="btn kecil">Reset kata sandi</button>
                    </form>
                    <form method="POST" action="{{ route('admin.toko.hapus', $toko) }}" style="display:inline" onsubmit="return confirm('Hapus toko {{ $toko->nama }} beserta semua produk, transaksi, dan langganannya, DAN hapus juga akun pemiliknya ({{ $toko->owner?->email ?? 'pemilik' }})? Pemilik tidak akan bisa login lagi. Tindakan ini tidak bisa dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn kecil">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
    </div>
    {{ $tokos->links() }}
@endif
@endsection
