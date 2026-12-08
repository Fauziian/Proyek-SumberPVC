<?php

namespace Database\Seeders;

use App\Models\BarangPvc;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoStrapStockSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $variants = [
            ['TJ-PD-HTM-39-41', 'Pria Dewasa', 'Hitam', 39, 41, null, 8],
            ['TJ-PD-HTM-42-44', 'Pria Dewasa', 'Hitam', 42, 44, null, 3],
            ['TJ-WD-PTH-36-38', 'Wanita Dewasa', 'Putih', 36, 38, null, 5],
            ['TJ-UP-BRU-26-28', 'Upin', 'Biru', 26, 28, null, 4],
            ['TJ-IP-PNK-29-31', 'Ipin', 'Pink', 29, 31, null, 2],
            ['TJ-PD-HTM-39-41-PJR', 'Pria Dewasa', 'Hitam', 39, 41, 'Pijara', 2],
        ];

        DB::transaction(function () use ($stock, $variants) {
            foreach ($variants as [$code, $model, $color, $first, $last, $brand, $quantity]) {
                $product = BarangPvc::firstOrCreate(['kode_barang' => $code], [
                    'nama_barang' => 'Tali Jepit '.$model,
                    'kategori' => 'Tali Jepit',
                    'jenis' => $model,
                    'warna' => $color,
                    'ukuran' => $first,
                    'ukuran_akhir' => $last,
                    'merek_logo' => $brand,
                    'satuan' => 'kodi',
                    'stok_minimum' => 2,
                    'stok_saat_ini' => 0,
                    'keterangan' => 'Katalog simulasi Sumber PVC',
                ]);

                if ($product->wasRecentlyCreated) {
                    $stock->recordIncoming([
                        'id_barang' => $product->id,
                        'tanggal' => now()->toDateString(),
                        'jumlah' => $quantity,
                        'pemasok' => 'Bagian Produksi Sumber PVC',
                        'keterangan' => 'Saldo awal simulasi Tali Jepit',
                    ]);
                }
            }
        });
    }
}
