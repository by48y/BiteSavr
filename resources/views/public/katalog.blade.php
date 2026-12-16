<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Katalog Deal | BiteSavr</title>
<link rel="icon" type="image/png" href="{{ asset('images/bitesavr-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <x-leaflet-assets />
    @vite(['resources/css/pages/katalog.css', 'resources/js/pages/katalog.js', 'resources/js/app.js'])
</head>
<body class="k-page">
<a class="bs-skip-link" href="#hasil">Lewati ke daftar deal</a>
<header class="k-nav" id="nav"><div class="wrap k-nav__in"><a class="logo bs-brand-lockup" href="{{ url('/') }}" aria-label="BiteSavr, beranda"><img class="bs-brand-mark" src="{{ asset('images/bitesavr-mark.png') }}" alt=""><span>Bite<b>Savr</b></span></a>
<nav class="k-links" aria-label="Navigasi utama">
    <a href="{{ url('/') }}">Beranda</a>
    <a href="{{ url('/katalog') }}" aria-current="page">Katalog</a>
    @auth
        <a class="k-nav__cta" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isMitra() ? route('mitra.dashboard') : route('pesanan.index')) }}">
            {{ auth()->user()->isAdmin() ? 'Panel Admin' : (auth()->user()->isMitra() ? 'Dashboard Mitra' : 'Pesanan Saya') }}
        </a>
    @else
        <a class="k-nav__cta" href="{{ route('login') }}">Masuk</a>
    @endauth
    @auth
        <x-notification-bell />
    @endauth
</nav></div></header>
<section class="k-hero">
<div class="k-float" aria-hidden="true">
    <div class="k-float__halo"></div>
    <div class="k-float__deal">
        <span class="k-float__eyebrow"><i></i> DEAL HARI INI</span>
        <strong>70<sup>%</sup></strong>
        <span class="k-float__caption">harga lebih hemat</span>
        <span class="k-float__meter"><i></i></span>
        <span class="k-float__foot">SURPLUS, TETAP ISTIMEWA <b>↗</b></span>
    </div>
    <div class="k-float__location">
        <span class="k-float__pin"><svg viewBox="0 0 24 24"><path d="M19 10.2c0 5-7 10.4-7 10.4S5 15.2 5 10.2a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.2"/></svg></span>
        <span><b>MITRA DI DEKATMU</b><small>Pekanbaru, Riau</small></span>
        <i class="k-float__live"></i>
    </div>
    <div class="k-float__impact">
        <span class="k-float__leaf"><svg viewBox="0 0 24 24"><path d="M5 18.5C5 10.2 10.2 5.7 20 4c-.7 9.8-4.5 16-10.5 16A4.5 4.5 0 0 1 5 15.5"/><path d="M5 21c3-5.1 6.8-8.6 12-12"/></svg></span>
        <span><b>Belanja lebih bermakna</b><small>Satu deal, lebih sedikit terbuang</small></span>
    </div>
