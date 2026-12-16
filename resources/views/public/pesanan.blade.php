<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Pesanan Saya | BiteSavr</title>
<link rel="icon" type="image/png" href="{{ asset('images/bitesavr-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=Inter:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/pages/pesanan.css', 'resources/js/app.js'])
</head>
<body>

<a class="bs-skip-link" href="#main">Lewati ke konten utama</a>
<main class="wrap" id="main">
    <header class="nav">
        <a href="{{ route('home') }}" class="logo bs-brand-lockup"><img class="bs-brand-mark" src="{{ asset('images/bitesavr-mark.png') }}" alt=""><span>Bite<b>Savr</b></span></a>
        <div class="links">
            <a href="{{ route('katalog') }}" class="btn ghost">Katalog</a>
            <x-notification-bell />
            <span style="font-size:14px;color:var(--mu)">Halo, <b>{{ auth()->user()->display_name }}</b></span>
            <form method="POST" action="{{ route('logout') }}" style="display:inline">
                @csrf
                <x-button type="submit" variant="secondary">Keluar</x-button>
            </form>
        </div>
    </header>

    <nav class="bs-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Pesanan Saya</span>
    </nav>
    <x-page-feedback />

    <h1 style="font:800 28px Poppins;margin-bottom:6px">Pesanan Saya</h1>
    <p style="color:var(--mu);margin-bottom:24px">Daftar pesanan, pembayaran, dan status pengambilan Anda.</p>

    <form method="GET" action="{{ route('pesanan.index') }}" class="order-filter">
        <label for="status">Filter status</label>
        <select id="status" name="status">
            <option value="all" @selected($status === 'all')>Semua pesanan</option>
            <option value="menunggu_pembayaran" @selected($status === 'menunggu_pembayaran')>Menunggu pembayaran</option>
            <option value="siap_diambil" @selected($status === 'siap_diambil')>Siap diambil</option>
            <option value="sudah_diambil" @selected($status === 'sudah_diambil')>Sudah diambil</option>
            <option value="hangus" @selected($status === 'hangus')>Hangus</option>
            <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
        </select>
        <x-button type="submit" variant="secondary">Terapkan</x-button>
    </form>

    @forelse($transactions as $t)
    @php
        $isCanceled = in_array($t->status_bayar, ['failed', 'expired'], true)
            || in_array($t->status_pengambilan, ['batal', 'hangus'], true);
        $statusVariant = match (true) {
            $isCanceled => 'danger',
            $t->status_pengambilan === 'sudah_diambil' => 'success',
            $t->status_bayar === 'paid' => 'info',
            default => 'warning',
        };
    @endphp
    <x-card class="card">
        <div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                <code style="font-weight:700;font-size:13px">{{ $t->kode_transaksi }}</code>
                <x-badge :variant="$statusVariant">{{ $t->status_bayar === 'paid' ? $t->status_pengambilan_label : $t->status_bayar_label }}</x-badge>
            </div>
            <h2 style="font:700 18px Poppins;margin-bottom:4px">{{ $t->product?->nama_produk }}</h2>
            <p style="color:var(--mu);font-size:14px">
                Mitra: <b>{{ $t->product?->mitraProfile?->nama_usaha }}</b> · {{ $t->jumlah }} porsi
            </p>
            <p style="font-size:13px;color:var(--mu);margin-top:4px">
                📍 Ambil di: {{ $t->product?->titik_penjemputan }} ({{ $t->product?->mitraProfile?->alamat }})
            </p>
            <p style="font-size:12px;color:var(--o-ink);margin-top:2px">
                Batas waktu: {{ $t->product?->batas_waktu_konsumsi?->translatedFormat('d M Y, H:i') }}
            </p>
            @if ($t->status_bayar === 'paid' && $t->status_pengambilan === 'belum_diambil' && $t->product?->batas_waktu_konsumsi)
                <p class="pickup-countdown" data-pickup-countdown="{{ $t->product->batas_waktu_konsumsi->timestamp }}" role="status"></p>
            @endif
            <ol class="bs-timeline" aria-label="Tahapan pesanan {{ $t->kode_transaksi }}">
                <li data-state="complete"><span class="bs-timeline__marker" aria-hidden="true">✓</span>Pesanan dibuat</li>
                <li data-state="{{ $isCanceled ? 'cancelled' : ($t->status_bayar === 'paid' ? 'complete' : 'current') }}"
                    @if (!$isCanceled && $t->status_bayar === 'pending') aria-current="step" @endif>
                    <span class="bs-timeline__marker" aria-hidden="true">{{ $isCanceled ? '!' : ($t->status_bayar === 'paid' ? '✓' : '2') }}</span>
                    Pembayaran: {{ $t->status_bayar_label }}
                </li>
                <li data-state="{{ $isCanceled ? 'cancelled' : ($t->status_pengambilan === 'sudah_diambil' ? 'complete' : ($t->status_bayar === 'paid' ? 'current' : 'waiting')) }}"
                    @if (!$isCanceled && $t->status_bayar === 'paid' && $t->status_pengambilan !== 'sudah_diambil') aria-current="step" @endif>
                    <span class="bs-timeline__marker" aria-hidden="true">{{ $isCanceled ? '—' : ($t->status_pengambilan === 'sudah_diambil' ? '✓' : '3') }}</span>
                    Pengambilan: {{ $isCanceled ? 'Tidak dilanjutkan' : $t->status_pengambilan_label }}
                </li>
            </ol>
        </div>

        <div style="text-align:right">
            <div style="font:700 20px Poppins;color:var(--gd);margin-bottom:10px">
                Rp{{ number_format($t->total_harga, 0, ',', '.') }}
            </div>
            @if($t->status_bayar === 'pending')
                <x-button href="{{ route('pesanan.pembayaran', $t->kode_transaksi) }}">Bayar sekarang</x-button>
                <form method="POST" action="{{ route('pesanan.batalkan', $t->kode_transaksi) }}" style="margin-top:8px"
                    onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
                    @csrf
                    <x-button type="submit" variant="secondary" loading-text="Membatalkan…">Batalkan pesanan</x-button>
                </form>
            @elseif($t->status_bayar === 'paid' && $t->status_pengambilan !== 'hangus')
                <x-button href="{{ route('pesanan.show', $t->kode_transaksi) }}">Tampilkan QR</x-button>
            @endif
        </div>
    </x-card>
    @empty
    <x-card class="empty" role="status">
        <div style="font-size:52px;margin-bottom:12px">🍽️</div>
        <h2 style="font:700 20px Poppins;margin-bottom:8px">{{ $status === 'all' ? 'Belum Ada Pesanan' : 'Tidak Ada Pesanan di Status Ini' }}</h2>
        <p style="color:var(--mu);margin-bottom:20px">{{ $status === 'all' ? 'Anda belum menyelamatkan makanan surplus hari ini. Yuk lihat deal hemat terdekat!' : 'Coba pilih status lain untuk melihat riwayat pesanan.' }}</p>
        <a href="{{ $status === 'all' ? route('katalog') : route('pesanan.index') }}" class="btn">{{ $status === 'all' ? 'Lihat Katalog Makanan Surplus' : 'Tampilkan Semua Pesanan' }}</a>
    </x-card>
    @endforelse

    <div style="margin-top:20px">{{ $transactions->links() }}</div>
</main>

</body>
</html>
