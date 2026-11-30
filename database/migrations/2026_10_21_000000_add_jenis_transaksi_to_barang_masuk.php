<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bedakan stok awal sistem dari barang masuk hasil cetak (produksi)
     * agar laporan mutasi tidak menghitung stok awal sebagai produksi.
     */
    public function up(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->string('jenis_transaksi', 20)->default('produksi')->after('jumlah');
        });

        DB::table('barang_masuk')
            ->where('keterangan', 'Stok awal sistem')
            ->update(['jenis_transaksi' => 'stok_awal']);
    }

    public function down(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->dropColumn('jenis_transaksi');
        });
    }
};