</div>
<div class="wrap">
<h1>Selamatkan makanan, <em>hemat</em> uangmu.</h1>
<p>Makanan enak dari hotel dan restoran Pekanbaru, diskon hingga 70%. Ambil langsung di kasir sebelum waktunya habis.</p>
<ul class="k-stats" id="stats"></ul>
</div></section>
<div class="wrap k-bar">
<form class="k-filter" id="filter" method="GET" action="{{ route('katalog') }}" role="search">
<div class="k-field k-field--search"><span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.2 4.2"/></svg></span><label class="sr-only" for="q">Cari makanan atau restoran</label><input id="q" name="q" type="search" maxlength="60" value="{{ $filters['q'] }}" placeholder="Cari makanan atau restoran…" autocomplete="off"></div>
<div class="k-field sel k-select" data-select="category">
    <span class="ic" id="kico" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.2"/><path d="M8.4 12h7.2M12 8.4v7.2"/></svg></span>
    <span class="sr-only" id="kat-label">Kategori</span>
    <button class="k-select-trigger" id="kat-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="kat-options" aria-labelledby="kat-label kat-value">
        <span id="kat-value">{{ !empty($filters['kat']) ? $categories[$filters['kat']] : 'Semua kategori' }}</span>
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
    </button>
    <div class="k-select-menu" id="kat-options" role="listbox" aria-labelledby="kat-label" hidden>
        <button type="button" role="option" class="k-select-option" data-value="" aria-selected="{{ empty($filters['kat']) ? 'true' : 'false' }}"><span class="k-option-label">Semua kategori</span><span class="k-option-count">{{ array_sum($categoryCounts->toArray()) }}</span></button>
        @foreach($categories as $key => $label)
            <button type="button" role="option" class="k-select-option" data-value="{{ $key }}" aria-selected="{{ ($filters['kat'] ?? '') === $key ? 'true' : 'false' }}"><span class="k-option-label">{{ $label }}</span><span class="k-option-count">{{ $categoryCounts[$key] ?? 0 }}</span></button>
        @endforeach
    </div>
    <select class="k-native-select" id="kat" name="kat" tabindex="-1" aria-hidden="true"><option value="">Semua kategori</option>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(($filters['kat'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
</div>
<div class="k-field sel k-select" data-select="sort">
    <span class="ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 4v16M8 4 5 7m3-3 3 3M16 20V4m0 16-3-3m3 3 3-3"/></svg></span>
    <span class="sr-only" id="urut-label">Urutkan</span>
    <button class="k-select-trigger" id="urut-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="urut-options" aria-labelledby="urut-label urut-value">
        <span id="urut-value">{{ ['berakhir' => 'Segera berakhir', 'termurah' => 'Harga termurah', 'diskon' => 'Diskon terbesar', 'terdekat' => 'Terdekat dari saya'][$filters['urut']] ?? 'Segera berakhir' }}</span>
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
    </button>
    <div class="k-select-menu" id="urut-options" role="listbox" aria-labelledby="urut-label" hidden>
        <button type="button" role="option" class="k-select-option" data-value="berakhir" aria-selected="{{ $filters['urut'] === 'berakhir' ? 'true' : 'false' }}"><span class="k-option-label">Segera berakhir</span></button>
        <button type="button" role="option" class="k-select-option" data-value="termurah" aria-selected="{{ $filters['urut'] === 'termurah' ? 'true' : 'false' }}"><span class="k-option-label">Harga termurah</span></button>
        <button type="button" role="option" class="k-select-option" data-value="diskon" aria-selected="{{ $filters['urut'] === 'diskon' ? 'true' : 'false' }}"><span class="k-option-label">Diskon terbesar</span></button>
        <button type="button" role="option" class="k-select-option" data-value="terdekat" @disabled(!isset($filters['lat'], $filters['lng'])) aria-selected="{{ $filters['urut'] === 'terdekat' ? 'true' : 'false' }}"><span class="k-option-label">Terdekat dari saya</span><span class="k-option-hint">Aktifkan lokasi</span></button>
    </div>
    <select class="k-native-select" id="urut" name="urut" tabindex="-1" aria-hidden="true"><option value="berakhir" @selected($filters['urut'] === 'berakhir')>Segera berakhir</option><option value="termurah" @selected($filters['urut'] === 'termurah')>Harga termurah</option><option value="diskon" @selected($filters['urut'] === 'diskon')>Diskon terbesar</option><option value="terdekat" @selected($filters['urut'] === 'terdekat') @disabled(!isset($filters['lat'], $filters['lng']))>Terdekat dari saya</option></select>
</div>
<input type="hidden" name="lat" id="lat" value="{{ $filters['lat'] ?? '' }}">
<input type="hidden" name="lng" id="lng" value="{{ $filters['lng'] ?? '' }}">
<x-button type="submit" variant="accent" class="btn" loading-text="Mencari…">Cari</x-button>
<button class="btn-ghost" type="button" id="lok"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10.2c0 5-7 10.4-7 10.4S5 15.2 5 10.2a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.2"/></svg><span class="k-loc-label">Dekat saya</span></button>
</form>
<p class="k-status" id="st" role="status" aria-live="polite"></p>
</div>
<main class="wrap k-main" id="hasil">
<x-page-feedback />
<div class="k-active" id="active"></div>
<p class="k-count" id="cnt" aria-live="polite"><b>{{ $products->total() }}</b> deal tersedia{{ $filters['q'] !== '' ? ' untuk “'.$filters['q'].'”' : '' }}{{ !empty($filters['kat']) ? ' di kategori '.$categories[$filters['kat']] : '' }}</p>
<div class="k-grid" id="grid"></div>
<x-card id="empty" class="k-empty" hidden><div aria-hidden="true">🍽️</div><h2>Belum ada deal yang cocok</h2><p>Coba kata kunci lain atau hapus filter. Deal baru muncul setiap hari menjelang jam tutup.</p><x-button id="reset" type="button">Lihat semua deal</x-button></x-card>
<section class="k-map-section" aria-labelledby="catalog-map-title">
    <h2 id="catalog-map-title">Deal di Peta</h2>
    <div id="catalog-map" class="k-deal-map" role="region" aria-label="Peta lokasi mitra dengan deal aktif">
        <p data-map-status="catalog-map" role="status"></p>
    </div>
</section>
<nav class="k-pager" id="pager" aria-label="Halaman katalog" @if(!$products->hasPages()) hidden @endif>
    @if($products->hasPages())
        @if($products->onFirstPage())<span class="pg off" aria-hidden="true">‹</span>@else<a class="pg" href="{{ $products->previousPageUrl() }}" rel="prev" data-page="{{ $products->currentPage() - 1 }}" aria-label="Halaman sebelumnya">‹</a>@endif
        @php
            $firstPage = max(1, $products->currentPage() - 2);
            $lastPage = min($products->lastPage(), $products->currentPage() + 2);
        @endphp
        @for($page = $firstPage; $page <= $lastPage; $page++)
            <a class="pg {{ $page === $products->currentPage() ? 'on' : '' }}" href="{{ $products->url($page) }}" data-page="{{ $page }}" @if($page === $products->currentPage()) aria-current="page" @endif>{{ $page }}</a>
        @endfor
        @if($products->hasMorePages())<a class="pg" href="{{ $products->nextPageUrl() }}" rel="next" data-page="{{ $products->currentPage() + 1 }}" aria-label="Halaman berikutnya">›</a>@else<span class="pg off" aria-hidden="true">›</span>@endif
    @endif
</nav>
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
<x-public-footer />
@php
    $catalogPayload = [
        'products' => $productsJson,
        'mapDeals' => $mapDeals,
        'stats' => $catalogStats,
        'categoryCounts' => $categoryCounts,
        'position' => [(float) ($filters['lat'] ?? 0.5071), (float) ($filters['lng'] ?? 101.4478)],
        'filters' => [
            'q' => $filters['q'],
            'k' => $filters['kat'] ?? '',
            'u' => $filters['urut'],
            'pos' => isset($filters['lat'], $filters['lng']),
        ],
        'pagination' => [
            'total' => $products->total(),
            'currentPage' => $products->currentPage(),
            'lastPage' => $products->lastPage(),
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
