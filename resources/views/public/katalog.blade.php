<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Katalog Deal | BiteSavr</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <x-leaflet-assets />
    @vite(['resources/css/pages/katalog.css', 'resources/js/pages/katalog.js', 'resources/js/app.js'])
</head>
<body class="k-page">
<a class="bs-skip-link" href="#hasil">Lewati ke daftar deal</a>
<header class="k-nav"><div class="wrap k-nav__in"><a class="logo" href="{{ url('/') }}" style="color:var(--g);text-decoration:none">Bite<b>Savr</b></a>
<nav class="k-links" aria-label="Navigasi utama">
    <a href="{{ url('/') }}">Beranda</a>
    <a href="{{ url('/katalog') }}" aria-current="page">Katalog</a>
    @auth
        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isMitra() ? route('mitra.dashboard') : route('pesanan.index')) }}">
            {{ auth()->user()->isAdmin() ? 'Panel Admin' : (auth()->user()->isMitra() ? 'Dashboard Mitra' : 'Pesanan Saya') }}
        </a>
    @else
        <a href="{{ route('login') }}">Masuk</a>
    @endauth
    @auth
        <x-notification-bell />
    @endauth
</nav></div></header>
<section class="k-hero">
<div class="k-float" aria-hidden="true"><span>🍱</span><span>🥐</span><span>🍛</span><span>🍰</span></div>
<div class="wrap">
<h1>Selamatkan makanan, <em>hemat</em> uangmu.</h1>
<p>Makanan enak dari hotel dan restoran Pekanbaru, diskon hingga 70%. Ambil langsung di kasir sebelum waktunya habis.</p>
<ul class="k-stats" id="stats"></ul>
</div></section>
<div class="wrap k-bar">
<form class="k-filter" id="filter" method="GET" action="{{ route('katalog') }}" role="search">
<div class="k-field"><span class="ic" aria-hidden="true">🔎</span><label class="sr-only" for="q">Cari makanan atau restoran</label><input id="q" name="q" type="search" maxlength="60" value="{{ $filters['q'] }}" placeholder="Cari makanan atau restoran…" autocomplete="off"></div>
<div class="k-field sel"><span class="ic" id="kico" aria-hidden="true">🍽️</span><label class="sr-only" for="kat">Kategori</label><select id="kat" name="kat"><option value="">Semua kategori</option>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(($filters['kat'] ?? '') === $key)>{{ $label }} ({{ $categoryCounts[$key] ?? 0 }})</option>@endforeach</select></div>
<div class="k-field sel"><span class="ic" aria-hidden="true">↕️</span><label class="sr-only" for="urut">Urutkan</label><select id="urut" name="urut"><option value="berakhir" @selected($filters['urut'] === 'berakhir')>Segera berakhir</option><option value="termurah" @selected($filters['urut'] === 'termurah')>Harga termurah</option><option value="diskon" @selected($filters['urut'] === 'diskon')>Diskon terbesar</option><option value="terdekat" @selected($filters['urut'] === 'terdekat') @disabled(!isset($filters['lat'], $filters['lng']))>Terdekat dari saya</option></select></div>
<input type="hidden" name="lat" id="lat" value="{{ $filters['lat'] ?? '' }}">
<input type="hidden" name="lng" id="lng" value="{{ $filters['lng'] ?? '' }}">
<x-button type="submit" variant="accent" class="btn" loading-text="Mencari…">Cari</x-button>
<button class="btn-ghost" type="button" id="lok">📍 Dekat saya</button>
</form>
<p class="k-status" id="st" role="status" aria-live="polite"></p>
</div>
<main class="wrap k-main" id="hasil">
<x-page-feedback />
<div class="k-active" id="active"></div>
<p class="k-count" id="cnt"><b>{{ $products->total() }}</b> deal tersedia{{ $filters['q'] !== '' ? ' untuk “'.$filters['q'].'”' : '' }}{{ !empty($filters['kat']) ? ' di kategori '.$categories[$filters['kat']] : '' }}</p>
<div class="k-grid" id="grid"></div>
<x-card id="empty" class="k-empty" hidden><div aria-hidden="true">🍽️</div><h2>Belum ada deal yang cocok</h2><p>Coba kata kunci lain atau hapus filter. Deal baru muncul setiap hari menjelang jam tutup.</p><x-button id="reset" type="button">Lihat semua deal</x-button></x-card>
<section class="k-map-section" aria-labelledby="catalog-map-title">
    <h2 id="catalog-map-title">Deal di Peta</h2>
    <div id="catalog-map" class="k-deal-map" role="region" aria-label="Peta lokasi mitra dengan deal aktif">
        <p data-map-status="catalog-map" role="status"></p>
    </div>
