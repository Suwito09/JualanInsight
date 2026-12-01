<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'JualanInsight' }}: Dashboard Penjualan</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-jualaninsight.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,600;1,9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<div id="progress" aria-hidden="true"></div>
<div id="memuat" aria-hidden="true"></div>
<header>
    <div class="wrap">
        <a class="logo" href="{{ auth()->check() && auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}"><img src="{{ asset('img/logo-jualaninsight.png') }}" alt="Logo JualanInsight" class="logo-gambar"><span>Jualan<em>Insight</em></span></a>
        <nav>
            @auth
                @if(! auth()->user()->isAdmin())
                <a href="{{ route('home') }}">Dashboard</a>
                <a href="{{ route('kasir.index') }}">Kasir</a>
                @endif
                <a href="{{ route('insights') }}">Insight Otomatis</a>
                <a href="{{ route('products.index') }}">Produk</a>
                <a href="{{ route('sales.index') }}">Transaksi</a>
                @if(! auth()->user()->isAdmin())
                    <a href="{{ route('langganan.index') }}">Langganan</a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Admin</a>
                    <a href="{{ route('admin.toko') }}">Toko</a>
                @endif
                <span class="nama">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <form class="inline" method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="link">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('register') }}">Daftar</a>
            @endauth
        </nav>
    </div>
</header>
<main>
    @if(session('sukses'))<div class="alert sukses">{{ session('sukses') }}</div>@endif
    @if($errors->any())
        <div class="alert error"><strong>Periksa lagi isian Anda:</strong>
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer>
    <div class="foot">
        <a class="logo" href="{{ auth()->check() && auth()->user()->isAdmin() ? route('admin.dashboard') : route('home') }}" style="font-size:1.05rem"><img src="{{ asset('img/logo-jualaninsight.png') }}" alt="Logo JualanInsight" class="logo-gambar" style="width:30px;height:30px"><span>Jualan<em>Insight</em></span></a>
        <span>Dashboard penjualan untuk warung dan toko kelontong.</span>
        <a href="{{ route('syarat-ketentuan') }}">Syarat &amp; Ketentuan</a>
        <span>© 2026 JualanInsight</span>
    </div>
</footer>
<script>
// Skrip ini HARUS di akhir body: ia mencari .reveal dan <header> di DOM,
// jadi kalau ditaruh di atas, konten belum ada dan section tidak pernah
// muncul (pernah bikin halaman kosong — lihat riwayat perbaikan ini).
// Status loading ringan: bilah tipis di atas saat formulir dikirim atau
// tautan internal diklik.
document.addEventListener('submit', function () { document.getElementById('memuat').classList.add('aktif'); });
document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (a && a.hostname === location.hostname && !a.getAttribute('href').startsWith('#')) {
        document.getElementById('memuat').classList.add('aktif');
    }
});
// Reveal saat digulir: section muncul halus begitu masuk layar.
// Pengaman: setelah 4 detik, apa pun yang masih tersembunyi ditampilkan
// paksa, supaya halaman tidak pernah kosong walau observer gagal.
(function () {
    var els = document.querySelectorAll('.reveal');
    function tampilkanSemua() { els.forEach(function (el) { el.classList.add('terlihat'); }); }
    if (!('IntersectionObserver' in window) || !els.length) {
        tampilkanSemua();
        return;
    }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (en.isIntersecting) { en.target.classList.add('terlihat'); io.unobserve(en.target); }
        });
    }, { threshold: 0.1 });
    els.forEach(function (el) { io.observe(el); });
    setTimeout(tampilkanSemua, 4000);
})();
// Ikon mata: tampilkan/sembunyikan password di form login dan daftar.
document.querySelectorAll('[data-lihat-password]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        var input = document.getElementById(tombol.getAttribute('aria-controls'));
        if (!input) return;
        var terlihat = input.type === 'text';
        input.type = terlihat ? 'password' : 'text';
        tombol.setAttribute('aria-pressed', String(!terlihat));
        tombol.setAttribute('aria-label', terlihat ? 'Tampilkan password' : 'Sembunyikan password');
        tombol.classList.toggle('aktif', !terlihat);
        input.focus();
    });
});
// Bilah progress gulir + bayangan header saat digulir.
(function () {
    var bar = document.getElementById('progress');
    var header = document.querySelector('header');
    if (!bar || !header) return;
    function onScroll() {
        var h = document.documentElement;
        var max = h.scrollHeight - h.clientHeight;
        bar.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
        header.classList.toggle('scrolled', h.scrollTop > 8);
    }
    document.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();
// Grafik tren: tampilkan hari terbaru dulu. SVG tren lebih lebar dari
// layar HP (30 hari = 600px), jadi wadahnya bisa digeser — tanpa ini,
// yang terlihat hanya hari-hari lama yang kosong dan grafik dikira rusak.
document.querySelectorAll('.chart').forEach(function (wadah) {
    wadah.scrollLeft = wadah.scrollWidth;
});
</script>
</body>
</html>
