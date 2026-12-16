<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>BiteSavr: Selamatkan Makanan, Hemat Uangmu</title>
<link rel="icon" type="image/png" href="{{ asset('images/bitesavr-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <x-leaflet-assets />
    @vite(['resources/css/pages/home.css', 'resources/js/pages/home.js', 'resources/js/app.js'])
</head>
<body>
<a class="bs-skip-link" href="#main">Lewati ke konten utama</a>
<div id="bar"></div>
<nav id="nav" aria-label="Navigasi utama">
    <a class="logo bs-brand-lockup" href="{{ url('/') }}" aria-label="BiteSavr, beranda"><img class="bs-brand-mark" src="{{ asset('images/bitesavr-mark.png') }}" alt=""><span>Bite<b>Savr</b></span></a>
    <div class="nav-right">
        @auth
            <a class="btn ghost" href="{{ route('katalog') }}" style="font-size:13px;padding:9px 18px">Katalog</a>
            @if(auth()->user()->isAdmin())
                <a class="btn g" href="{{ route('admin.dashboard') }}" style="font-size:13px;padding:9px 18px">Panel Admin</a>
            @elseif(auth()->user()->isMitra())
                <a class="btn g" href="{{ route('mitra.dashboard') }}" style="font-size:13px;padding:9px 18px">Dashboard Mitra</a>
            @else
                <a class="btn g" href="{{ route('pesanan.index') }}" style="font-size:13px;padding:9px 18px">Pesanan Saya</a>
            @endif
            <x-notification-bell />
            <div class="auth-badge">
                @if(auth()->user()->avatar)
                    <img src="{{ auth()->user()->avatar }}" alt="Foto profil {{ auth()->user()->display_name }}" width="30" height="30" loading="lazy"
                        decoding="async">
                @endif
                {{ auth()->user()->display_name }}
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline">
                @csrf
                <button type="submit" class="btn ghost" style="font-size:13px;padding:9px 16px">Keluar</button>
            </form>
        @else
            <a class="btn g" href="{{ route('katalog') }}" style="font-size:13px;padding:9px 18px">Lihat Katalog</a>
            <a class="btn" href="{{ route('login') }}" style="font-size:13px;padding:9px 18px">Masuk</a>
        @endauth
    </div>
</nav>

<!-- HERO -->
<main id="main">
<x-page-feedback />
<header class="hA"><div class="wrap">
<div>
    <span class="hero-kicker"><span aria-hidden="true">✦</span> Marketplace surplus lokal Pekanbaru</span>
    <h1>Makanan enak, harga hemat, zero waste.</h1>
    <div class="big"><span class="cnt" data-to="70">0</span>%</div>
    <p>Diskon hingga 70% dari hotel dan restoran Pekanbaru. Bayar di aplikasi, ambil langsung di kasir.</p>
    <div class="hero-actions"><x-button href="{{ route('katalog') }}" variant="accent">Lihat deal hari ini <span aria-hidden="true">→</span></x-button>
    @guest
    <x-button href="{{ route('auth.google') }}" variant="light">Daftar dengan Google</x-button>
    @endguest
    </div>
    <div class="hero-proof"><span><b>♻</b> Kurangi food waste</span><span><b>⌖</b> Mitra lokal terdekat</span></div>
</div>
<div class="float" aria-hidden="true"><span>🍱</span><span>🥐</span><span>🍛</span><span>🍰</span></div>
</div></header>

<div class="mq" aria-hidden="true"><div>🍚 Nasi &nbsp;&nbsp; 🍞 Roti &nbsp;&nbsp; ☕ Kopi &nbsp;&nbsp; 🍤 Seafood &nbsp;&nbsp; 🍰 Kue &nbsp;&nbsp; 🍜 Mie &nbsp;&nbsp; 🥗 Salad &nbsp;&nbsp; 🍚 Nasi &nbsp;&nbsp; 🍞 Roti &nbsp;&nbsp; ☕ Kopi &nbsp;&nbsp; 🍤 Seafood &nbsp;&nbsp; 🍰 Kue &nbsp;&nbsp; 🍜 Mie &nbsp;&nbsp; 🥗 Salad &nbsp;&nbsp;</div></div>

