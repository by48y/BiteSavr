<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MitraProfile;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $endDate = Carbon::parse($filters['end_date'] ?? today())->endOfDay();
        $startDate = Carbon::parse($filters['start_date'] ?? $endDate->copy()->subDays(6)->toDateString())->startOfDay();

        if ($startDate->diffInDays($endDate) > 365) {
            throw ValidationException::withMessages([
                'end_date' => 'Rentang grafik maksimal 366 hari.',
            ]);
        }

        $stats = Cache::remember('dashboard.admin.stats', 60, function () {
            $today = today();

            return (array) DB::table('transactions as t')
                ->selectRaw('COUNT(t.id) as total_transaksi')
                ->selectRaw('COUNT(CASE WHEN t.created_at >= ? AND t.created_at < ? THEN 1 END) as transaksi_hari_ini', [
                    $today->copy()->startOfDay(),
                    $today->copy()->addDay()->startOfDay(),
                ])
                ->selectRaw('COALESCE(SUM(CASE WHEN t.status_bayar = ? THEN t.total_harga ELSE 0 END), 0) as total_pendapatan', ['paid'])
                ->selectSub(DB::table('mitra_profiles')->selectRaw('COUNT(*)'), 'total_mitra')
                ->selectSub(DB::table('mitra_profiles')->where('status_verifikasi', 'verified')->selectRaw('COUNT(*)'), 'mitra_verified')
                ->selectSub(DB::table('products')->where('status', 'tersedia')->selectRaw('COUNT(*)'), 'total_produk')
                ->selectSub(DB::table('users')->where('role', 'konsumen')->selectRaw('COUNT(*)'), 'total_user')
                ->first();
        });

        $daily = DB::table('transactions')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');
        $trendData = [];
        for ($date = $startDate->copy()->startOfDay(); $date->lte($endDate); $date->addDay()) {
            $trendData[] = [
                'date' => $date->format('d/m'),
                'total' => (int) ($daily->get($date->toDateString())->total ?? 0),
            ];
        }
        $maxTrend = max(1, max(array_column($trendData, 'total')));
        foreach ($trendData as &$point) {
            $point['height'] = $point['total'] > 0 ? max(4, round($point['total'] / $maxTrend * 100)) : 0;
        }
        unset($point);

        $recentTransactions = Transaction::query()
            ->select(['id', 'user_id', 'product_id', 'kode_transaksi', 'total_harga', 'status_bayar', 'status_pengambilan', 'created_at'])
            ->with([
                'user:id,nama',
                'product:id,mitra_profile_id,nama_produk',
                'product.mitraProfile:id,nama_usaha',
            ])
            ->latest()
            ->limit(8)
            ->get();

        $recentMitra = MitraProfile::query()
            ->select(['id', 'nama_usaha', 'kategori', 'status_verifikasi', 'created_at'])
            ->withCount('products')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentTransactions', 'recentMitra', 'startDate', 'endDate', 'trendData'));
    }
}
