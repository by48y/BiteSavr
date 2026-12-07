<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Katalog Deal | BiteSavr</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;700;800&family=Inter:wght@400;500&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --g: #2E9E5B;
            --gd: #1B5E3A;
            --o: #FF8A1F;
            --bg: #F4FAF5;
            --card: #fff;
            --tx: #12301F;
            --mu: #4d6a58;
            --bd: #d5e6da;
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
            padding-bottom: env(safe-area-inset-bottom, 0px)
        }

        @media (prefers-color-scheme:dark){:root:not([data-theme="light"]) {
            --bg:#0F1A14;
            --card:#17271e;
            --tx:#e6f3ea;
            --mu:#9bb8a6;
            --bd:#27402f
        }
        }

        :root[data-theme="dark"] {
            --bg: #0F1A14;
            --card: #17271e;
            --tx: #e6f3ea;
            --mu: #9bb8a6;
            --bd: #27402f
        }

        html {
            scroll-padding-top: env(safe-area-inset-top, 0px)
        }

        * {
            box-sizing: border-box;
            margin: 0
        }

        body {
            background: var(--bg);
            color: var(--tx);
            font: 400 16px/1.55 Inter, system-ui, sans-serif;
            overflow-x: hidden
        }

        h1,
        h2,
        .logo {
            font-family: Poppins, system-ui, sans-serif;
            line-height: 1.1
        }

        .logo {
            font-weight: 800;
            font-size: 21px
        }

        .logo b {
            color: var(--o)
        }

        .wrap {
            max-width: 1040px;
            margin: auto;
            padding: 0 20px
        }

        .btn {
            display: inline-block;
            background: var(--o);
            color: #1b1000;
            font: 700 15px Poppins;
            padding: 12px 22px;
            border-radius: 99px;
            border: 0;
            cursor: pointer;
            text-decoration: none;
            transition: transform .2s
        }

        .btn:hover {
            transform: translateY(-2px) scale(1.04)
        }

        .btn.g {
            background: var(--g);
            color: #fff
        }

        .tag {
            display: inline-block;
            background: var(--o);
            color: #1b1000;
            font: 700 12px Poppins;
            padding: 3px 10px;
            border-radius: 99px
        }

        .note {
            font-size: 13px;
            color: var(--mu);
            margin-top: 14px
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0 0 0 0);
            white-space: nowrap
        }

        .skip {
            position: absolute;
            left: 12px;
            top: -60px;
            background: var(--o);
            color: #1b1000;
            padding: 8px 14px;
            border-radius: 8px;
            z-index: 100;
            font-weight: 700
        }

        .skip:focus {
            top: 8px
        }

        .k-page a:focus-visible,
        .k-page button:focus-visible,
        .k-page input:focus-visible,
        .k-page select:focus-visible {
            outline: 3px solid var(--o);
            outline-offset: 2px
        }

        .k-nav {
            position: sticky;
            top: env(safe-area-inset-top, 0px);
            z-index: 30;
            background: var(--bg);
            border-bottom: 1px solid var(--bd)
        }

        .k-nav__in {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 60px
        }

        .k-nav .logo {
            color: var(--g);
            text-decoration: none
        }

        .k-links {
            display: flex;
            gap: 6px
        }

        .k-links a {
            color: var(--tx);
            text-decoration: none;
            font: 500 14px Inter, sans-serif;
            padding: 8px 14px;
            border-radius: 99px
        }

        .k-links a[aria-current] {
            background: var(--g);
            color: #fff
        }

        .k-links a:not([aria-current]):hover {
            background: var(--card)
        }

        .k-hero {
            position: relative;
            overflow: hidden;
            color: #fff;
            padding: 52px 0 92px;
            background: radial-gradient(800px 380px at 88% -10%, #FF8A1F66, transparent 60%), linear-gradient(160deg, var(--gd), var(--g))
        }

        .k-hero .wrap {
            position: relative;
            z-index: 2
        }

        .k-hero h1 {
            font-size: clamp(32px, 6vw, 58px);
            font-weight: 800;
            max-width: 15ch
        }

        .k-hero h1 em {
            font-style: normal;
            color: var(--o)
        }

        .k-hero p {
            margin: 12px 0 0;
            max-width: 52ch;
            opacity: .92
        }

        .k-float {
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none
        }

        .k-float span {
            position: absolute;
            font-size: clamp(38px, 7vw, 74px);
            animation: fl 5s ease-in-out infinite;
            filter: drop-shadow(0 12px 14px #0004)
        }

        .k-float span:nth-child(1) {
            right: 9%;
            top: 12%
        }

        .k-float span:nth-child(2) {
            right: 26%;
            top: 48%;
            animation-delay: -1.5s
        }

        .k-float span:nth-child(3) {
            right: 3%;
            top: 56%;
            animation-delay: -3s
        }

        .k-float span:nth-child(4) {
            right: 37%;
            top: 8%;
            animation-delay: -4s
        }

        @keyframes fl {
            50% {
                transform: translateY(-16px) rotate(6deg)
            }
        }

        .k-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 24px 0 0;
            padding: 0;
            list-style: none
        }

        .k-stats li {
            background: #ffffff1f;
            border: 1px solid #ffffff40;
            backdrop-filter: blur(6px);
            padding: 8px 16px;
            border-radius: 99px;
            font-size: 14px
        }

        .k-stats b {
            font: 800 18px Poppins, sans-serif;
            color: var(--o);
            margin-right: 4px
        }

        .k-bar {
            position: sticky;
            top: calc(60px + env(safe-area-inset-top, 0px));
            z-index: 20;
            margin-top: -54px
        }

        .k-filter {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr) minmax(0, 1fr) auto auto;
            gap: 10px;
            align-items: center;
            background: var(--card);
            border: 1px solid var(--bd);
            border-radius: 20px;
            padding: 12px;
            box-shadow: 0 18px 40px #0000002e
        }

        .k-field {
            position: relative;
            display: flex;
            align-items: center
        }

        .k-field .ic {
            position: absolute;
            left: 14px;
            font-size: 16px;
            pointer-events: none
        }

        .k-field input,
        .k-field select {
            width: 100%;
            font: 500 15px Inter, sans-serif;
            padding: 12px 38px 12px 42px;
            border-radius: 14px;
            border: 1px solid var(--bd);
            background: var(--bg);
            color: var(--tx);
            appearance: none;
            -webkit-appearance: none;
            text-overflow: ellipsis
        }

        .k-field input:focus,
        .k-field select:focus {
            border-color: var(--g);
            box-shadow: 0 0 0 3px #2E9E5B33;
            outline: none
        }

        .k-field.sel::after {
            content: "";
            position: absolute;
            right: 16px;
            width: 8px;
            height: 8px;
            border-right: 2px solid var(--mu);
            border-bottom: 2px solid var(--mu);
            transform: rotate(45deg) translateY(-2px);
            pointer-events: none
        }

        .btn-ghost {
            font: 700 14px Poppins, sans-serif;
            background: var(--bg);
            color: var(--g);
            border: 1px solid var(--g);
            padding: 12px 18px;
            border-radius: 99px;
            cursor: pointer;
            transition: background .2s;
            white-space: nowrap
        }

        .btn-ghost:hover {
            background: #2E9E5B1f
        }

        .btn-ghost[disabled] {
            opacity: .6;
            cursor: wait
        }

        .k-status {
            min-height: 1.4em;
            font-size: 14px;
            color: var(--mu);
            margin: 10px 4px 0
        }

        .k-main {
            padding-top: 14px;
            padding-bottom: 56px
        }

        .k-active {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px
        }

        .pill {
            display: inline-flex;
            gap: 8px;
            align-items: center;
            background: #2E9E5B1f;
            color: var(--g);
            border: 1px solid #2E9E5B55;
            padding: 6px 8px 6px 14px;
            border-radius: 99px;
            font: 500 13px Inter, sans-serif;
            text-decoration: none
        }

        .pill i {
            font-style: normal;
            display: grid;
            place-items: center;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--g);
            color: #fff;
            font-size: 11px
        }

        .pill:hover {
            background: #2E9E5B33
        }

        .k-count {
            margin: 16px 0 18px;
            color: var(--mu)
        }

        .k-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px
        }

        .k-card {
            display: flex;
            flex-direction: column;
            background: var(--card);
            border: 1px solid var(--bd);
            border-radius: 20px;
            overflow: hidden;
            transition: transform .25s, box-shadow .25s;
            animation: rise .55s both;
            animation-delay: calc(var(--i, 0)*55ms)
        }

        @keyframes rise {
            from {
                opacity: 0;
                transform: translateY(22px)
            }
        }

        .k-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 34px #0003
        }

        .k-card__img {
            position: relative;
            aspect-ratio: 16/10;
            overflow: hidden;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #2E9E5B33, #FF8A1F33)
        }

        .k-card__img img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .5s
        }

        .k-card:hover .k-card__img img {
            transform: scale(1.07)
        }

        .k-emoji {
            font-size: 68px;
            filter: drop-shadow(0 8px 10px #0003);
            transition: transform .4s
        }

        .k-card:hover .k-emoji {
            transform: scale(1.2) rotate(-6deg)
        }

        .k-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            font-size: 13px
        }

        .k-dist {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--bg);
            color: var(--tx);
            font: 500 12px Inter, sans-serif;
            padding: 3px 10px;
            border-radius: 99px
        }

        .k-meter {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 5px;
            background: #0003
        }

        .k-meter i {
            display: block;
            height: 100%;
            background: linear-gradient(90deg, var(--g), var(--o));
            transition: width 1s linear
        }

        .k-card__body {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 16px;
            flex: 1
        }

        .k-kat {
            color: var(--mu);
            font-size: 12px
        }

        .k-card h2 {
            font-size: 18px;
            margin: 0
        }

        .k-mitra {
            color: var(--mu);
            font-size: 14px;
            margin: 0
        }

        .k-pick {
            font-size: 13px;
            margin: 2px 0 0
        }

        .k-price {
            margin-top: 8px;
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 4px 8px
        }

        .k-price s {
            color: var(--mu);
            font-size: 14px
        }

        .k-price b {
            font: 700 22px Poppins, sans-serif;
            color: var(--g)
        }

        .k-save {
            background: #2E9E5B22;
            color: var(--g);
            font: 500 12px Inter, sans-serif;
            padding: 2px 8px;
            border-radius: 99px
        }

        .k-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin: 6px 0 12px
        }

        .k-timer {
            font: 700 15px Poppins, sans-serif;
            color: var(--mu);
            font-variant-numeric: tabular-nums
        }

        .k-timer.urgent {
            color: #d4380d;
            animation: pulse 1.4s infinite
        }

        @keyframes pulse {
            50% {
                opacity: .55
            }
        }

        .k-stok {
            font-size: 13px;
            color: var(--mu)
        }

        .k-stok.low {
            color: #c45f00;
            font-weight: 500
        }

        .k-detail {
            margin-top: auto;
            text-align: center
        }

        .k-card.is-end {
            opacity: .55;
            filter: grayscale(1)
        }

        .k-card.is-end .k-detail {
            pointer-events: none
        }

        .k-empty {
            text-align: center;
            padding: 56px 20px;
            background: var(--card);
            border: 1px dashed var(--bd);
            border-radius: 20px
        }

        .k-empty>div {
            font-size: 56px
        }

        .k-empty p {
            color: var(--mu);
            margin: 8px auto 18px;
            max-width: 46ch
        }

        .k-dialog {
            border: 0;
            border-radius: 22px;
            padding: 26px;
            width: min(480px, 92vw);
            background: var(--bg);
            color: var(--tx);
            box-shadow: 0 24px 60px #0006
        }

        .k-dialog::backdrop {
            background: #0009;
            backdrop-filter: blur(3px)
        }

        .k-dialog[open] {
            animation: pop .25s ease-out
        }

        @keyframes pop {
            from {
                opacity: 0;
                transform: translateY(14px) scale(.97)
            }
        }

        .k-x {
            position: absolute;
            right: 14px;
            top: 14px;
            border: 0;
            background: var(--card);
            color: var(--tx);
            width: 34px;
            height: 34px;
            border-radius: 50%;
            cursor: pointer
        }

        .k-dl {
            display: grid;
            gap: 10px;
            margin: 16px 0
        }

        .k-dl div {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--bd);
            padding-bottom: 8px
        }

        .k-dl dt {
            color: var(--mu);
            font-size: 14px
        }

        .k-dl dd {
            margin: 0;
            font-weight: 500;
            text-align: right
        }

        .k-price.big b {
            font-size: 28px
        }

        .k-how {
            color: var(--mu);
            font-size: 14px;
            margin: 12px 0 18px
        }

        .btn[disabled] {
            opacity: .55;
            cursor: not-allowed;
            transform: none
        }

        .k-pager {
            display: flex;
            justify-content: center;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 34px
        }

        .pg {
            min-width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            padding: 0 12px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: var(--card);
            color: var(--tx);
            text-decoration: none;
            font: 500 14px Inter, sans-serif;
            cursor: pointer
        }

        a.pg:hover,
        button.pg:hover {
            border-color: var(--g)
        }

        .pg.on {
            background: var(--g);
            border-color: var(--g);
            color: #fff
        }

        .pg.off {
            opacity: .45
        }

        .k-foot-page {
            background: #0c1f15;
            color: #bfd8c8;
            padding: 24px 0;
            font-size: 14px
        }

        .k-foot-page a {
            color: var(--o)
        }

        @media(max-width:900px) {
            .k-filter {
                grid-template-columns: 1fr 1fr
            }

            .k-filter .k-field:first-child {
                grid-column: 1/-1
            }

            .k-hero {
                padding: 40px 0 88px
            }

            .k-float span:nth-child(4) {
                display: none
            }
        }

        @media(max-width:560px) {
            .k-bar {
                position: static
            }

            .k-filter {
                grid-template-columns: 1fr
            }

            .k-filter .btn,
            .k-filter .btn-ghost {
                width: 100%
            }

            .k-float {
                opacity: .35
            }

            .k-grid {
                grid-template-columns: 1fr;
                gap: 14px
            }

            .k-card {
                flex-direction: row
            }

            .k-card__img {
                aspect-ratio: auto;
                width: 38%;
                min-height: 100%
            }

            .k-emoji {
                font-size: 46px
            }

            .k-card__body {
                padding: 12px
            }

            .k-card h2 {
                font-size: 16px
            }

            .k-links a:first-child {
                display: none
            }
        }

        @media(prefers-reduced-motion:reduce) {

            .k-card,
            .k-float span,
            .k-timer.urgent,
            .k-dialog[open] {
                animation: none
            }

            .k-card,
            .k-emoji {
                transition: none
            }
        }
    </style>
