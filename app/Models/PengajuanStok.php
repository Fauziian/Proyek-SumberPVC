<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanStok extends Model
{
    public const MENUNGGU_KEPALA = 'menunggu_kepala';
    public const MENUNGGU_PIMPINAN = 'menunggu_pimpinan';
    public const DISAHKAN = 'disahkan';
    public const DITOLAK = 'ditolak';

    protected $table = 'pengajuan_stok';

    protected $guarded = ['id'];

    protected $hidden = ['foto_bukti', 'foto_kepala', 'foto_pimpinan', 'foto_serah_terima'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'diperiksa_kepala' => 'datetime',
            'diperiksa_pimpinan' => 'datetime',
            'disahkan_pada' => 'datetime',
            'dicatat_serah_terima' => 'datetime',
        ];
    }

    public function nomor(): string
    {
        return 'MS-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function langsungKePimpinan(): bool
    {
        return in_array($this->jenis, ['masuk', 'keluar'], true);
    }

    public function wajibFotoPengesahan(string $role): bool
    {
        return $this->langsungKePimpinan() ? $role === 'leadership' : $role === 'warehouse_head';
    }

    public function perluPimpinan(): bool
    {
        return $this->jenis === 'koreksi' && in_array($this->data['sebab'], ['hilang', 'rusak'], true);
    }
}
