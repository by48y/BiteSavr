<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Atur akses struk menurut pemilik transaksi, pemilik mitra, atau admin.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isKonsumen()) {
            return $transaction->user_id === $user->id;
        }

        return $user->isMitra()
            && $user->mitra_profile_id !== null
            && $user->mitra_profile_id === $transaction->product->mitra_profile_id;
    }

    /**
     * Perubahan transaksi hanya boleh dilakukan oleh mitra pemilik produk.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        return $user->isMitra()
            && $user->mitra_profile_id !== null
            && $user->mitra_profile_id === $transaction->product->mitra_profile_id;
    }
}
