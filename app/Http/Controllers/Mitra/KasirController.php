<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    /**
     * Tampilkan scanner dan form kode manual sebagai satu halaman kasir.
     */
    public function index()
    {
        return view('mitra.kasir', ['transaction' => null]);
    }

    /**
     * Verifikasi kode transaksi tanpa mengubah status transaksi.
     */
    public function verifikasi(Request $request)
    {
        $data = $request->validate([
            'kode_transaksi' => ['required', 'string', 'max:100'],
        ]);
        $mitraId = Auth::user()->mitraProfile()->value('id') ?? abort(403);
        $transaction = Transaction::with(['user', 'product'])
            ->where('kode_transaksi', $data['kode_transaksi'])
            ->first();

        return view('mitra.kasir', [
            'result' => $this->statusTransaksi($transaction, $mitraId),
            'transaction' => $transaction,
        ]);
    }

    /**
     * Konfirmasi pengambilan secara atomik agar dua scan bersamaan tidak
     * menimpa waktu atau mengubah status yang sudah diselesaikan.
     */
    public function konfirmasi(Request $request)
    {
        $data = $request->validate([
            'kode_transaksi' => ['required', 'string', 'max:100'],
        ]);
        $mitraId = Auth::user()->mitraProfile()->value('id') ?? abort(403);

        [$result, $transaction] = DB::transaction(function () use ($data, $mitraId) {
            $transaction = Transaction::with(['user', 'product'])
                ->where('kode_transaksi', $data['kode_transaksi'])
                ->lockForUpdate()
                ->first();
            $result = $this->statusTransaksi($transaction, $mitraId);

            if ($result !== 'valid') {
                return [$result, $transaction];
            }

            $transaction->update([
                'status_pengambilan' => 'sudah_diambil',
                'diambil_pada' => now(),
            ]);

            return ['confirmed', $transaction->fresh(['user', 'product'])];
        });

        return view('mitra.kasir', compact('result', 'transaction'));
    }

    /**
     * Tentukan hasil verifikasi dengan urutan kepemilikan, pembayaran, lalu status.
     */
    private function statusTransaksi(?Transaction $transaction, int $mitraId): string
    {
        if (! $transaction) {
            return 'not_found';
        }

        if ($transaction->product->mitra_profile_id !== $mitraId) {
            return 'foreign';
        }

        if ($transaction->status_bayar !== 'paid') {
            return 'unpaid';
        }

        return match ($transaction->status_pengambilan) {
            'belum_diambil' => 'valid',
            'sudah_diambil' => 'taken',
            default => 'unavailable',
        };
    }
}
