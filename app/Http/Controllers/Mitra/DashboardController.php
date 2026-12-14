<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $mitra = Auth::user()->mitraProfile()->first();

        if (!$mitra) {
            abort(403, 'Akun Anda belum terhubung ke profil mitra.');
        }

        $stats = Cache::remember("dashboard.mitra.{$mitra->id}.stats", 60, function () use ($mitra) {
            $today = today();

            return (array) DB::table('products as p')
                ->leftJoin('transactions as t', 't.product_id', '=', 'p.id')
                ->where('p.mitra_profile_id', $mitra->id)
                ->selectRaw('COUNT(DISTINCT p.id) as total_produk')
                ->selectRaw('COUNT(DISTINCT CASE WHEN p.status = ? THEN p.id END) as produk_tersedia', ['tersedia'])
                ->selectRaw('COUNT(t.id) as total_transaksi')
                ->selectRaw('COUNT(CASE WHEN t.created_at >= ? AND t.created_at < ? THEN t.id END) as transaksi_hari_ini', [
                    $today->copy()->startOfDay(),
                    $today->copy()->addDay()->startOfDay(),
                ])
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN t.status_bayar = ? AND t.created_at >= ? AND t.created_at < ? THEN t.total_harga ELSE 0 END), 0) as pendapatan_hari_ini',
                    ['paid', $today->copy()->startOfDay(), $today->copy()->addDay()->startOfDay()]
                )
                ->selectRaw('COALESCE(SUM(CASE WHEN t.status_bayar = ? THEN t.total_harga ELSE 0 END), 0) as total_pendapatan', ['paid'])
                ->first();
        });

        $recentTransactions = Transaction::query()
            ->select(['id', 'user_id', 'product_id', 'kode_transaksi', 'total_harga', 'status_bayar', 'status_pengambilan', 'created_at'])
            ->with(['user:id,nama', 'product:id,nama_produk'])
            ->whereHas('product', fn($q) => $q->where('mitra_profile_id', $mitra->id))
            ->latest()
            ->limit(8)
            ->get();

        $products = $mitra->products()
            ->select(['id', 'nama_produk', 'stok', 'harga_asli', 'harga_diskon', 'status', 'created_at'])
            ->latest()
            ->limit(5)
            ->get();

        return view('mitra.dashboard', compact('mitra', 'stats', 'recentTransactions', 'products'));
    }
}
