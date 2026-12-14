<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Dashboard Mitra | BiteSavr')</title>
<meta name="robots" content="noindex, follow">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black:wght@400&family=Archivo:wght@400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('tabletop/assets/css/app.css') }}">
@stack('styles')
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='14' fill='%232E9E5B'/><text x='32' y='42' font-family='Arial' font-size='30' font-weight='700' text-anchor='middle' fill='white'>M</text></svg>">
</head>
<body data-app="bitesavr">
<a class="bs-skip-link" href="#main">Lewati ke konten utama</a>
<div class="app">
    {{-- SIDEBAR MITRA --}}
    <aside class="sb" id="sidebar" aria-label="Navigasi mitra">
        <a class="brand" href="{{ route('mitra.dashboard') }}">
            <span class="mk" style="background:#2E9E5B">M</span>
            <span>{{ auth()->user()->mitraProfile?->nama_usaha ?? 'Mitra' }}<small>Dashboard Mitra</small></span>
        </a>
        <nav class="nav">
            <div class="lbl">Kelola</div>
            <a href="{{ route('mitra.dashboard') }}" @if(request()->routeIs('mitra.dashboard')) aria-current="page" @endif>
                <span class="i">⌂</span><span>Ringkasan</span>
            </a>
            <a href="{{ route('mitra.products.index') }}" @if(request()->routeIs('mitra.products.*')) aria-current="page" @endif>
                <span class="i">☷</span><span>Produk Surplus</span>
            </a>
            <a href="{{ route('mitra.transactions.index') }}" @if(request()->routeIs('mitra.transactions.*')) aria-current="page" @endif>
                <span class="i">↗</span><span>Transaksi</span>
            </a>
            <a href="{{ route('mitra.kasir.index') }}" @if(request()->routeIs('mitra.kasir.*')) aria-current="page" @endif>
                <span class="i">▣</span><span>Kasir</span>
            </a>
            <div class="lbl">Laporan</div>
            <a href="{{ route('mitra.reports.index') }}" @if(request()->routeIs('mitra.reports.*')) aria-current="page" @endif>
                <span class="i">📊</span><span>Laporan Penjualan</span>
            </a>
        </nav>
        <div class="foot">
            <strong>{{ auth()->user()->display_name }}</strong><br>
            <span style="font-size:12px;opacity:.7">{{ auth()->user()->role === 'mitra_manager' ? 'Manager' : 'Staff' }}</span><br>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">
                @csrf
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="tb">
            <button class="ib burger" data-burger aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"><span class="i">☰</span></button>
            <span class="sp"></span>
            <span class="sp"></span>
            <button class="ib" data-theme-toggle aria-label="Ubah tema"><span class="i">◐</span></button>
            <x-notification-bell />
            <div class="pd" data-pd>
                    <button type="button" class="av" data-pd-btn style="background:#1B5E3A" aria-haspopup="true"
                        aria-expanded="false" aria-label="{{ auth()->user()->initials }} — Menu profil">{{ auth()->user()->initials }}</button>
                    <div class="pd-menu" role="menu">
                        <a href="{{ route('mitra.profile.edit') }}" role="menuitem"><span class="pd-i">◦</span>Profil
                            Usaha</a>
                        <div class="pd-sep"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="pd-out" role="menuitem"><span
                                    class="pd-i">↩</span>Keluar</button>
                        </form>
                    </div>
        </header>

        <main class="ct" id="main">
            <x-page-feedback />
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
<script src="{{ asset('tabletop/assets/js/app.js') }}" defer></script>
</body>
</html>
