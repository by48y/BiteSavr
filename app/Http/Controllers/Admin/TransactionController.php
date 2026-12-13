<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_bayar' => ['nullable', 'in:pending,paid,failed,expired'],
            'status_pengambilan' => ['nullable', 'in:belum_diambil,sudah_diambil,batal,hangus'],
        ]);
        $query = Transaction::with(['user', 'product.mitraProfile']);

        if (! empty($filters['search'])) {
            $query->where('kode_transaksi', 'like', '%'.$filters['search'].'%');
        }

        if (! empty($filters['status_bayar'])) {
            $query->where('status_bayar', $filters['status_bayar']);
        }

        if (! empty($filters['status_pengambilan'])) {
            $query->where('status_pengambilan', $filters['status_pengambilan']);
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        return view('admin.transactions.index', compact('transactions'));
    }
}
