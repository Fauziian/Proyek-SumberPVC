<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table
            ->enum('role', ['admin', 'hr', 'warehouse', 'warehouse_head', 'leadership'])->change());

        Schema::table('penyesuaian_stok', fn (Blueprint $table) => $table->uuid('referensi')->nullable());

        Schema::create('pengajuan_stok', function (Blueprint $table) {
            $table->id();
            $table->uuid('referensi')->unique();
            $table->foreignId('pengajuan_asal_id')->nullable()->constrained('pengajuan_stok')->restrictOnDelete();
            $table->foreignId('pengaju_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pengaju_nama');
            $table->string('jenis', 20);
            $table->string('status', 25)->index();
            $table->json('data');
            $table->string('foto_bukti');
            $table->string('foto_kepala')->nullable();
            $table->string('kepala_nama')->nullable();
            $table->foreignId('kepala_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_kepala')->nullable();
            $table->string('pimpinan_nama')->nullable();
            $table->foreignId('pimpinan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_pimpinan')->nullable();
            $table->string('alasan_penolakan', 500)->nullable();
            $table->timestamp('disahkan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_stok');
        Schema::table('penyesuaian_stok', fn (Blueprint $table) => $table->dropColumn('referensi'));
        DB::table('users')->whereIn('role', ['warehouse_head', 'leadership'])->update(['role' => 'warehouse', 'is_active' => false]);
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', ['admin', 'hr', 'warehouse'])->change());
    }
};
