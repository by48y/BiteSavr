<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\MitraProfile;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    private function getMitra(): MitraProfile
    {
        return Auth::user()->mitraProfile()->first() ?? abort(403);
    }

    public function index(Request $request)
    {
        $mitra = $this->getMitra();
        [$period, $startDate, $endDate, $periodLabel] = $this->periodRange($request);

        // Query inti dipakai ulang untuk agregat dan daftar transaksi tanpa memuat seluruh riwayat.
        $txQuery = Transaction::query()
            ->whereHas('product', fn($q) => $q->where('mitra_profile_id', $mitra->id))
            ->whereBetween('created_at', [$startDate, $endDate]);

        $summary = (clone $txQuery)
            ->selectRaw(
                "COUNT(*) as total_transaksi,
                 COUNT(CASE WHEN status_bayar = 'paid' THEN 1 END) as transaksi_lunas,
                 COALESCE(SUM(CASE WHEN status_bayar = 'paid' THEN total_harga ELSE 0 END), 0) as total_omset,
                 COALESCE(SUM(CASE WHEN status_bayar = 'paid' THEN jumlah ELSE 0 END), 0) as porsi_terjual,
                 COUNT(CASE WHEN status_bayar = 'paid' AND status_pengambilan = 'sudah_diambil' THEN 1 END) as sudah_diambil,
                 COUNT(CASE WHEN status_bayar = 'paid' AND status_pengambilan = 'belum_diambil' THEN 1 END) as belum_diambil"
            )
            ->first();

        $totalOmset = (float) $summary->total_omset;
        $totalTransaksi = (int) $summary->total_transaksi;
        $transaksiLunas = (int) $summary->transaksi_lunas;
        $porsiTerjual = (int) $summary->porsi_terjual;
        $aov = $transaksiLunas > 0 ? ($totalOmset / $transaksiLunas) : 0;
        $sudahDiambilCount = (int) $summary->sudah_diambil;
        $belumDiambilCount = (int) $summary->belum_diambil;

        // Produk Terlaris (Breakdown)
        $topProducts = Transaction::select(
                'product_id',
                DB::raw('SUM(jumlah) as total_qty'),
                DB::raw('SUM(total_harga) as total_revenue'),
                DB::raw('COUNT(id) as total_orders')
            )
            ->whereHas('product', fn($q) => $q->where('mitra_profile_id', $mitra->id))
            ->where('status_bayar', 'paid')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->with('product:id,nama_produk')
            ->take(5)
            ->get();

        // Rekapitulasi per Tanggal (untuk grafik & tabel tren)
        $dailyRecords = Transaction::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(id) as count'),
                DB::raw('SUM(CASE WHEN status_bayar = "paid" THEN total_harga ELSE 0 END) as revenue'),
                DB::raw('SUM(CASE WHEN status_bayar = "paid" THEN jumlah ELSE 0 END) as qty')
            )
            ->whereHas('product', fn($q) => $q->where('mitra_profile_id', $mitra->id))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        $recordsByDate = $dailyRecords->keyBy('date');
        $chartMax = max(1, (float) $dailyRecords->max('revenue'));
        $chartData = collect();
        for ($date = $startDate->copy()->startOfDay(); $date->lte($endDate); $date->addDay()) {
            $record = $recordsByDate->get($date->toDateString());
            $revenue = (float) ($record->revenue ?? 0);
            $chartData->push([
                'label' => $date->format('d/m'),
                'revenue' => $revenue,
                'height' => $revenue > 0 ? max(4, round($revenue / $chartMax * 100)) : 0,
            ]);
        }

        // Daftar Transaksi Terkini dalam rentang
        $transactions = (clone $txQuery)
            ->select(['id', 'user_id', 'product_id', 'kode_transaksi', 'jumlah', 'total_harga', 'status_bayar', 'status_pengambilan', 'created_at'])
            ->with(['user:id,nama', 'product:id,nama_produk'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('mitra.reports.index', compact(
            'mitra',
            'period',
            'periodLabel',
            'startDate',
            'endDate',
            'totalOmset',
            'totalTransaksi',
            'transaksiLunas',
            'porsiTerjual',
            'aov',
            'sudahDiambilCount',
            'belumDiambilCount',
            'topProducts',
            'dailyRecords',
            'chartData',
            'transactions'
        ));
    }

    public function export(Request $request)
    {
        $mitra = $this->getMitra();
        [, $startDate, $endDate] = $this->periodRange($request);
        $transactions = Transaction::query()
            ->whereHas('product', fn ($query) => $query->where('mitra_profile_id', $mitra->id))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['user:id,nama', 'product:id,nama_produk'])
            ->orderBy('created_at')
            ->orderBy('id');

        return response()->streamDownload(function () use ($transactions) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Tanggal', 'Kode Transaksi', 'Pelanggan', 'Produk', 'Jumlah', 'Total', 'Pembayaran', 'Pengambilan']);

            $transactions->chunk(200, function ($batch) use ($output) {
                foreach ($batch as $transaction) {
                    $cells = [
                        $transaction->created_at->format('Y-m-d H:i:s'),
                        $transaction->kode_transaksi,
                        $transaction->user?->nama ?? '',
                        $transaction->product?->nama_produk ?? '',
                        $transaction->jumlah,
                        $transaction->total_harga,
                        $transaction->status_bayar_label,
                        $transaction->status_pengambilan_label,
                    ];
                    $cells = array_map(fn ($value) => $this->safeCsvCell($value), $cells);
                    fputcsv($output, $cells);
                }
            });

            fclose($output);
        }, 'laporan-mitra.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function periodRange(Request $request): array
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:hari_ini,7_hari,30_hari,bulan_ini,kustom'],
            'start_date' => ['required_if:period,kustom', 'nullable', 'date'],
            'end_date' => ['required_if:period,kustom', 'nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $period = $filters['period'] ?? '30_hari';
        $now = Carbon::now();

        [$startDate, $endDate, $periodLabel] = match ($period) {
            'hari_ini' => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Hari Ini ('.$now->translatedFormat('d F Y').')'],
            '7_hari' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), '7 Hari Terakhir'],
            'bulan_ini' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'Bulan Ini ('.$now->translatedFormat('F Y').')'],
            'kustom' => [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay(),
                Carbon::parse($filters['start_date'])->format('d/m/Y').' - '.Carbon::parse($filters['end_date'])->format('d/m/Y'),
            ],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), '30 Hari Terakhir'],
        };

        if ($startDate->diffInDays($endDate) > 365) {
            throw ValidationException::withMessages([
                'end_date' => 'Rentang laporan maksimal 366 hari.',
            ]);
        }

        return [$period, $startDate, $endDate, $periodLabel];
    }

    private function safeCsvCell(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[\s]*[=+\-@]/u', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
