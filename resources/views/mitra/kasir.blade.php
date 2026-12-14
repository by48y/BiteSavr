@extends('layouts.mitra')
@section('title', 'Kasir | Mitra BiteSavr')
@section('content')

<div class="ph">
    <div><h1>Kasir</h1><p>Pindai QR atau masukkan kode transaksi untuk memverifikasi pengambilan.</p></div>
</div>

<div class="g g12">
    <section class="card">
        <h2>Pindai QR Transaksi</h2>
        <div id="qr-reader" style="width:100%;max-width:440px;margin:0 auto 14px"></div>
        <button id="start-scanner" type="button" class="btn pri">Mulai Scanner Kamera</button>
        <p id="scanner-message" role="status" style="margin-top:12px;color:var(--muted);font-size:13px">
            Izinkan akses kamera untuk memindai QR. Jika kamera tidak tersedia, gunakan kode manual.
        </p>
    </section>

    <section class="card">
        <h2>Masukkan Kode Manual</h2>
        <form id="verify-form" method="POST" action="{{ route('mitra.kasir.verifikasi') }}">
            @csrf
            <label for="kode_transaksi" style="display:block;margin-bottom:8px;font-size:13px;font-weight:600">Kode transaksi</label>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <input id="kode_transaksi" name="kode_transaksi" type="text" required maxlength="100"
                    value="{{ old('kode_transaksi', $transaction?->kode_transaksi ?? '') }}"
                    placeholder="Contoh: BS-20261213-ABC123" autocomplete="off"
                    style="flex:1;min-width:190px;padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--tx);font-size:14px">
                <button type="submit" class="btn pri">Verifikasi</button>
            </div>
        </form>
    </section>
</div>

@if(isset($result))
    @php
        $labels = [
            'valid' => 'VALID — transaksi siap diambil.',
            'confirmed' => 'PENGAMBILAN DIKONFIRMASI.',
            'taken' => 'SUDAH DIAMBIL.',
            'foreign' => 'BUKAN MILIK MITRA INI.',
            'not_found' => 'TIDAK DITEMUKAN.',
            'unpaid' => 'BELUM DIBAYAR — transaksi tidak dapat diambil.',
            'unavailable' => 'TIDAK DAPAT DIAMBIL — status transaksi tidak valid.',
        ];
        $success = in_array($result, ['valid', 'confirmed'], true);
    @endphp
    <section class="card" role="{{ $success ? 'status' : 'alert' }}"
        style="margin-top:18px;border-left:4px solid {{ $success ? '#2E9E5B' : '#FF8A1F' }}">
        <h2>{{ $labels[$result] }}</h2>

        @if(in_array($result, ['valid', 'confirmed', 'taken'], true) && $transaction)
            <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:0 0 16px">
                <div><dt style="color:var(--muted);font-size:12px">Pembeli</dt><dd style="font-weight:600">{{ $transaction->user?->display_name ?? '-' }}</dd></div>
                <div><dt style="color:var(--muted);font-size:12px">Produk</dt><dd style="font-weight:600">{{ $transaction->product->nama_produk }}</dd></div>
                <div><dt style="color:var(--muted);font-size:12px">Jumlah</dt><dd style="font-weight:600">{{ $transaction->jumlah }}</dd></div>
                @if($transaction->diambil_pada)
                    <div><dt style="color:var(--muted);font-size:12px">Waktu diambil</dt><dd style="font-weight:600">{{ $transaction->diambil_pada->format('d M Y, H:i') }}</dd></div>
                @endif
            </dl>
        @endif

        @if($result === 'valid' && $transaction)
            <form method="POST" action="{{ route('mitra.kasir.konfirmasi') }}">
                @csrf
                <input type="hidden" name="kode_transaksi" value="{{ $transaction->kode_transaksi }}">
                <button type="submit" class="btn pri">Konfirmasi Pengambilan</button>
            </form>
        @endif
    </section>
@endif

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
@vite('resources/js/pages/kasir.js')
@endsection
