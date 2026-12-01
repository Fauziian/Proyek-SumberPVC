<?php

namespace Tests\Feature\Dashboard;

use App\Models\Absensi;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\KomponenGaji;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * TASK-024 — Pengujian dashboard: ringkasan per role dan data grafik Recharts.
 */
class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman Inertia memuat aset Vite; manifest build tidak diperlukan saat tes.
        $this->withoutVite();
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_each_role_dashboard_renders_charts_for_that_role(): void
    {
        $expected = [
            'admin' => ['tren_mutasi', 'tren_gaji', 'kehadiran_harian'],
            'hr' => ['kehadiran_harian', 'tren_gaji'],
            'warehouse' => ['mutasi_harian', 'komposisi_stok', 'stok_per_kategori'],
        ];

        foreach ($expected as $role => $keys) {
            $user = $this->user($role);

            foreach (['dashboard', "{$role}.dashboard"] as $route) {
                $this->actingAs($user)->get(route($route))
                    ->assertOk()
                    ->assertInertia(function (Assert $page) use ($role, $keys) {
                        $page->component('Dashboard')->where('role', $role)->has('stats');
                        foreach ($keys as $key) {
                            $page->has("charts.{$key}");
                        }
                    });
            }
        }
    }

    public function test_warehouse_daily_movement_chart_counts_production_and_shipments(): void
    {
        $product = BarangPvc::create([
            'nama_barang' => 'Produk Grafik',
            'kode_barang' => 'UJI-GRAFIK',
            'kategori' => 'Outsole',
            'jenis' => 'Outsole Grafik',
            'satuan' => 'kodi',
            'stok_minimum' => 10,
            'stok_saat_ini' => 80,
        ]);
        $today = now()->toDateString();
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => $today, 'jumlah' => 100, 'jenis_transaksi' => BarangMasuk::JENIS_STOK_AWAL]);
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => $today, 'jumlah' => 35, 'jenis_transaksi' => BarangMasuk::JENIS_PRODUKSI]);
        BarangKeluar::create(['id_barang' => $product->id, 'tanggal' => $today, 'jumlah' => 15, 'tujuan_penggunaan' => 'Toko Uji']);

        $this->actingAs($this->user('warehouse'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('charts.mutasi_harian', 7)
                // Hari ini berada di posisi terakhir; stok awal tidak dihitung sebagai produksi.
                ->where('charts.mutasi_harian.6.masuk', 35)
                ->where('charts.mutasi_harian.6.keluar', 15)
                ->has('charts.komposisi_stok', 4)
                ->where('charts.stok_per_kategori', fn ($rows) => collect($rows)->contains(
                    fn ($row) => $row['kategori'] === 'Outsole' && $row['total'] >= 80
                ))
            );
    }

    public function test_payroll_and_attendance_charts_for_hr_and_admin(): void
    {
        $karyawan = Karyawan::create([
            'nama' => 'Rina',
            'jabatan' => 'Operator Produksi',
            'tanggal_masuk' => '2024-01-01',
            'kategori_masa_kerja' => 'A',
            'is_active' => true,
        ]);
        Absensi::create([
            'id_karyawan' => $karyawan->id,
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '08:00',
            'jam_keluar' => '08:00',
            'durasi_jam' => 0,
            'jam_normal' => 0,
            'jam_lembur' => 0,
            'status_kehadiran' => 'Penuh',
            'sudah_pulang' => false,
        ]);
        KomponenGaji::create([
            'id_karyawan' => $karyawan->id,
            'periode' => now()->format('Y-m'),
            'gaji_pokok' => 2_000_000,
            'tunjangan' => 0,
            'potongan' => 0,
            'insentif_lembur' => 500_000,
            'total_gaji' => 2_500_000,
            'status' => 'final',
        ]);

        foreach (['hr', 'admin'] as $role) {
            $this->actingAs($this->user($role))->get(route('dashboard'))
                ->assertInertia(fn (Assert $page) => $page
                    ->has('charts.tren_gaji', 6)
                    ->where('charts.tren_gaji.5.total', 2_500_000)
                    ->where('charts.tren_gaji.5.final', 2_500_000)
                    ->has('charts.kehadiran_harian', 7)
                    // Absensi yang belum check-out dihitung sebagai "Belum Pulang", bukan "Penuh".
                    ->where('charts.kehadiran_harian.6.belum_pulang', 1)
                    ->where('charts.kehadiran_harian.6.penuh', 0)
                );
        }
    }
}
