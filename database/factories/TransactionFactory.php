<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        $jumlah = fake()->numberBetween(1, 3);

        return [
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'jumlah' => $jumlah,
            'total_harga' => 0,
            'status_bayar' => 'pending',
            'batas_bayar' => now()->addMinutes(10),
            'metode_pembayaran' => null,
            'kode_transaksi' => 'BS-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'status_pengambilan' => 'belum_diambil',
            'diambil_pada' => null,
            'catatan' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Transaction $transaction): void {
            $transaction->total_harga = (float) $transaction->product->harga_diskon * $transaction->jumlah;
        });
    }
}