</section>
@if($products->hasPages())
<nav class="k-pager" id="pager" aria-label="Halaman katalog">
    @if($products->onFirstPage())<span class="pg off" aria-hidden="true">‹</span>@else<a class="pg" href="{{ $products->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">‹</a>@endif
    @php
        $firstPage = max(1, $products->currentPage() - 2);
        $lastPage = min($products->lastPage(), $products->currentPage() + 2);
    @endphp
    @for($page = $firstPage; $page <= $lastPage; $page++)
        <a class="pg {{ $page === $products->currentPage() ? 'on' : '' }}" href="{{ $products->url($page) }}" @if($page === $products->currentPage()) aria-current="page" @endif>{{ $page }}</a>
    @endfor
    @if($products->hasMorePages())<a class="pg" href="{{ $products->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">›</a>@else<span class="pg off" aria-hidden="true">›</span>@endif
</nav>
@endif
</main>
<dialog id="detail" class="k-dialog" aria-labelledby="d-nama">
<form method="dialog"><button class="k-x" aria-label="Tutup">✕</button></form>
<h2 id="d-nama"></h2>
<p class="k-mitra"><b id="d-mitra"></b><br><span id="d-alamat"></span></p>
<dl class="k-dl">
<div><dt>Titik penjemputan</dt><dd id="d-jemput"></dd></div>
<div><dt>Jarak</dt><dd id="d-jarak"></dd></div>
<div><dt>Stok</dt><dd id="d-stok"></dd></div>
<div><dt>Sisa waktu layak konsumsi</dt><dd><span class="k-timer" id="d-timer">--</span></dd></div></dl>
<div class="k-price big"><s id="d-asli"></s><b id="d-diskon"></b><x-badge id="d-persen" class="tag" variant="warning"></x-badge></div>
<p class="k-how">Selesaikan pembayaran dalam 10 menit, lalu tunjukkan QR Code struk ke kasir mitra.</p>
@auth
<form method="POST" action="{{ route('pesanan.store') }}" id="formOrder">
    @csrf
    <input type="hidden" name="product_id" id="d-product-id">
    <label for="d-jumlah" style="display:block;margin:12px 0 6px;font-size:13px;font-weight:600">Jumlah porsi</label>
    <input type="number" name="jumlah" id="d-jumlah" min="1" max="1" value="1" required
        style="width:100%;padding:10px 12px;border:1px solid var(--bd);border-radius:8px;margin-bottom:12px">
    <x-button type="submit" class="btn" style="width:100%" loading-text="Memproses pesanan…">Beli sekarang</x-button>
</form>
@else
<a href="{{ route('auth.google') }}" class="btn" style="display:block;text-align:center">Beli sekarang</a>
@endauth
</dialog>
<footer class="k-foot-page"><div class="wrap">© 2026 BiteSavr · Marketplace makanan surplus Pekanbaru</div></footer>
@php
    $catalogPayload = [
        'products' => $productsJson,
        'mapDeals' => $mapDeals,
        'stats' => $catalogStats,
        'position' => [(float) ($filters['lat'] ?? 0.5071), (float) ($filters['lng'] ?? 101.4478)],
        'filters' => [
            'q' => $filters['q'],
            'k' => $filters['kat'] ?? '',
            'u' => $filters['urut'],
            'pos' => isset($filters['lat'], $filters['lng']),
        ],
        'catalogUrl' => route('katalog'),
    ];
@endphp
{{-- Payload JSON aman ini dipakai oleh modul katalog eksternal. --}}
<script id="catalog-data" type="application/json">
@json($catalogPayload)
</script>
</body>
</html>
