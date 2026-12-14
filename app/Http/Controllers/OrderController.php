<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PaymentService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index(Request $request, PaymentService $payments)
    {
        $this->pastikanKonsumen();
        $payments->expirePendingTransactions(Auth::id());

        $status = $request->validate([
            'status' => ['nullable', 'in:all,menunggu_pembayaran,siap_diambil,sudah_diambil,hangus,dibatalkan'],
        ])['status'] ?? 'all';

        $user = Auth::user();
        $query = Transaction::with(['product.mitraProfile'])
            ->where('user_id', $user->id);

        match ($status) {
            'menunggu_pembayaran' => $query->where('status_bayar', 'pending'),
            'siap_diambil' => $query->where('status_bayar', 'paid')->where('status_pengambilan', 'belum_diambil'),
            'sudah_diambil' => $query->where('status_pengambilan', 'sudah_diambil'),
            'hangus' => $query->where('status_pengambilan', 'hangus'),
            'dibatalkan' => $query->where(function ($builder) {
                $builder->whereIn('status_bayar', ['failed', 'expired'])
                    ->orWhere('status_pengambilan', 'batal');
            }),
            default => null,
        };

        $transactions = $query->latest()->paginate(10)->withQueryString();

        return view('public.pesanan', compact('transactions', 'status'));
    }

    public function store(Request $request, PaymentService $payments)
    {
        $this->pastikanKonsumen();
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $transaction = $payments->createPendingOrder(
            Auth::id(),
            (int) $data['product_id'],
            (int) $data['jumlah'],
            $data['catatan'] ?? null,
        );

        return redirect()->route('pesanan.pembayaran', $transaction->kode_transaksi)
            ->with('success', 'Pesanan dibuat. Selesaikan pembayaran dalam 10 menit.');
    }

    /**
     * Tampilkan pembayaran hanya untuk pesanan milik konsumen yang masih pending.
     */
    public function pembayaran(string $kode, PaymentService $payments)
    {
        $this->pastikanKonsumen();
        $payments->expirePendingTransactions(Auth::id());
        $transaction = $this->transaksiMilikKonsumen($kode);

        if ($transaction->status_bayar === 'paid') {
            return redirect()->route('pesanan.show', $kode);
        }

        if ($transaction->status_bayar !== 'pending') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan ini tidak lagi menunggu pembayaran.');
        }

        return view('public.pembayaran', compact('transaction'));
    }

    /**
     * Simulasikan satu metode pembayaran dan arahkan pesanan lunas ke struk QR.
     */
    public function simulasikanPembayaran(Request $request, string $kode, PaymentService $payments)
    {
        $this->pastikanKonsumen();
        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:qris,transfer,ewallet'],
        ]);
        $hasil = $payments->simulatePayment(Auth::id(), $kode, $data['metode_pembayaran']);

        return match ($hasil) {
            'not_found' => abort(404),
            'paid', 'already_paid' => redirect()->route('pesanan.show', $kode)
                ->with('success', 'Pembayaran simulasi berhasil. Berikut struk pengambilan Anda.'),
            'expired' => redirect()->route('pesanan.index')
                ->with('error', 'Batas pembayaran berakhir. Stok telah dikembalikan.'),
            default => redirect()->route('pesanan.index')
                ->with('error', 'Pesanan ini tidak dapat dibayar.'),
        };
    }

    /**
     * Batalkan pesanan pending milik konsumen dan kembalikan stok.
     */
    public function batalkan(string $kode, PaymentService $payments)
    {
        $this->pastikanKonsumen();
        $hasil = $payments->cancelPendingOrder(Auth::id(), $kode);

        return match ($hasil) {
            'not_found' => abort(404),
            'cancelled' => redirect()->route('pesanan.index')->with('success', 'Pesanan dibatalkan dan stok dikembalikan.'),
            'expired' => redirect()->route('pesanan.index')->with('error', 'Batas pembayaran berakhir. Stok telah dikembalikan.'),
            default => redirect()->route('pesanan.index')->with('error', 'Pesanan yang sudah dibayar tidak dapat dibatalkan.'),
        };
    }

    public function show($kode)
    {
        $transaction = Transaction::with(['product.mitraProfile', 'user'])
            ->where('kode_transaksi', $kode)
            ->firstOrFail();

        $this->authorize('view', $transaction);

        if ($transaction->status_bayar === 'pending') {
            return redirect()->route('pesanan.pembayaran', $kode);
        }

        abort_unless($transaction->status_bayar === 'paid', 404);

        // QR dibangkitkan di server dengan isi persis kode transaksi yang tercetak.
        $qrCode = (new Writer(new ImageRenderer(new RendererStyle(150), new SvgImageBackEnd)))
            ->writeString($transaction->kode_transaksi);

        return view('public.struk', compact('transaction', 'qrCode'));
    }

    /**
     * Batasi pembuatan dan pembayaran pesanan ke akun konsumen.
     */
    private function pastikanKonsumen(): void
    {
        abort_unless(Auth::user()->role === 'konsumen', 403);
    }

    /**
     * Ambil pesanan berdasarkan kode sekaligus memastikan pemiliknya adalah pengguna aktif.
     */
    private function transaksiMilikKonsumen(string $kode): Transaction
    {
        return Transaction::with(['product.mitraProfile', 'user'])
            ->where('user_id', Auth::id())
            ->where('kode_transaksi', $kode)
            ->firstOrFail();
    }
}
