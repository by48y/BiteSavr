<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Pembayaran #{{ $transaction->kode_transaksi }} | BiteSavr</title>
<link rel="icon" type="image/png" href="{{ asset('images/bitesavr-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/pages/pembayaran.css', 'resources/js/app.js'])
</head>
<body>
<a class="bs-skip-link" href="#main">Lewati ke konten utama</a>
<main class="wrap" id="main">
    <a href="{{ route('home') }}" class="logo bs-brand-lockup"><img class="bs-brand-mark" src="{{ asset('images/bitesavr-mark.png') }}" alt=""><span>Bite<b>Savr</b></span></a>
    <nav class="bs-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('pesanan.index') }}">Pesanan Saya</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Pembayaran</span>
    </nav>
    <x-page-feedback />
    <section class="card">
        <h1>Selesaikan Pembayaran</h1>
        <p class="muted" style="margin-top:4px">Pesanan {{ $transaction->kode_transaksi }} · {{ $transaction->product->nama_produk }} × {{ $transaction->jumlah }}</p>
        <p style="margin-top:14px;font:700 24px Poppins;color:var(--g)">Rp{{ number_format($transaction->total_harga, 0, ',', '.') }}</p>
        <p class="muted">Bayar sebelum {{ $transaction->batas_bayar?->translatedFormat('d M Y, H:i') }} WIB. Stok dikembalikan jika pembayaran dibatalkan atau kedaluwarsa.</p>

        <form method="POST" action="{{ route('pesanan.bayar', $transaction->kode_transaksi) }}">
            @csrf
            <fieldset style="border:0;margin-top:22px">
                <legend style="font-weight:700">Pilih metode pembayaran</legend>
                <label class="method"><input type="radio" name="metode_pembayaran" value="qris" required @checked(old('metode_pembayaran') === 'qris')><span><b>QRIS</b><br><span class="muted">Pembayaran simulasi melalui QRIS</span></span></label>
                <label class="method"><input type="radio" name="metode_pembayaran" value="transfer" required @checked(old('metode_pembayaran') === 'transfer')><span><b>Transfer Bank</b><br><span class="muted">Pembayaran simulasi melalui transfer</span></span></label>
                <label class="method"><input type="radio" name="metode_pembayaran" value="ewallet" required @checked(old('metode_pembayaran') === 'ewallet')><span><b>E-wallet</b><br><span class="muted">Pembayaran simulasi melalui dompet digital</span></span></label>
            </fieldset>
            <x-button type="submit" class="btn" loading-text="Memproses pembayaran…">Simulasikan Bayar</x-button>
        </form>

        <form method="POST" action="{{ route('pesanan.batalkan', $transaction->kode_transaksi) }}"
            onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
            @csrf
            <x-button type="submit" variant="secondary" class="cancel" loading-text="Membatalkan…">Batalkan pesanan</x-button>
        </form>
    </section>
</main>
</body>
</html>
