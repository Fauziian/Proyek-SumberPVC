<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_absensi', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('jatah_izin');
            $table->unsignedTinyInteger('sakit_wajib_bukti');
            $table->unsignedTinyInteger('sakit_perlu_tinjau');
            $table->json('hari_kerja');
        });
        DB::table('aturan_absensi')->insert([
            'id' => 1, 'jatah_izin' => 2, 'sakit_wajib_bukti' => 2, 'sakit_perlu_tinjau' => 3,
            'hari_kerja' => json_encode([1, 2, 3, 4, 5, 6]),
        ]);

        Schema::create('ketidakhadiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_karyawan')->constrained('karyawan')->restrictOnDelete();
            $table->string('jenis', 24);
            $table->date('mulai');
            $table->date('selesai');
            $table->string('status', 20);
            $table->string('alasan', 500)->nullable();
            $table->string('bukti')->nullable();
            $table->string('dicatat_oleh');
            $table->string('diputuskan_oleh')->nullable();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->string('catatan_keputusan', 500)->nullable();
            $table->string('dibatalkan_oleh')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 500)->nullable();
            $table->timestamps();
            $table->index(['id_karyawan', 'status', 'jenis']);
        });

        Schema::create('hari_ketidakhadiran', function (Blueprint $table) {
            $table->foreignId('ketidakhadiran_id')->constrained('ketidakhadiran')->cascadeOnDelete();
            $table->date('tanggal');
            $table->primary(['ketidakhadiran_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_ketidakhadiran');
        Schema::dropIfExists('ketidakhadiran');
        Schema::dropIfExists('aturan_absensi');
    }
};