<!-- BAGIAN 2: Kantong belanja (scroll-linked) -->
<section id="bagstory"><div class="bs-stage">
<div class="bs-head"><h2 id="t0">Setiap hari, makanan layak makan hampir terbuang.</h2><div id="t1"><small>Kenapa pakai</small><big>BiteSavr?</big></div></div>
<div class="bn l y1"><i>🏷️</i>Makanan enak dengan harga hemat hingga 70%</div>
<div class="bn r y1"><i>📍</i>Selamatkan makanan dari resto dan hotel terdekat</div>
<div class="bn l y2"><i>🌍</i>Bantu bumi dengan mengurangi sampah makanan</div>
<div class="bn r y2"><i>🏪</i>Coba menu baru dari mitra lokal Pekanbaru</div>
<div id="bag">
<div class="its" aria-hidden="true"><span class="it" style="left:11%">🥛</span><span class="it" style="left:29%">🥦</span><span class="it" style="left:47%">🫑</span><span class="it" style="left:64%">🥖</span></div>
<svg viewBox="0 0 300 340" role="img" aria-label="Kantong belanja BiteSavr"><defs><linearGradient id="bgr" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2E9E5B"/><stop offset="1" stop-color="#1B5E3A"/></linearGradient></defs>
<path d="M28 62L272 62L288 326Q150 342 12 326Z" fill="url(#bgr)"/><path d="M28 62L272 62L268 92Q150 104 32 92Z" fill="#fff" opacity=".14"/>
<path d="M60 140L110 190L90 250M230 120L200 200L240 280M120 280L170 300" stroke="#fff" stroke-opacity=".13" stroke-width="3" fill="none"/>
<g fill="none" stroke="#e6efe9" stroke-width="7" stroke-linecap="round"><ellipse cx="135" cy="205" rx="34" ry="46" transform="rotate(-12 135 205)"/><ellipse cx="170" cy="200" rx="30" ry="42" transform="rotate(14 170 200)"/></g>
<text x="150" y="288" text-anchor="middle" font-family="Poppins,sans-serif" font-weight="800" font-size="30" fill="#e6efe9">BiteSavr</text></svg>
</div>
<span class="bs-hint" id="hint">Scroll untuk lanjut ↓</span>
</div></section>

<!-- BAGIAN 3: Deal, cara kerja, dampak -->
<section class="sec" id="deal"><div class="wrap">
<h2>Deal yang segera berakhir</h2>
<div class="deals">
@forelse($featuredProducts as $p)
<x-card class="deal">
    <div class="em">🍛</div>
    <h3>{{ $p->nama_produk }}</h3>
    <small>{{ $p->mitraProfile?->nama_usaha }}</small>
    <div class="timer" data-end="{{ $p->batas_waktu_konsumsi?->timestamp }}">--</div>
    <div class="price"><s>Rp{{ number_format($p->harga_asli,0,',','.') }}</s><b>Rp{{ number_format($p->harga_diskon,0,',','.') }}</b></div>
    <x-badge class="tag" variant="warning">Diskon {{ $p->diskon_persen }}%</x-badge>
    <span class="low">Sisa {{ $p->stok }} porsi</span>
</x-card>
@empty
<x-card class="deal deal-empty"><span class="em" aria-hidden="true">🍽️</span><h3>Belum ada deal aktif</h3><p>Mitra kami sedang menyiapkan makanan surplus untuk hari ini.</p></x-card>
@endforelse
</div></div></section>

<section class="sec" style="padding-top:0"><div class="wrap">
<h2>Cara kerjanya</h2>
<div class="steps"><div><h3>Temukan</h3><p>Pilih makanan surplus terdekat.</p></div><div><h3>Bayar</h3><p>Bayar digital, struk langsung terbit.</p></div><div><h3>Tunjukkan QR</h3><p>Kasir memindai QR struk kamu.</p></div><div><h3>Ambil</h3><p>Bawa pulang, nikmati sebelum waktu habis.</p></div></div>
</div></section>

<section class="imp"><div class="wrap">
<div><b><span class="cnt" data-to="{{ $stats['porsi_terselamatkan'] }}">0</span></b>porsi terselamatkan</div>
<div><b><span class="cnt" data-to="{{ $stats['kg_terselamatkan'] }}">0</span> kg</b>makanan tidak terbuang</div>
<div><b>Rp<span class="cnt" data-to="{{ $stats['hemat_jt'] }}">0</span> jt</b>dihemat mahasiswa</div>
</div></section>

<section class="sec"><div class="wrap">
<h2>Mitra BiteSavr di Pekanbaru</h2>
<div class="map" id="home-map" role="region" aria-label="Peta mitra BiteSavr">
    <p class="map-status" data-map-status="home-map" role="status"></p>
</div>
<script id="home-map-deals" type="application/json">@json($mapDeals)</script>
<x-button href="{{ route('katalog') }}">Buka semua deal</x-button>
</div></section>
</main>

<x-public-footer />


</body>
</html>
