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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * TASK-040 / TASK-024 — Pengujian dashboard 5 peran, grafik Recharts, dan BUG-009 (BR-12).
 */
class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_all_five_roles_dashboard_render_charts_and_stats(): void
    {
        $expected = [
            'admin' => ['tren_mutasi', 'tren_gaji', 'kehadiran_harian'],
            'hr' => ['kehadiran_harian', 'tren_gaji'],
            'warehouse' => ['mutasi_harian', 'komposisi_stok', 'stok_per_kategori'],
            'warehouse_head' => ['mutasi_harian', 'komposisi_stok', 'stok_per_kategori'],
            'leadership' => ['mutasi_harian', 'komposisi_stok', 'stok_per_kategori'],
        ];

        foreach ($expected as $role => $keys) {
            $user = $this->user($role);

            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(function (Assert $page) use ($role, $keys) {
                    $page->component('Dashboard')->where('role', $role)->has('stats');
                    foreach ($keys as $key) {
                        $page->has("charts.{$key}");
                    }
                });
        }
    }

    public function test_warehouse_daily_movement_chart_counts_incoming_and_shipments(): void
    {
        $product = BarangPvc::create([
            'nama_barang' => 'Produk Grafik',
            'kode_barang' => 'UJI-GRAFIK',
            'kategori' => 'Outsole',
            'jenis' => 'Outsole Grafik',
            'ukuran' => 40,
            'kode_model' => 'GFK-40',
            'satuan' => 'kodi',
            'stok_minimum' => 10,
            'stok_saat_ini' => 80,
        ]);
        $today = now()->toDateString();
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => $today, 'jumlah' => 35]);
        BarangKeluar::create(['id_barang' => $product->id, 'tanggal' => $today, 'jumlah' => 15, 'tujuan_penggunaan' => 'Toko Uji']);

        $this->actingAs($this->user('warehouse'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('charts.mutasi_harian', 7)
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
                    ->where('charts.kehadiran_harian.6.belum_pulang', 1)
                    ->where('charts.kehadiran_harian.6.penuh', 0)
                );
        }
    }

    public function test_admin_dashboard_does_not_fallback_to_previous_month_when_current_month_is_empty(): void
    {
        $karyawan = Karyawan::create([
            'nama' => 'Budi',
            'jabatan' => 'Operator',
            'tanggal_masuk' => '2024-01-01',
            'kategori_masa_kerja' => 'A',
            'is_active' => true,
        ]);
        KomponenGaji::create([
            'id_karyawan' => $karyawan->id,
            'periode' => now()->subMonthNoOverflow()->format('Y-m'),
            'gaji_pokok' => 500_000,
            'tunjangan' => 0,
            'potongan' => 0,
            'insentif_lembur' => 0,
            'total_gaji' => 500_000,
            'status' => 'final',
        ]);

        $this->actingAs($this->user('admin'))->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total_gaji_bulan_ini', 0)
            );
    }

    public static function tanggalKartuGaji(): array
    {
        return [
            'tanggal 31 Desember' => ['2026-12-31', '2026-11'],
            'tanggal 29 Maret' => ['2026-03-29', '2026-02'],
            'pertengahan bulan' => ['2026-12-15', '2026-11'],
            'awal tahun' => ['2027-01-31', '2026-12'],
        ];
    }

    #[DataProvider('tanggalKartuGaji')]
    public function test_hr_dashboard_shows_previous_month_payroll_on_any_date(string $hariIni, string $bulanLalu): void
    {
        $this->travelTo($hariIni.' 09:00:00');
        $karyawan = Karyawan::create([
            'nama' => 'Budi',
            'jabatan' => 'Operator',
            'tanggal_masuk' => '2024-01-01',
            'kategori_masa_kerja' => 'A',
            'is_active' => true,
        ]);
        foreach ([$bulanLalu => 500_000, substr($hariIni, 0, 7) => 900_000] as $periode => $total) {
            KomponenGaji::create([
                'id_karyawan' => $karyawan->id,
                'periode' => $periode,
                'gaji_pokok' => $total,
                'total_gaji' => $total,
                'status' => 'final',
            ]);
        }

        $this->actingAs($this->user('hr'))->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total_payroll_bulan_lalu', 500_000)
            );
    }
}
