<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_stok', function (Blueprint $table) {
            $table->string('foto_serah_terima')->nullable();
            $table->string('pencatat_serah_terima')->nullable();
            $table->timestamp('dicatat_serah_terima')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_stok', fn (Blueprint $table) =>
            $table->dropColumn(['foto_serah_terima', 'pencatat_serah_terima', 'dicatat_serah_terima']));
    }
};
