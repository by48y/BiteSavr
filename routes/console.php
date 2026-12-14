<?php

use App\Models\Product;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Proses stok kedaluwarsa dan pembayaran tertunda dalam satu transaksi database.
Artisan::command('bitesavr:expire', function (PaymentService $payments) {
    [$jumlahTransaksi, $jumlahProduk, $jumlahHangus] = DB::transaction(function () use ($payments) {
        $jumlahTransaksi = $payments->expirePendingTransactions();
        $jumlahProduk = Product::query()
            ->where('status', 'tersedia')
            ->where('batas_waktu_konsumsi', '<', now())
            ->update(['status' => 'kadaluarsa']);
        $jumlahHangus = Transaction::query()
            ->where('status_bayar', 'paid')
            ->where('status_pengambilan', 'belum_diambil')
            ->whereHas('product', fn ($query) => $query->where('batas_waktu_konsumsi', '<', now()))
            ->update(['status_pengambilan' => 'hangus']);

        return [$jumlahTransaksi, $jumlahProduk, $jumlahHangus];
    }, 3);

    Log::info('bitesavr:expire selesai', [
        'transaksi_expired' => $jumlahTransaksi,
        'produk_kadaluarsa' => $jumlahProduk,
        'pesanan_hangus' => $jumlahHangus,
    ]);

    $this->info("BiteSavr: {$jumlahProduk} produk kadaluarsa, {$jumlahTransaksi} transaksi expired, {$jumlahHangus} pesanan hangus.");
})->purpose('Kedaluwarsakan produk dan pembayaran pending');

// Pemeriksaan berkala memastikan status database diperbarui maksimal satu menit.
Schedule::command('bitesavr:expire')->everyMinute();
