<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'JualanInsight' }}: Dashboard Penjualan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<div id="progress" aria-hidden="true"></div>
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
// Bilah progress gulir + bayangan header saat digulir.
(function () {
    var bar = document.getElementById('progress');
    var header = document.querySelector('header');
    function onScroll() {
        var h = document.documentElement;
        var max = h.scrollHeight - h.clientHeight;
        bar.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
        header.classList.toggle('scrolled', h.scrollTop > 8);
    }
    document.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();
// Efek ketik di hero landing: bergantian mengetik dan menghapus.
// Bila pengguna memilih reduced-motion, tampilkan peran pertama saja.
(function () {
    var el = document.getElementById('roleText');
    if (!el) return;
    var roles = ['mencatat penjualan', 'menjaga stok', 'memberi tahu yang laris', 'menghitung insight otomatis'];
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        el.textContent = roles[0];
        return;
    }
    var ri = 0, ci = roles[0].length, deleting = true;
    el.textContent = roles[0];
    (function tick() {
        var word = roles[ri];
        if (deleting) {
            ci--;
            if (ci <= 0) { deleting = false; ri = (ri + 1) % roles.length; word = roles[ri]; ci = 0; }
        } else {
            ci++;
            if (ci >= word.length) { deleting = true; el.textContent = word; setTimeout(tick, 1900); return; }
        }
        el.textContent = word.slice(0, ci);
        setTimeout(tick, deleting ? 45 : 70);
    })();
})();
</script>
<header>
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}"><span class="dotmark">J</span><span>Jualan<em>Insight</em></span></a>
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
    <div class="foot">
        <a class="logo" href="{{ route('home') }}" style="font-size:1.05rem"><span class="dotmark" style="width:30px;height:30px;font-size:.85rem">J</span><span>Jualan<em>Insight</em></span></a>
        <span>Dashboard penjualan untuk warung dan toko kelontong.</span>
        <span>© 2026 JualanInsight</span>
    </div>
</footer>
</body>
</html>
