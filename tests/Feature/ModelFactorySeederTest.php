<?php

namespace Tests\Feature;

use App\Models\MitraProfile;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ModelFactorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_create_records_matching_the_current_schema(): void
    {
        $user = User::factory()->create();
        $mitra = MitraProfile::factory()->create();
        $product = Product::factory()->for($mitra)->create();
        $transaction = Transaction::factory()->for($user)->for($product)->create();

        $this->assertSame('konsumen', $user->role);
        $this->assertSame($mitra->id, $product->mitra_profile_id);
        $this->assertSame($product->id, $transaction->product_id);
        $this->assertSame(
            (float) $product->harga_diskon * $transaction->jumlah,
            (float) $transaction->total_harga,
        );
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
    }

    public function test_database_seeder_uses_nama_and_works_without_legacy_user_columns(): void
    {
        config(['app.demo_password' => 'testing-demo-password-123']);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@bitesavr.id',
            'nama' => 'Admin BiteSavr',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'mitra1@bitesavr.id',
            'nama' => 'H. Buyung Padang',
            'role' => 'mitra_manager',
        ]);
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));

        $initialCounts = [MitraProfile::count(), Product::count(), Transaction::count()];
        $initialPendingStock = Product::where('nama_produk', 'Roti Gandum Utuh')->value('stok');
        $this->assertTrue(
            Transaction::where('kode_transaksi', 'BS-DEMO-0105')->firstOrFail()->batas_bayar->isFuture()
        );
        $this->assertSame(7, (int) $initialPendingStock);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($initialCounts, [MitraProfile::count(), Product::count(), Transaction::count()]);
        $this->assertSame($initialPendingStock, Product::where('nama_produk', 'Roti Gandum Utuh')->value('stok'));
    }
}
