<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\Pelanggan;
use App\Models\SettingGaji;
use App\Models\User;
use App\Services\PayrollCalculationService;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data contoh untuk versi demo yang sudah di-deploy. Tidak membuat akun apa pun.
 * Jalankan setelah ProductionAccountSeeder, sekali saja pada database tanpa karyawan.
 *
 * php artisan db:seed --class=ProductionDemoSeeder --force --env=production
 */
class ProductionDemoSeeder extends Seeder
{
    private const WORKERS = [
        'Agus Setiawan', 'Ahmad Fauzi', 'Aisyah Putri', 'Andi Kurniawan', 'Bayu Pratama',
        'Citra Lestari', 'Dedi Irawan', 'Dian Permata', 'Eko Saputra', 'Farah Nabila',
        'Fajar Ramadhan', 'Gilang Maulana', 'Hani Wulandari', 'Irfan Maulana', 'Joko Prasetyo',
        'Kartika Sari', 'Lina Marlina', 'Maya Indah', 'Nanda Prakoso', 'Novi Anggraini',
    ];

    private const STAFF = [
        'hr' => ['Siti Rahayu', 'HR'],
        'warehouse' => ['Budi Santoso', 'Staf Gudang'],
        'warehouse_head' => ['Wahyu Setiawan', 'Kepala Gudang'],
    ];

    private const CUSTOMERS = [
        'Bengkel Cipta Langkah', 'Bengkel Karya Pijak', 'Bengkel Mekar Alas', 'Bengkel Griya Sepatu',
    ];

    public function run(StockService $stock, PayrollCalculationService $payroll): void
    {
        if (Karyawan::exists()) {
            throw new RuntimeException('Data karyawan sudah ada. Seeder demo dibatalkan agar data tidak tercampur.');
        }
        $accounts = User::whereIn('username', array_keys(self::STAFF))->pluck('id', 'username');
        if ($accounts->count() !== count(self::STAFF)) {
            throw new RuntimeException('Jalankan ProductionAccountSeeder terlebih dahulu.');
        }

        // Satu transaksi luar: bila ada langkah yang gagal, tidak ada data yang tertinggal.
        DB::transaction(function () use ($accounts, $stock, $payroll) {
            $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
            SettingGaji::aktif();

            $employees = $this->employees($accounts->all());
            $this->attendance($employees, $today);
            foreach ([2, 1] as $monthsAgo) {
                foreach ($employees as $employee) {
                    $payroll->generate($employee, $today->startOfMonth()->subMonths($monthsAgo)->format('Y-m'));
                }
            }

            $this->call(DemoCatalogSizesSeeder::class);
            $this->stockHistory($stock, $today);
        });
    }

    /** @return list<Karyawan> */
    private function employees(array $accounts): array
    {
        $rows = [];
        foreach (self::STAFF as $username => [$name, $position]) {
            $rows[] = [$name, $position, '2019-03-15', $accounts[$username]];
        }
        foreach (self::WORKERS as $index => $name) {
            $rows[] = [$name, 'Operator Produksi', sprintf('%d-%02d-15', $index % 3 === 0 ? 2019 : 2023, $index % 8 + 1), null];
        }

        return array_map(fn (array $row) => Karyawan::create([
            'nama' => $row[0],
            'jabatan' => $row[1],
            'tanggal_masuk' => $row[2],
            'kategori_masa_kerja' => $row[2] < '2021' ? 'B' : 'A',
            'id_pengguna' => $row[3],
            'is_active' => true,
        ]), $rows);
    }

    /** Dua bulan penuh ditambah bulan berjalan sampai kemarin; hari ini kosong untuk uji absen. */
    private function attendance(array $employees, CarbonImmutable $today): void
    {
        $hours = [8, 8, 9, 10, 8, 12, 14];
        $rows = [];
        for ($day = $today->startOfMonth()->subMonths(2); $day->lt($today); $day = $day->addDay()) {
            if ($day->isSunday()) {
                continue;
            }
            foreach ($employees as $index => $employee) {
                if (($index * 7 + $day->dayOfYear) % 29 === 0) {
                    continue; // Sesekali tidak hadir.
                }
                $duration = $hours[($index + $day->day) % count($hours)];
                $rows[] = [
                    'id_karyawan' => $employee->id,
                    'tanggal' => $day->toDateString(),
                    'jam_masuk' => '08:00',
                    'jam_keluar' => sprintf('%02d:00', 8 + $duration),
                    'durasi_jam' => $duration,
                    'jam_normal' => min($duration, 13),
                    'jam_lembur' => max($duration - 13, 0),
                    'sudah_pulang' => true,
                    'status_kehadiran' => $duration >= 14 ? 'Lembur' : 'Penuh',
                    'keterangan' => 'Data demo',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            Absensi::insert($chunk);
        }
    }

    private function stockHistory(StockService $stock, CarbonImmutable $today): void
    {
        foreach (self::CUSTOMERS as $name) {
            Pelanggan::firstOrCreate(['nama' => $name]);
        }

        $products = BarangPvc::aktif()->whereNull('merek_logo')->where('ukuran', 40)->orderBy('id')->limit(6)->get();
        foreach (range(5, 0) as $monthsAgo) {
            $month = $today->startOfMonth()->subMonths($monthsAgo);
            foreach ($products as $index => $product) {
                $incoming = 40 + ($index * 7 + $monthsAgo * 11) % 30;
                $date = fn (int $day) => $month->addDays($day)->min($today)->toDateString();
                $stock->recordIncoming([
                    'id_barang' => $product->id, 'tanggal' => $date(2 + $index), 'jumlah' => $incoming,
                    'pemasok' => 'Bagian Produksi Sumber PVC', 'keterangan' => 'Data demo hasil cetak',
                ]);
                $stock->recordOutgoing([
                    'id_barang' => $product->id, 'tanggal' => $date(12 + $index), 'jumlah' => $incoming - 10 - $index,
                    'tujuan_penggunaan' => self::CUSTOMERS[($index + $monthsAgo) % count(self::CUSTOMERS)],
                    'keterangan' => 'Data demo pengiriman',
                ]);
            }
        }
    }
}
