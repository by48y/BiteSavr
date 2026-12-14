<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status_pengambilan', ['belum_diambil', 'sudah_diambil', 'batal', 'hangus'])
                ->default('belum_diambil')
                ->change();
        });
    }

    public function down(): void
    {
        DB::table('transactions')
            ->where('status_pengambilan', 'hangus')
            ->update(['status_pengambilan' => 'belum_diambil']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status_pengambilan', ['belum_diambil', 'sudah_diambil', 'batal'])
                ->default('belum_diambil')
                ->change();
        });
    }
};
