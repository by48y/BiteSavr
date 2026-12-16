<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Struk Pengambilan #{{ $transaction->kode_transaksi }} | BiteSavr</title>
<link rel="icon" type="image/png" href="{{ asset('images/bitesavr-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=Inter:wght@400;600;700&family=Space+Mono:wght@700&display=swap" rel="stylesheet">
    @vite(['resources/css/pages/struk.css', 'resources/js/app.js'])
</head>
<body>

<a class="bs-skip-link" href="#main">Lewati ke struk</a>
<main class="receipt-page" id="main">
<nav class="bs-breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('pesanan.index') }}">Pesanan Saya</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Struk</span>
</nav>
<x-page-feedback />
<x-card class="struk">
    <div class="struk-top">
        <div class="logo bs-brand-lockup"><img class="bs-brand-mark" src="{{ asset('images/bitesavr-mark.png') }}" alt=""><span>Bite<b>Savr</b></span></div>
        <h1 class="struk-title">Struk Pengambilan Makanan Surplus</h1>
        @if($transaction->status_pengambilan === 'sudah_diambil')
            <x-badge class="badge-status" variant="success">✓ Sudah Diambil</x-badge>
        @else
            <x-badge class="badge-status" variant="warning">⏱ Menunggu Pengambilan</x-badge>
        @endif
    </div>

    <div class="struk-body">
        <div class="qr-wrap">
            <div class="qr-box" role="img" aria-label="QR transaksi {{ $transaction->kode_transaksi }}">
                {!! $qrCode !!}
            </div>
            <div class="code-tx">{{ $transaction->kode_transaksi }}</div>
            <small style="color:var(--mu);font-size:12px">Tunjukkan kode atau QR ini ke kasir</small>
        </div>

        <dl class="dl-info">
            <div class="dl-row">
                <dt>Menu Surplus</dt>
                <dd>{{ $transaction->product?->nama_produk }} ({{ $transaction->jumlah }}x)</dd>
            </div>
            <div class="dl-row">
                <dt>Mitra Penjual</dt>
                <dd>{{ $transaction->product?->mitraProfile?->nama_usaha }}</dd>
            </div>
            <div class="dl-row">
                <dt>Titik Penjemputan</dt>
                <dd>{{ $transaction->product?->titik_penjemputan }}</dd>
            </div>
            <div class="dl-row">
                <dt>Alamat Lengkap</dt>
                <dd style="font-size:13px">{{ $transaction->product?->mitraProfile?->alamat }}</dd>
            </div>
            <div class="dl-row">
                <dt>Batas Waktu Ambil</dt>
                <dd style="color:#d4380d">{{ $transaction->product?->batas_waktu_konsumsi?->translatedFormat('d M Y, H:i') }} WIB</dd>
            </div>
            <div class="dl-row" style="border-bottom:0">
                <dt>Total Pembayaran</dt>
                <dd style="color:var(--gd);font-size:17px;font-family:Poppins">Rp{{ number_format($transaction->total_harga, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <div class="instruksi">
            💡 <b>Tips Penjemputan:</b> Datang langsung ke lokasi kasir sebelum batas waktu habis dan perlihatkan struk ini.
        </div>

        <div class="btn-act">
            <x-button type="button" variant="secondary" data-print>Cetak / Simpan PDF</x-button>
            <x-button href="{{ route('pesanan.index') }}" variant="secondary">Pesanan Saya</x-button>
            <x-button href="{{ route('katalog') }}">Deal Lainnya</x-button>
        </div>
    </div>
</x-card>
</main>

</body>
</html>
