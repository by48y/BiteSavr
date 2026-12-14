<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan indeks untuk filter produk dan riwayat transaksi yang sering dipakai.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'batas_waktu_konsumsi'], 'products_status_deadline_idx');
            $table->index('kategori', 'products_category_idx');
            $table->index(['mitra_profile_id', 'status'], 'products_mitra_status_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'transactions_user_created_idx');
            $table->index(['status_bayar', 'status_pengambilan'], 'transactions_payment_pickup_idx');
        });
    }

    /**
     * Hapus indeks tambahan saat migration di-rollback.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_status_deadline_idx');
            $table->dropIndex('products_category_idx');
            $table->dropIndex('products_mitra_status_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_user_created_idx');
            $table->dropIndex('transactions_payment_pickup_idx');
        });
    }
};
