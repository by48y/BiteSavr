<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $mitra = Auth::user()->mitraProfile()->first() ?? abort(403);

        $query = Transaction::with(['user', 'product'])
            ->whereHas('product', fn ($q) => $q->where('mitra_profile_id', $mitra->id));

        if ($request->filled('search')) {
            $query->where('kode_transaksi', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('status_bayar')) {
            $query->where('status_bayar', $request->status_bayar);
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        return view('mitra.transactions.index', compact('transactions', 'mitra'));
    }

    public function updateStatus(Request $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        $data = $request->validate([
            'status_pengambilan' => ['required', 'in:belum_diambil,sudah_diambil,batal'],
        ]);

        if ($data['status_pengambilan'] === 'batal' && $transaction->status_bayar === 'pending') {
            return back()->with('error', 'Pesanan pending harus dibatalkan oleh konsumen agar stok dikembalikan.');
        }

        // Cegah jalur ubah status lama melewati syarat pembayaran kasir.
        if ($data['status_pengambilan'] === 'sudah_diambil' && $transaction->status_bayar !== 'paid') {
            return back()->with('error', 'Pengambilan hanya dapat dikonfirmasi untuk transaksi yang sudah lunas.');
        }

        // Catat waktu saat pertama diambil, termasuk data lama yang belum memiliki waktu.
        if ($data['status_pengambilan'] === 'sudah_diambil' && ! $transaction->diambil_pada) {
            $data['diambil_pada'] = now();
        }

        $transaction->update($data);

        return back()->with('success', 'Status pengambilan diperbarui.');
    }
}
