<?php

namespace Database\Seeders;

use App\Models\BarangPvc;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoCatalogSizesSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        DB::transaction(function () use ($stock) {
            $catalog = BarangPvc::query()->orderBy('id')->lockForUpdate()->get();
            $variants = $catalog->groupBy(fn (BarangPvc $item) => json_encode([
                $item->kategori,
                $item->kategori === 'Outsole' ? ($item->kode_model ?? $item->kode_barang) : $item->jenis,
                $item->warna ?? 'Hitam',
                $item->merek_logo,
            ], JSON_THROW_ON_ERROR));

            foreach ($variants as $group) {
                $base = $group->first();
                $bySize = $group->whereNull('ukuran_akhir')->whereNotNull('ukuran')->keyBy('ukuran');
                $prefix = $base->ukuran === null
                    ? $base->kode_barang
                    : preg_replace($base->merek_logo ? '/-\d+(?:-\d+)?-[^-]+$/' : '/-\d+(?:-\d+)?$/', '', $base->kode_barang);

                // Kode pelanggan mengikuti warna dan ukuran pada varian berlogo.
                $logoCode = $base->merek_logo ? '-'.strtoupper(substr($base->merek_logo, 0, 3)) : '';
                foreach (range(35, 43) as $size) {
                    $item = $bySize->get($size);
                    if (!$item) {
                        $item = BarangPvc::create([
                            'kode_barang' => "{$prefix}-{$size}{$logoCode}",
                            'kode_model' => $base->kategori === 'Outsole' ? ($base->kode_model ?? $base->kode_barang) : $base->kode_model,
                            'nama_barang' => $base->nama_barang,
                            'kategori' => $base->kategori,
                            'jenis' => $base->jenis,
                            'warna' => $base->warna ?? 'Hitam',
                            'ukuran' => $size,
                            'merek_logo' => $base->merek_logo,
                            'satuan' => 'kodi',
                            'stok_minimum' => $base->stok_minimum,
                            'stok_saat_ini' => 0,
                            'keterangan' => 'Katalog simulasi ukuran 35–43',
                        ]);
                    }
                    if ($item->diarsipkan) {
                        $item->update(['diarsipkan' => false]);
                    }
                    if ($item->stok_saat_ini === 0 && !$item->barangMasuk()->where('keterangan', 'Saldo simulasi ukuran 35–43')->exists()) {
                        $stock->recordIncoming([
                            'id_barang' => $item->id,
                            'tanggal' => now()->toDateString(),
                            'jumlah' => 6 + $size - 35,
                            'pemasok' => 'Bagian Produksi Sumber PVC',
                            'keterangan' => 'Saldo simulasi ukuran 35–43',
                        ]);
                    }
                }
            }

            BarangPvc::where(fn ($query) => $query
                ->whereNull('ukuran')
                ->orWhereNotBetween('ukuran', [35, 43])
                ->orWhereNotNull('ukuran_akhir'))
                ->update(['diarsipkan' => true]);
        });
    }
}
