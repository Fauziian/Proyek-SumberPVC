<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenyesuaianStok extends Model
{
    protected $table = 'penyesuaian_stok';

    protected $fillable = [
        'id_barang', 'user_id', 'referensi', 'tanggal', 'saldo_sebelum', 'saldo_fisik', 'jumlah', 'alasan',
    ];

    public function barangPvc(): BelongsTo
    {
        return $this->belongsTo(BarangPvc::class, 'id_barang');
    }
}