</head>

<body class="k-page">
    <a class="skip" href="#hasil">Lewati ke daftar deal</a>
    <header class="k-nav">
        <div class="wrap k-nav__in"><a class="logo" href="{{ url('/') }}"
                style="color:var(--g);text-decoration:none">Bite<b>Savr</b></a>
            <div class="k-links" role="navigation" aria-label="Navigasi utama">
                <a href="{{ url('/') }}">Beranda</a>
                <a href="{{ url('/katalog') }}" aria-current="page">Katalog</a>
                @auth
                    <a
                        href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isMitra() ? route('mitra.dashboard') : route('pesanan.index')) }}">
                        {{ auth()->user()->isAdmin() ? 'Panel Admin' : (auth()->user()->isMitra() ? 'Dashboard Mitra' : 'Pesanan Saya') }}
                    </a>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
    </header>
    <section class="k-hero">
        <div class="k-float" aria-hidden="true"><span>🍱</span><span>🥐</span><span>🍛</span><span>🍰</span></div>
        <div class="wrap">
            <h1>Selamatkan makanan, <em>hemat</em> uangmu.</h1>
            <p>Makanan enak dari hotel dan restoran Pekanbaru, diskon hingga 70%. Ambil langsung di kasir sebelum
                waktunya habis.</p>
            <ul class="k-stats" id="stats"></ul>
        </div>
    </section>
    <div class="wrap k-bar">
        <form class="k-filter" id="filter" role="search">
            <div class="k-field"><span class="ic" aria-hidden="true">🔎</span><label class="sr-only"
                    for="q">Cari makanan atau restoran</label><input id="q" type="search" maxlength="60"
                    placeholder="Cari makanan atau restoran…" autocomplete="off"></div>
            <div class="k-field sel"><span class="ic" id="kico" aria-hidden="true">🍽️</span><label
                    class="sr-only" for="kat">Kategori</label><select id="kat"></select></div>
            <div class="k-field sel"><span class="ic" aria-hidden="true">↕️</span><label class="sr-only"
                    for="urut">Urutkan</label><select id="urut">
                    <option value="berakhir">Segera berakhir</option>
                    <option value="termurah">Harga termurah</option>
                    <option value="diskon">Diskon terbesar</option>
                    <option value="terdekat" disabled>Terdekat dari saya</option>
                </select></div>
            <button class="btn" type="submit">Cari</button>
            <button class="btn-ghost" type="button" id="lok">📍 Dekat saya</button>
        </form>
        <p class="k-status" id="st" role="status" aria-live="polite"></p>
    </div>
    <main class="wrap k-main" id="hasil">
        <div class="k-active" id="active"></div>
        <p class="k-count" id="cnt"></p>
        <div class="k-grid" id="grid"></div>
        <div id="empty" class="k-empty" hidden>
            <div aria-hidden="true">🍽️</div>
            <h2>Belum ada deal yang cocok</h2>
            <p>Coba kata kunci lain atau hapus filter. Deal baru muncul setiap hari menjelang jam tutup.</p><button
                class="btn g" id="reset" type="button">Lihat semua deal</button>
        </div>
        <div class="k-pager" id="pager" role="navigation" aria-label="Halaman katalog"></div>
    </main>
    <dialog id="detail" class="k-dialog" aria-labelledby="d-nama">
        <form method="dialog"><button class="k-x" aria-label="Tutup">✕</button></form>
        <h2 id="d-nama"></h2>
        <p class="k-mitra"><b id="d-mitra"></b><br><span id="d-alamat"></span></p>
        <dl class="k-dl">
            <div>
                <dt>Titik penjemputan</dt>
                <dd id="d-jemput"></dd>
            </div>
            <div>
                <dt>Jarak</dt>
                <dd id="d-jarak"></dd>
            </div>
            <div>
                <dt>Stok</dt>
                <dd id="d-stok"></dd>
            </div>
            <div>
                <dt>Sisa waktu layak konsumsi</dt>
                <dd><span class="k-timer" id="d-timer">--</span></dd>
            </div>
        </dl>
        <div class="k-price big"><s id="d-asli"></s><b id="d-diskon"></b><span class="tag"
                id="d-persen"></span></div>
        <p class="k-how">Bayar di aplikasi, lalu tunjukkan QR Code struk ke kasir mitra untuk mengambil makanan.</p>
        @auth
            <form method="POST" action="{{ route('pesanan.store') }}" id="formOrder">
                @csrf
                <input type="hidden" name="product_id" id="d-product-id">
                <input type="hidden" name="jumlah" value="1">
                <button class="btn" type="submit" style="width:100%">Beli sekarang</button>
            </form>
        @else
            <a href="{{ route('auth.google') }}" class="btn" style="display:block;text-align:center">Beli sekarang</a>
        @endauth
    </dialog>
    <footer class="k-foot-page">
        <div class="wrap">© 2026 BiteSavr · Marketplace makanan surplus Pekanbaru</div>
    </footer>
    <script>
        (() => {
            const $ = (s, r = document) => r.querySelector(s),
                pad = n => String(n).padStart(2, '0');
            const KAT = {
                nasi: ['Nasi & Lauk', '🍛'],
                roti_kue: ['Roti & Kue', '🥐'],
                seafood: ['Seafood', '🍤'],
                minuman: ['Minuman', '☕'],
                mie: ['Mie & Pasta', '🍜'],
                lainnya: ['Lainnya', '🍱']
            };
            @if (!empty($mitrasJson) && !empty($productsJson))
                const M = @json($mitrasJson);
                const RAW_P = @json($productsJson);
                const now = Date.now();
                const P = RAW_P.map(p => ({
                    m: M[p.m_idx] || ['Mitra BiteSavr', 'Pekanbaru', 0.5071, 101.4478],
                    n: p.nama,
                    k: p.kategori,
                    s: p.stok,
                    a: p.asli,
                    d: p.diskon,
                    j: p.jemput,
                    id: p.id,
                    foto: p.foto,
                    end: now + p.menit * 60000,
                    pct: Math.round((1 - p.diskon / p.asli) * 100)
                }));
            @else
                const M = [
                    ['Resto Padang Sederhana', 'Jl. Jenderal Sudirman No. 12', 0.5337, 101.4475],
                    ['Hotel Pekanbaru Bakery', 'Jl. Jenderal Sudirman No. 45', 0.5291, 101.4452],
                    ['Seafood Riau Bahari', 'Jl. Tuanku Tambusai No. 8', 0.5059, 101.4127],
                    ['Kafe Senja', 'Jl. Arifin Ahmad No. 21', 0.4969, 101.4486],
                    ['Warung Ayam Kampung', 'Jl. Soekarno-Hatta No. 77', 0.4764, 101.4263]
                ];
                const now = Date.now();
                const P = [
                        [0, 'Nasi Rendang Set', 'nasi', 3, 45000, 15000, 'Meja kasir lantai 1', 154],
                        [0, 'Nasi Ayam Gulai', 'nasi', 6, 38000, 14000, 'Meja kasir lantai 1', 200],
                        [0, 'Paket Lauk Hemat', 'nasi', 4, 55000, 20000, 'Meja kasir lantai 1', 95],
                        [1, 'Paket Pastry 4 pcs', 'roti_kue', 5, 60000, 24000, 'Lobi hotel, bakery', 90],
                        [1, 'Roti Gandum Utuh', 'roti_kue', 8, 30000, 12000, 'Lobi hotel, bakery', 240],
                        [1, 'Cake Slice Assortment', 'roti_kue', 2, 70000, 28000, 'Lobi hotel, bakery', 45],
                        [2, 'Udang Saus Padang', 'seafood', 2, 80000, 32000, 'Kasir depan', 50],
                        [2, 'Ikan Bakar Kecap', 'seafood', 4, 75000, 30000, 'Kasir depan', 130],
                        [2, 'Cumi Goreng Tepung', 'seafood', 3, 65000, 26000, 'Kasir depan', 75],
                        [3, 'Roti Bakar & Kopi', 'minuman', 7, 35000, 15000, 'Bar utama', 180],
                        [3, 'Es Kopi Susu 2 cup', 'minuman', 9, 40000, 16000, 'Bar utama', 210],
                        [3, 'Salad Buah Segar', 'lainnya', 5, 32000, 13000, 'Bar utama', 110],
                        [4, 'Mie Goreng Spesial', 'mie', 6, 28000, 11000, 'Kasir warung', 160],
                        [4, 'Ayam Penyet Komplit', 'nasi', 3, 36000, 14000, 'Kasir warung', 70]
                    ]
                    .map(([m, n, k, s, a, d, j, min]) => ({
                        m: M[m],
                        n,
                        k,
                        s,
                        a,
                        d,
                        j,
                        end: now + min * 60000,
                        pct: Math.round((1 - d / a) * 100)
                    }));
            @endif
            const rp = v => 'Rp' + Number(v).toLocaleString('id-ID');
            const esc = t => String(t).replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const POS = [0.5071, 101.4478];
            const dist = (m) => {
                const r = Math.PI / 180,
                    dl = (m[2] - POS[0]) * r,
                    dn = (m[3] - POS[1]) * r,
                    a = Math.sin(dl / 2) ** 2 + Math.cos(POS[0] * r) * Math.cos(m[2] * r) * Math.sin(dn / 2) ** 2;
                return Math.round(2 * 6371 * Math.asin(Math.sqrt(a)) * 10) / 10
            };
            const totalPct = P.length ? Math.max(...P.map(p => p.pct)) : 0;
            const totalMitra = new Set(P.map(p => p.m[0])).size;
            $('#stats').innerHTML = '<li><b>' + P.length + '</b> deal aktif</li><li><b>' + totalPct +
                '%</b> diskon tertinggi</li><li><b>' + totalMitra + '</b> mitra dengan deal</li>';
            const S = {
                    q: '',
                    k: '',
                    u: 'berakhir',
                    pos: false,
                    page: 1
                },
                PER = 12;
            const secs = e => Math.max(0, Math.round((e - Date.now()) / 1000));
            const fmt = s => '⏱ ' + pad(s / 3600 | 0) + ':' + pad(s % 3600 / 60 | 0) + ':' + pad(s % 60);

            function view() {
                let l = P.filter(p => p.end > Date.now() && (!S.k || p.k === S.k) && (!S.q || (p.n + ' ' + p.m[0])
                    .toLowerCase().includes(S.q.toLowerCase())));
                const f = {
                    berakhir: (a, b) => a.end - b.end,
                    termurah: (a, b) => a.d - b.d,
                    diskon: (a, b) => b.pct - a.pct,
                    terdekat: (a, b) => dist(a.m) - dist(b.m)
                };
                return l.sort(f[S.u]);
            }

            function render() {
                const l = view(),
                    pages = Math.max(1, Math.ceil(l.length / PER));
                S.page = Math.min(S.page, pages);
                const cnt = {};
                P.forEach(p => cnt[p.k] = (cnt[p.k] || 0) + 1);
                $('#kat').innerHTML = '<option value="">Semua kategori (' + P.length + ')</option>' + Object.entries(
                    KAT).map(([k, v]) => '<option value="' + k + '"' + (S.k === k ? ' selected' : '') + '>' + v[1] +
                    ' ' + v[0] + ' (' + (cnt[k] || 0) + ')</option>').join('');
                $('#kico').textContent = S.k ? KAT[S.k][1] : '🍽️';
                $('#active').innerHTML = [S.q && ['q', '“' + esc(S.q) + '”'], S.k && ['k', KAT[S.k][1] + ' ' + KAT[S.k][
                    0
                ]], S.pos && ['pos', '📍 Lokasi aktif']].filter(Boolean).map(([k, t]) =>
                    '<a class="pill" href="#" data-x="' + k + '">' + t +
                    ' <i aria-hidden="true">✕</i><span class="sr-only">hapus</span></a>').join('');
                $('#cnt').innerHTML = '<b>' + l.length + '</b> deal tersedia' + (S.q ? ' untuk “' + esc(S.q) + '”' :
                    '') + (S.k ? ' di kategori ' + KAT[S.k][0] : '');
                $('#grid').innerHTML = l.slice((S.page - 1) * PER, S.page * PER).map((p, ix) => {
                    const i = P.indexOf(p),
                        km = S.pos ? dist(p.m).toFixed(1).replace('.', ',') + ' km' : '';
                    return '<article class="k-card" style="--i:' + ix + '"><div class="k-card__img">' + (p
                            .foto ? '<img src="' + p.foto + '" alt="' + esc(p.n) + '">' :
                            '<span class="k-emoji" aria-hidden="true">' + (KAT[p.k] ? KAT[p.k][1] : '🍱') +
                            '</span>') + '<span class="tag k-badge">-' + p.pct + '%</span>' + (km ?
                            '<span class="k-dist">📍 ' + km + '</span>' : '') +
                        '<div class="k-meter" aria-hidden="true"><i></i></div></div><div class="k-card__body"><small class="k-kat">' +
                        (KAT[p.k] ? KAT[p.k][0] : 'Surplus') + '</small><h2>' + esc(p.n) +
                        '</h2><p class="k-mitra">' + esc(p.m[0]) + '</p><p class="k-pick">🏪 ' + esc(p.j) +
                        '</p><div class="k-price"><s>' + rp(p.a) + '</s><b>' + rp(p.d) +
                        '</b><span class="k-save">Hemat ' + rp(p.a - p.d) +
                        '</span></div><div class="k-foot"><span class="k-timer" data-e="' + p.end +
                        '">--</span><span class="k-stok' + (p.s <= 3 ? ' low' : '') + '">Sisa ' + p.s +
                        ' porsi</span></div><button type="button" class="btn g k-detail" data-i="' + i +
                        '">Lihat detail</button></div></article>'
                }).join('');
                $('#empty').hidden = l.length > 0;
                $('#pager').innerHTML = pages > 1 ? '<button class="pg' + (S.page === 1 ? ' off' : '') + '" data-p="' +
                    (S.page - 1) + '" aria-label="Halaman sebelumnya">‹</button>' + Array.from({
                            length: pages
                        }, (_, i) => '<button class="pg' + (S.page === i + 1 ? ' on' : '') + '" data-p="' + (i + 1) +
                        '"' + (S.page === i + 1 ? ' aria-current="page"' : '') + '>' + (i + 1) + '</button>').join('') +
                    '<button class="pg' + (S.page === pages ? ' off' : '') + '" data-p="' + (S.page + 1) +
                    '" aria-label="Halaman berikutnya">›</button>' : '';
                tick();
            }

            function tick() {
                document.querySelectorAll('.k-timer[data-e]').forEach(el => {
                    const s = secs(+el.dataset.e);
                    el.textContent = s > 0 ? fmt(s) : 'Berakhir';
                    el.classList.toggle('urgent', s > 0 && s < 1800);
                    const bar = el.closest('.k-card')?.querySelector('.k-meter i');
                    if (bar) bar.style.width = Math.min(100, s / 144) + '%';
                    if (s <= 0) el.closest('.k-card')?.classList.add('is-end')
                })
            }
            setInterval(tick, 1000);
            $('#filter').onsubmit = e => {
                e.preventDefault();
                S.q = $('#q').value.trim();
                S.page = 1;
                render()
            };
            $('#urut').onchange = e => {
                S.u = e.target.value;
                S.page = 1;
                render()
            };
            $('#lok').onclick = () => {
                $('#st').textContent = 'Mencari lokasimu…';
                setTimeout(() => {
                    S.pos = true;
                    S.u = 'terdekat';
                    $('#urut option[value=terdekat]').disabled = false;
                    $('#urut').value = 'terdekat';
                    $('#st').textContent = 'Menampilkan makanan terdekat di Pekanbaru.';
                    S.page = 1;
                    render()
                }, 600)
            };
            $('#kat').onchange = e => {
                S.k = e.target.value;
                S.page = 1;
                render()
            };
            $('#active').onclick = e => {
                const a = e.target.closest('[data-x]');
                if (!a) return;
                e.preventDefault();
                const x = a.dataset.x;
                if (x === 'q') {
                    S.q = '';
                    $('#q').value = ''
                }
                if (x === 'k') S.k = '';
                if (x === 'pos') {
                    S.pos = false;
                    if (S.u === 'terdekat') {
                        S.u = 'berakhir';
                        $('#urut').value = 'berakhir'
                    }
                    $('#urut option[value=terdekat]').disabled = true;
                    $('#st').textContent = ''
                }
                S.page = 1;
                render()
            };
            $('#pager').onclick = e => {
                const b = e.target.closest('[data-p]');
                if (!b || b.classList.contains('off')) return;
                S.page = +b.dataset.p;
                render();
                scrollTo({
                    top: 0,
                    behavior: 'smooth'
                })
            };
            $('#reset').onclick = () => {
                S.q = '';
                S.k = '';
                $('#q').value = '';
                render()
            };
            const dlg = $('#detail');
            $('#grid').onclick = e => {
                const b = e.target.closest('.k-detail');
                if (!b) return;
                const p = P[+b.dataset.i],
                    set = (i, v) => $('#d-' + i).textContent = v;
                set('nama', p.n);
                set('mitra', p.m[0]);
                set('alamat', p.m[1] + ', Pekanbaru');
                set('jemput', p.j);
                set('jarak', S.pos ? dist(p.m).toFixed(1).replace('.', ',') + ' km' : 'Aktifkan “Dekat saya”');
                set('stok', p.s + ' porsi');
                set('asli', rp(p.a));
                set('diskon', rp(p.d));
                set('persen', '-' + p.pct + '%');
                const t = $('#d-timer');
                t.dataset.e = p.end;
                const pid = $('#d-product-id');
                if (pid && p.id) {
                    pid.value = p.id;
                }
                tick();
                dlg.showModal()
            };
            dlg.onclick = e => {
                if (e.target === dlg) dlg.close()
            };
            render();
        })();
    </script>
</body>

</html>
