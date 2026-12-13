<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan tenggat dan metode pembayaran, serta indeks untuk pencarian jatuh tempo.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->timestamp('batas_bayar')->nullable()->after('status_bayar');
            $table->string('metode_pembayaran', 20)->nullable()->after('batas_bayar');
            $table->index(['status_bayar', 'batas_bayar']);
        });

        // Tutup pesanan pending lama karena alur sebelumnya tidak pernah mencadangkan stok.
        DB::table('transactions')
            ->where('status_bayar', 'pending')
            ->update([
                'status_bayar' => 'expired',
                'status_pengambilan' => 'batal',
            ]);
    }

    /**
     * Hapus kolom dan indeks pembayaran saat migration dibatalkan.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['status_bayar', 'batas_bayar']);
            $table->dropColumn(['batas_bayar', 'metode_pembayaran']);
        });
    }
};
