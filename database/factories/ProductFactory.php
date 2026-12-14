<?php

namespace Database\Factories;

use App\Models\MitraProfile;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $hargaDiskon = fake()->numberBetween(5, 30) * 1000;

        return [
            'mitra_profile_id' => MitraProfile::factory(),
            'nama_produk' => fake()->unique()->words(3, true),
            'kategori' => fake()->randomElement(['nasi', 'roti_kue', 'seafood', 'minuman', 'mie', 'lainnya']),
            'stok' => fake()->numberBetween(1, 10),
            'harga_asli' => $hargaDiskon + fake()->numberBetween(5, 20) * 1000,
            'harga_diskon' => $hargaDiskon,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => now()->addHours(3),
            'status' => 'tersedia',
        ];
    }
}
