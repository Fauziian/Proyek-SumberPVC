<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_stok', fn (Blueprint $table) => $table->string('foto_pimpinan')->nullable());

        DB::table('pengajuan_stok')->whereIn('jenis', ['masuk', 'keluar'])->where('status', 'menunggu_kepala')
            ->update(['status' => 'menunggu_pimpinan']);
    }

    public function down(): void
    {
        DB::table('pengajuan_stok')->whereIn('jenis', ['masuk', 'keluar'])->where('status', 'menunggu_pimpinan')
            ->update(['status' => 'menunggu_kepala']);
        Schema::table('pengajuan_stok', fn (Blueprint $table) => $table->dropColumn('foto_pimpinan'));
    }
};
