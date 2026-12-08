<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $fillable = ['nama', 'telepon', 'alamat', 'is_active', 'merek'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
