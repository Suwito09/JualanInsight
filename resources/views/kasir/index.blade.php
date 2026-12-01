@extends('layouts.app')

@section('content')
<h1>Kasir — {{ $toko->nama ?? 'Toko' }}</h1>
<p class="meta">Ketuk produk atau scan barcode-nya, lalu tekan Bayar. Penjualan langsung masuk ke dashboard dan insight — tidak perlu dicatat manual lagi.</p>

@if(! empty($diblokir))
    <div class="kartu"><strong>Akun diblokir oleh admin.</strong> Alasan: {{ $alasanBlokir ?? 'pelanggaran ketentuan' }}. Kasir tidak bisa dipakai selama diblokir. Datamu tetap tersimpan.</div>
@elseif($dibekukan)
    <div class="kartu"><strong>Akun dibekukan.</strong> Kasir tidak bisa dipakai sampai Pro dibayar. Bayar Pro Rp49.000/bulan di <a href="{{ route('langganan.index') }}">halaman Langganan</a> untuk mengaktifkan lagi. Datamu tetap tersimpan.</div>
@endif

<form method="POST" action="{{ route('kasir.bayar') }}" id="form-kasir">
    @csrf
    <div class="kasir-grid">
        <div>
            <label for="cari">Cari produk / scan barcode</label>
            <input type="text" id="cari" placeholder="Ketik nama produk, atau scan barcode lalu Enter" autocomplete="off">
            <p class="meta">Scanner barcode USB langsung mengetik kodenya ke kolom ini. Tekan Enter untuk menambahkan produk yang barcode-nya cocok.</p>
            <div class="kasir-produk" id="daftar-produk">
                @foreach($produks as $p)
                    <button type="button" class="kasir-tombol{{ $p->stok <= 0 ? ' habis' : '' }}" data-id="{{ $p->id }}" data-nama="{{ $p->nama }}" data-barcode="{{ $p->barcode ?? '' }}" {{ $p->stok <= 0 ? 'disabled' : '' }}>
                        <span class="kasir-nama">{{ $p->nama }}</span>
                        <span class="kasir-harga">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                        <span class="kasir-stok">Stok: {{ $p->stok }} pcs</span>
                    </button>
                @endforeach
            </div>
            @if($produks->isEmpty())
                <p class="meta">Belum ada produk aktif. <a href="{{ route('products.create') }}">Tambah produk dulu</a>.</p>
            @endif
        </div>
        <div class="kartu kasir-keranjang">
            <h2 style="margin-top:0">Keranjang</h2>
            <p id="keranjang-kosong" class="meta">Belum ada barang. Ketuk produk di sebelah kiri.</p>
            <div class="tabel-gulir">
                <table id="tabel-keranjang" hidden>
                    <thead><tr><th>Barang</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
                    <tbody id="isi-keranjang"></tbody>
                </table>
            </div>
            <div class="kasir-total"><span>Total</span><strong id="total">Rp0</strong></div>
            <fieldset style="border:0; padding:0; margin:12px 0">
                <legend style="font-weight:700">Cara bayar</legend>
                <label style="display:inline; font-weight:600; margin-right:12px"><input type="radio" name="metode_bayar" value="tunai" checked> Tunai</label>
                <label style="display:inline; font-weight:600; margin-right:12px"><input type="radio" name="metode_bayar" value="qris"> QRIS</label>
                <label style="display:inline; font-weight:600"><input type="radio" name="metode_bayar" value="transfer"> Transfer</label>
            </fieldset>
            <div id="blok-tunai">
                <label for="tunai_diterima">Uang diterima (Rp)</label>
                <input type="number" name="tunai_diterima" id="tunai_diterima" min="0" step="100" inputmode="numeric" placeholder="mis. 100000">
                <p class="meta">Kembalian: <strong id="kembalian">Rp0</strong></p>
            </div>
            <div id="item-inputs"></div>
            <p><button type="submit" id="tombol-bayar" disabled>Bayar</button></p>
        </div>
    </div>
</form>
<script>
// Data produk dari server (harga & stok di sini hanya tampilan — server
// menghitung ulang total dari database saat bayar).
var PRODUK = @json($produksJson);
var DIBEKUKAN = @json($dibekukan);
var keranjang = {}; // id produk -> jumlah

function rupiah(n) { return 'Rp' + Number(n).toLocaleString('id-ID'); }
function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
function cariProduk(id) { return PRODUK.find(function (p) { return p.id === id; }); }
function totalKeranjang() {
    var total = 0;
    Object.keys(keranjang).forEach(function (id) {
        var p = cariProduk(Number(id));
        if (p) total += p.harga * keranjang[id];
    });
    return total;
}

