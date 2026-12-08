<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_pvc', function (Blueprint $table) {
            $table->string('kode_model', 30)->nullable()->index();
            $table->unsignedSmallInteger('ukuran')->nullable();
            $table->string('merek_logo', 100)->nullable();
        });
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('merek', 100)->nullable();
        });
        Schema::table('barang_keluar', function (Blueprint $table) {
            $table->string('merek', 100)->nullable();
            $table->uuid('referensi')->nullable();
        });
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->uuid('referensi')->nullable();
        });
        Schema::create('penyesuaian_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_barang')->constrained('barang_pvc')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('saldo_sebelum');
            $table->unsignedInteger('saldo_fisik');
            $table->integer('jumlah');
            $table->string('alasan', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_stok');
        Schema::table('barang_masuk', fn (Blueprint $table) => $table->dropColumn('referensi'));
        Schema::table('barang_keluar', fn (Blueprint $table) => $table->dropColumn(['merek', 'referensi']));
        Schema::table('pelanggan', fn (Blueprint $table) => $table->dropColumn('merek'));
        Schema::table('barang_pvc', function (Blueprint $table) {
            $table->dropIndex(['kode_model']);
            $table->dropColumn(['kode_model', 'ukuran', 'merek_logo']);
        });
    }
};
