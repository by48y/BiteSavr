<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Batasi daftar produk dashboard ke pengguna mitra.
     */
    public function viewAny(User $user): bool
    {
        return $user->isMitra() && $user->mitra_profile_id !== null;
    }

    /**
     * Izinkan admin atau mitra pemilik melihat produk.
     */
    public function view(User $user, Product $product): bool
    {
        return $user->isAdmin()
            || ($user->isMitra() && $user->mitra_profile_id === $product->mitra_profile_id);
    }

    /**
     * Hanya akun mitra yang terhubung ke profil usaha dapat membuat produk.
     */
    public function create(User $user): bool
    {
        return $user->isMitra() && $user->mitra_profile_id !== null;
    }

    /**
     * Perubahan produk dibatasi pada pemiliknya atau admin.
     */
    public function update(User $user, Product $product): bool
    {
        return $this->view($user, $product);
    }

    /**
     * Penghapusan produk dibatasi pada pemiliknya atau admin.
     */
    public function delete(User $user, Product $product): bool
    {
        return $this->view($user, $product);
    }
}
