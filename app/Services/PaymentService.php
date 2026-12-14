<?php

namespace App\Services;

use App\Models\MitraProfile;
use App\Models\Product;
use App\Models\Transaction;
use App\Notifications\OrderNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Buat pesanan pending, kunci stok, lalu ulangi hanya jika kode transaksi bentrok.
     */
    public function createPendingOrder(int $userId, int $productId, int $jumlah, ?string $catatan): Transaction
    {
        for ($attempt = 1; ; $attempt++) {
            $kodeTransaksi = 'BS-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            $mitraProfileId = null;

            try {
                $transaction = DB::transaction(function () use ($userId, $productId, $jumlah, $catatan, $kodeTransaksi, &$mitraProfileId) {
                    // Scope aktif dijalankan pada baris terkunci untuk memvalidasi status, stok, dan tenggat.
                    $product = Product::aktif()->lockForUpdate()->find($productId);

                    if (! $product) {
                        throw ValidationException::withMessages([
                            'product_id' => 'Produk sudah habis, tidak aktif, atau melewati batas waktu konsumsi.',
                        ]);
                    }

                    $mitra = MitraProfile::query()
                        ->lockForUpdate()
                        ->find($product->mitra_profile_id);

                    if (! $mitra || $mitra->status_verifikasi !== 'verified') {
                        throw ValidationException::withMessages([
                            'product_id' => 'Mitra produk ini belum terverifikasi.',
                        ]);
                    }

                    if ($jumlah > $product->stok) {
                        throw ValidationException::withMessages([
                            'jumlah' => 'Stok tidak mencukupi untuk jumlah yang diminta.',
                        ]);
                    }

                    $mitraProfileId = $product->mitra_profile_id;

                    // Kondisi stok pada UPDATE tetap mencegah stok minus di database tanpa row lock.
                    $stokDikurangi = Product::query()
                        ->whereKey($product->id)
                        ->where('stok', '>=', $jumlah)
                        ->decrement('stok', $jumlah);

                    if ($stokDikurangi !== 1) {
                        throw ValidationException::withMessages([
                            'jumlah' => 'Stok tidak mencukupi untuk jumlah yang diminta.',
                        ]);
                    }

                    $product->refresh();
                    if ($product->stok <= 0) {
                        $product->update(['status' => 'habis']);
                    }

                    $transaction = Transaction::create([
                        'user_id' => $userId,
                        'product_id' => $product->id,
                        'jumlah' => $jumlah,
                        'total_harga' => $product->harga_diskon * $jumlah,
                        'status_bayar' => 'pending',
                        'kode_transaksi' => $kodeTransaksi,
                        'status_pengambilan' => 'belum_diambil',
                        'batas_bayar' => now()->addMinutes(10),
                        'catatan' => $catatan,
                    ]);

                    foreach ($mitra->users()->get() as $seller) {
                        $seller->notify(new OrderNotification(
                            'order_received',
                            'Pesanan baru',
                            "{$product->nama_produk} — {$jumlah} porsi. Kode: {$kodeTransaksi}",
                        ));
                    }

                    return $transaction;
                }, 3);

                $this->invalidateDashboardStats((int) $mitraProfileId);

                return $transaction;
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= 3) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * Simulasikan pembayaran; titik ini dapat diganti integrasi gateway tanpa mengubah checkout.
     */
    public function simulatePayment(int $userId, string $kodeTransaksi, string $metode): string
    {
        $mitraProfileId = null;
        $result = DB::transaction(function () use ($userId, $kodeTransaksi, $metode, &$mitraProfileId) {
            $transaction = Transaction::query()
                ->where('user_id', $userId)
                ->where('kode_transaksi', $kodeTransaksi)
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                return 'not_found';
            }

            if ($transaction->status_bayar === 'paid') {
                return 'already_paid';
            }

            if ($transaction->status_bayar !== 'pending' || $transaction->status_pengambilan !== 'belum_diambil') {
                return 'unavailable';
            }

            if ($transaction->batas_bayar && $transaction->batas_bayar->lessThanOrEqualTo(now())) {
                $this->expire($transaction);

                return 'expired';
            }

            // ponytail: simulasi lokal; ganti bagian ini dengan pembuatan sesi Midtrans Snap saat diminta.
            $product = Product::query()->findOrFail($transaction->product_id);
            $mitraProfileId = $product->mitra_profile_id;
            $transaction->update([
                'status_bayar' => 'paid',
                'metode_pembayaran' => $metode,
            ]);
            $transaction->user()->firstOrFail()->notify(new OrderNotification(
                'ready_for_pickup',
                'Pesanan siap diambil',
                "{$product->nama_produk} siap diambil di kasir mitra. Kode: {$kodeTransaksi}",
            ));

            return 'paid';
        }, 3);

        if ($result === 'paid' && $mitraProfileId !== null) {
            $this->invalidateDashboardStats((int) $mitraProfileId);
        }

        return $result;
    }

    /**
     * Batalkan pembayaran yang belum lunas dan pulihkan stok satu kali.
     */
    public function cancelPendingOrder(int $userId, string $kodeTransaksi): string
    {
        return DB::transaction(function () use ($userId, $kodeTransaksi) {
            $transaction = Transaction::query()
                ->where('user_id', $userId)
                ->where('kode_transaksi', $kodeTransaksi)
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                return 'not_found';
            }

            if ($transaction->status_bayar !== 'pending' || $transaction->status_pengambilan !== 'belum_diambil') {
                return 'unavailable';
            }

            if ($transaction->batas_bayar && $transaction->batas_bayar->lessThanOrEqualTo(now())) {
                $this->expire($transaction);

                return 'expired';
            }

            $this->batalkan($transaction);

            return 'cancelled';
        }, 3);
    }

    /**
     * Kedaluwarsakan transaksi jatuh tempo; parameter user bersifat opsional untuk pemanggilan scheduler.
     */
    public function expirePendingTransactions(?int $userId = null): int
    {
        $query = Transaction::query()
            ->where('status_bayar', 'pending')
            ->whereNotNull('batas_bayar')
            ->where('batas_bayar', '<=', now())
            ->orderBy('id');

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $jumlahKedaluwarsa = 0;
        $query->chunkById(100, function ($transactions) use (&$jumlahKedaluwarsa) {
            foreach ($transactions as $candidate) {
                $berhasil = DB::transaction(function () use ($candidate) {
                    $transaction = Transaction::query()
                        ->lockForUpdate()
                        ->find($candidate->id);

                    if (! $transaction
                        || $transaction->status_bayar !== 'pending'
                        || ! $transaction->batas_bayar
                        || $transaction->batas_bayar->isFuture()) {
                        return false;
                    }

                    $this->expire($transaction);

                    return true;
                }, 3);

                $jumlahKedaluwarsa += (int) $berhasil;
            }
        });

        return $jumlahKedaluwarsa;
    }

    /**
     * Tandai pembayaran kedaluwarsa lalu kembalikan stok dalam transaksi yang sama.
     */
    private function expire(Transaction $transaction): void
    {
        $transaction->update([
            'status_bayar' => 'expired',
            'status_pengambilan' => 'batal',
        ]);
        $this->pulihkanStok($transaction);
    }

    /**
     * Tandai pesanan dibatalkan dan pulihkan stok secara atomik.
     */
    private function batalkan(Transaction $transaction): void
    {
        $transaction->update([
            'status_bayar' => 'failed',
            'status_pengambilan' => 'batal',
        ]);
        $this->pulihkanStok($transaction);
    }

    /**
     * Kunci produk saat stok dikembalikan agar tidak bertabrakan dengan checkout baru.
     */
    private function pulihkanStok(Transaction $transaction): void
    {
        $product = Product::query()->lockForUpdate()->findOrFail($transaction->product_id);
        $product->increment('stok', $transaction->jumlah);
        $product->refresh();

        if ($product->status === 'habis') {
            $product->update([
                'status' => $product->batas_waktu_konsumsi->lessThanOrEqualTo(now()) ? 'kadaluarsa' : 'tersedia',
            ]);
        }
    }

    /**
     * Hapus ringkasan yang bergantung pada transaksi setelah perubahan berhasil commit.
     */
    private function invalidateDashboardStats(int $mitraProfileId): void
    {
        Cache::forget('dashboard.home.stats');
        Cache::forget('dashboard.admin.stats');
        Cache::forget("dashboard.mitra.{$mitraProfileId}.stats");
    }
}