function render() {
    var tbody = document.getElementById('isi-keranjang');
    tbody.innerHTML = '';
    var ada = false;
    Object.keys(keranjang).forEach(function (id) {
        var p = cariProduk(Number(id)), qty = keranjang[id];
        if (!p || qty <= 0) return;
        ada = true;
        var tr = document.createElement('tr');
        tr.innerHTML = '<td>' + esc(p.nama) + '<br><span class="meta">' + rupiah(p.harga) + ' × ' + qty + '</span></td>'
            + '<td><span class="kasir-jumlah"><button type="button" class="kasir-qty" data-aksi="kurang" data-id="' + p.id + '">−</button>'
            + '<span class="kasir-angka">' + qty + '</span>'
            + '<button type="button" class="kasir-qty" data-aksi="tambah" data-id="' + p.id + '">+</button></span></td>'
            + '<td>' + rupiah(p.harga * qty) + '</td>'
            + '<td><button type="button" class="kasir-hapus" data-aksi="hapus" data-id="' + p.id + '">Hapus</button></td>';
        tbody.appendChild(tr);
    });
    document.getElementById('keranjang-kosong').hidden = ada;
    document.getElementById('tabel-keranjang').hidden = !ada;
    document.getElementById('total').textContent = rupiah(totalKeranjang());
    // Hidden input untuk server: items[i][product_id] + items[i][jumlah].
    var wadah = document.getElementById('item-inputs');
    wadah.innerHTML = '';
    Object.keys(keranjang).forEach(function (id, i) {
        if (keranjang[id] <= 0) return;
        wadah.innerHTML += '<input type="hidden" name="items[' + i + '][product_id]" value="' + id + '">'
            + '<input type="hidden" name="items[' + i + '][jumlah]" value="' + keranjang[id] + '">';
    });
    hitungKembalian();
}

function tambah(id) {
    var p = cariProduk(id);
    if (!p) return;
    var sekarang = keranjang[id] || 0;
    if (sekarang >= p.stok) return; // jangan jual melebihi stok
    keranjang[id] = sekarang + 1;
    render();
}

function hitungKembalian() {
    var tunai = Number(document.getElementById('tunai_diterima').value || 0);
    var total = totalKeranjang();
    var kembali = tunai - total;
    var el = document.getElementById('kembalian');
    el.textContent = kembali < 0 ? 'Kurang ' + rupiah(-kembali) : rupiah(Math.max(0, kembali));
    el.classList.toggle('kasir-kurang', kembali < 0);
    perbaruiTombol();
}

function perbaruiTombol() {
    var total = totalKeranjang();
    var ada = Object.keys(keranjang).some(function (id) { return keranjang[id] > 0; });
    var metode = document.querySelector('input[name="metode_bayar"]:checked').value;
    var tunai = Number(document.getElementById('tunai_diterima').value || 0);
    var ok = ada && !DIBEKUKAN && (metode !== 'tunai' || tunai >= total);
    document.getElementById('tombol-bayar').disabled = !ok;
}

// Ketuk produk di grid.
document.getElementById('daftar-produk').addEventListener('click', function (e) {
    var tombol = e.target.closest('.kasir-tombol');
    if (tombol && !tombol.disabled) tambah(Number(tombol.dataset.id));
});

// Tombol + / − / Hapus di keranjang.
document.getElementById('isi-keranjang').addEventListener('click', function (e) {
    var tombol = e.target.closest('button[data-aksi]');
    if (!tombol) return;
    var id = Number(tombol.dataset.id), p = cariProduk(id);
    if (!p) return;
    if (tombol.dataset.aksi === 'tambah' && (keranjang[id] || 0) < p.stok) keranjang[id]++;
    if (tombol.dataset.aksi === 'kurang') { keranjang[id]--; if (keranjang[id] <= 0) delete keranjang[id]; }
    if (tombol.dataset.aksi === 'hapus') delete keranjang[id];
    render();
});

// Cari nama / scan barcode.
var cari = document.getElementById('cari');
cari.addEventListener('input', function () {
    var q = cari.value.trim().toLowerCase();
    document.querySelectorAll('.kasir-tombol').forEach(function (tombol) {
        var cocok = !q || tombol.dataset.nama.toLowerCase().includes(q) || (tombol.dataset.barcode || '').toLowerCase().includes(q);
        tombol.hidden = !cocok;
    });
});
cari.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var q = cari.value.trim();
    if (!q) return;
    // Barcode yang cocok persis langsung masuk keranjang (aliran scanner).
    var lewatBarcode = PRODUK.find(function (p) { return p.barcode && p.barcode === q; });
    if (lewatBarcode) { tambah(lewatBarcode.id); cari.value = ''; cari.dispatchEvent(new Event('input')); cari.focus(); return; }
    // Kalau tidak, dan hanya satu produk yang terlihat, tambahkan itu.
    var terlihat = Array.from(document.querySelectorAll('.kasir-tombol')).filter(function (t) { return !t.hidden && !t.disabled; });
    if (terlihat.length === 1) tambah(Number(terlihat[0].dataset.id));
});

// Cara bayar & uang tunai.
document.querySelectorAll('input[name="metode_bayar"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        document.getElementById('blok-tunai').hidden = document.querySelector('input[name="metode_bayar"]:checked').value !== 'tunai';
        hitungKembalian();
    });
});
document.getElementById('tunai_diterima').addEventListener('input', hitungKembalian);
document.getElementById('form-kasir').addEventListener('submit', render);

render();
</script>
@endsection
