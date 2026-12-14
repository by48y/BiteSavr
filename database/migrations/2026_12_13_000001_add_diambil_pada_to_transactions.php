<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan waktu pengambilan untuk mencatat kapan pesanan diserahkan.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->timestamp('diambil_pada')->nullable()->after('status_pengambilan');
        });
    }

    /**
     * Hapus kolom waktu pengambilan saat migration dibatalkan.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('diambil_pada');
        });
    }
};
