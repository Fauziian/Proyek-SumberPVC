<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model: BarangPvc (BARANG_PVC)
 * Sesuai ERD Proposal: id_barang, nama_barang, satuan, stok_minimum, stok_saat_ini
 *
 * stok_saat_ini di-update otomatis via BarangPvcObserver setiap ada
 * transaksi BarangMasuk atau BarangKeluar.
 */
class BarangPvc extends Model
{
    use HasFactory;

    protected $table = 'barang_pvc';

    protected $fillable = [
        'diarsipkan',
        'nama_barang',
        'kode_barang',
        'kategori',
        'jenis',
        'warna',
        'kode_model',
        'ukuran',
        'ukuran_akhir',
        'merek_logo',
        'satuan',
        'stok_minimum',
        'stok_saat_ini',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'ukuran' => 'integer',
            'diarsipkan' => 'boolean',
            'ukuran_akhir' => 'integer',
            'stok_minimum'  => 'integer',
            'stok_saat_ini' => 'integer',
        ];
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────────

    /**
     * Bedakan stok habis, stok di bawah/pada batas minimum, dan stok tersedia.
     */
    public function getStatusStokAttribute(): string
    {
        if ($this->stok_saat_ini === 0) {
            return 'kosong';
        }
        if ($this->stok_saat_ini <= $this->stok_minimum) {
            return 'menipis';
        }
        return 'aman';
    }

    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('diarsipkan', false);
    }

    public function labelUkuran(): ?string
    {
        if ($this->ukuran === null) {
            return null;
        }

        return $this->ukuran_akhir ? "{$this->ukuran}–{$this->ukuran_akhir}" : (string) $this->ukuran;
    }

    // ─── Relationships ────────────────────────────────────────────────────────────

    public function penyesuaianStok(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'id_barang');
    }

    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class, 'id_barang');
    }

    public function barangKeluar(): HasMany
    {
        return $this->hasMany(BarangKeluar::class, 'id_barang');
    }

    public function notifikasiStok(): HasMany
    {
        return $this->hasMany(NotifikasiStok::class, 'id_barang');
    }
}
