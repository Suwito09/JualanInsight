<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'JualanInsight' }}: Dashboard Penjualan</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<div id="memuat" aria-hidden="true"></div>
<script>
// Status loading ringan: bilah tipis di atas saat formulir dikirim atau
// tautan internal diklik. Halaman server-rendered tidak punya skeleton,
// jadi bilah ini yang menandai "sedang memuat".
document.addEventListener('submit', function () { document.getElementById('memuat').classList.add('aktif'); });
document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (a && a.hostname === location.hostname && !a.getAttribute('href').startsWith('#')) {
        document.getElementById('memuat').classList.add('aktif');
    }
});
// Reveal saat digulir: section muncul halus begitu masuk layar.
// Elemen yang tidak sempat diamati tetap terlihat (tanpa class js,
// CSS tidak menyembunyikan apa pun).
(function () {
    var els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window) || !els.length) {
        els.forEach(function (el) { el.classList.add('terlihat'); });
        return;
    }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (en.isIntersecting) { en.target.classList.add('terlihat'); io.unobserve(en.target); }
        });
    }, { threshold: 0.1 });
    els.forEach(function (el) { io.observe(el); });
})();
</script>
<header>
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}">Jualan<span>Insight</span></a>
        <nav>
            @auth
                <a href="{{ route('home') }}">Dashboard</a>
                <a href="{{ route('insights') }}">Insight Otomatis</a>
                <a href="{{ route('products.index') }}">Produk</a>
                <a href="{{ route('sales.index') }}">Transaksi</a>
                @if(! auth()->user()->isAdmin())
                    <a href="{{ route('langganan.index') }}">Langganan</a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Admin</a>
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
    JualanInsight: Dashboard penjualan untuk warung dan toko kelontong.
</footer>
</body>
</html>
