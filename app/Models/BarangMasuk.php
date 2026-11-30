<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model: BarangMasuk (BARANG_MASUK)
 * Sesuai ERD Proposal: id_masuk, id_barang, tanggal, jumlah, pemasok
 */
class BarangMasuk extends Model
{
    use HasFactory;

    protected $table = 'barang_masuk';

    /** Barang masuk hasil cetak / produksi (dihitung di laporan mutasi). */
    public const JENIS_PRODUKSI = 'produksi';

    /** Stok awal saat master produk didaftarkan (tidak dihitung sebagai produksi). */
    public const JENIS_STOK_AWAL = 'stok_awal';

    protected $fillable = [
        'id_barang',
        'tanggal',
        'jumlah',
        'jenis_transaksi',
        'pemasok',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah'  => 'integer',
        ];
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────────

    public function scopeProduksi(Builder $query): Builder
    {
        return $query->where('jenis_transaksi', self::JENIS_PRODUKSI);
    }

    // ─── Relationships ────────────────────────────────────────────────────────────

    public function barangPvc(): BelongsTo
    {
        return $this->belongsTo(BarangPvc::class, 'id_barang');
    }
}
