<?php

namespace Database\Seeders;

use App\Models\BarangPvc;
use App\Models\Pelanggan;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoFinishedStockSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $models = [
            '001' => ['Sneaker Klasik', ['HTM', 'PTH'], 36, 44],
            '002' => ['Sepatu Sekolah', ['HTM'], 28, 42],
            '003' => ['Sepatu Formal', ['HTM', 'CKL'], 38, 44],
            '004' => ['Sandal Pria', ['HTM', 'CKL'], 39, 44],
            '005' => ['Sandal Wanita', ['HTM', 'KRM'], 35, 41],
            '006' => ['Sandal Anak', ['HTM', 'BRU'], 25, 34],
            '007' => ['Sepatu Kasual', ['PTH', 'KRM'], 36, 43],
            '008' => ['Sepatu Boot', ['HTM'], 39, 45],
            '009' => ['Slip-on Garis', ['HTM', 'PTH'], 36, 42],
            '010' => ['Pantofel Hak Rendah', ['HTM', 'CKL'], 35, 40],
            '011' => ['Selop Kotak', ['HTM', 'KRM'], 36, 42],
            '012' => ['Jepit Tekstur Pasir', ['HTM', 'BRT'], 37, 43],
            '013' => ['Sepatu Anak Motif Bintang', ['PTH', 'MRM'], 25, 32],
            '014' => ['Sepatu Kerja Alur Tebal', ['HTM'], 39, 45],
        ];
        $colors = [
            'HTM' => 'Hitam', 'PTH' => 'Putih', 'CKL' => 'Cokelat', 'KRM' => 'Krem',
            'BRU' => 'Biru', 'BRT' => 'Biru Tua', 'MRM' => 'Merah Muda',
        ];
        $workshops = [
            'Bengkel Cipta Langkah' => 'Lantara',
            'Bengkel Karya Pijak' => 'Pijara',
            'Bengkel Mekar Alas' => 'Meloka',
            'Bengkel Tunas Langkah' => 'Lunaki Kids',
            'Bengkel Griya Sepatu' => 'Velmara',
            'Bengkel Tapak Mandiri' => 'Tapakra',
        ];
        $sampleStock = [
            'PVC-001-HTM-40' => 8,
            'PVC-009-HTM-39' => 6,
            'PVC-009-HTM-40' => 4,
            'PVC-009-PTH-40' => 2,
            'PVC-011-KRM-38' => 3,
            'PVC-013-PTH-28' => 1,
        ];

        DB::transaction(function () use ($stock, $models, $colors, $workshops, $sampleStock) {
            foreach ($workshops as $name => $brand) {
                Pelanggan::firstOrCreate(['nama' => $name], ['merek' => $brand]);
            }

            foreach ($models as $code => [$name, $colorCodes, $first, $last]) {
                $model = 'PVC-'.$code;
                foreach ($colorCodes as $colorCode) {
                    foreach (range($first, $last) as $size) {
                        $variant = "{$model}-{$colorCode}-{$size}";
                        $product = BarangPvc::firstOrCreate(['kode_barang' => $variant], [
                            'kode_model' => $model,
                            'nama_barang' => 'Sol PVC '.$name,
                            'kategori' => 'Outsole',
                            'jenis' => 'Sol PVC '.$name,
                            'warna' => $colors[$colorCode],
                            'ukuran' => $size,
                            'satuan' => 'kodi',
                            'stok_minimum' => $model === 'PVC-011' ? 1 : 2,
                            'stok_saat_ini' => 0,
                            'keterangan' => 'Katalog simulasi Sumber PVC',
                        ]);
                        if ($product->wasRecentlyCreated && isset($sampleStock[$variant])) {
                            $stock->recordIncoming([
                                'id_barang' => $product->id,
                                'tanggal' => now()->toDateString(),
                                'jumlah' => $sampleStock[$variant],
                                'pemasok' => 'Bagian Produksi Sumber PVC',
                                'keterangan' => 'Saldo awal simulasi',
                            ]);
                        }
                    }
                }
            }
        });
    }
}
