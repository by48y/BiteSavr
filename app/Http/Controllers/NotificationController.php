<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Tandai notifikasi milik pengguna sebagai dibaca dan arahkan ke halaman sesuai event.
     */
    public function read(string $id): RedirectResponse
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return match ($notification->data['event'] ?? null) {
            'order_received' => redirect()->route('mitra.transactions.index'),
            'ready_for_pickup' => redirect()->route('pesanan.index'),
            default => redirect()->route('home'),
        };
    }
}
