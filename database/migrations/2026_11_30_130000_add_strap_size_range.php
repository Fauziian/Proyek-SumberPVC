<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_pvc', fn (Blueprint $table) => $table->unsignedSmallInteger('ukuran_akhir')->nullable());
    }

    public function down(): void
    {
        Schema::table('barang_pvc', fn (Blueprint $table) => $table->dropColumn('ukuran_akhir'));
    }
};
