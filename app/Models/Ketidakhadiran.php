<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ketidakhadiran extends Model
{
    public const MENUNGGU = 'menunggu';
    public const TERVERIFIKASI = 'terverifikasi';
    public const DITOLAK = 'ditolak';
    public const DIBATALKAN = 'dibatalkan';

    public const TYPES = ['izin', 'sakit', 'tanpa_keterangan'];

    protected $table = 'ketidakhadiran';

    protected $guarded = ['id'];

    protected $hidden = ['bukti'];

    protected $casts = [
        'mulai' => 'date:Y-m-d',
        'selesai' => 'date:Y-m-d',
        'diputuskan_pada' => 'datetime',
        'dibatalkan_pada' => 'datetime',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan');
    }

    public function scopeWithDays(Builder $query): Builder
    {
        return $query->join('hari_ketidakhadiran as hari', 'hari.ketidakhadiran_id', '=', 'ketidakhadiran.id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('ketidakhadiran.status', [self::MENUNGGU, self::TERVERIFIKASI]);
    }
}
