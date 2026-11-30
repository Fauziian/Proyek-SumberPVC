<?php

namespace Tests\Feature\Report;

use App\Models\Absensi;
use App\Models\BarangMasuk;
use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/**
 * TASK-023 — Pengujian modul Laporan: rekap absensi PDF, payroll Excel,
 * dan mutasi stok Excel/PDF untuk Admin, HR, dan Gudang.
 */
class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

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

    /** Simpan isi unduhan Excel ke berkas sementara lalu muat dengan PhpSpreadsheet. */
    private function loadSpreadsheet(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->streamedContent());
        $spreadsheet = IOFactory::load($path);
        @unlink($path);

        return $spreadsheet;
    }

    private function product(string $code, int $stock = 0): BarangPvc
    {
        return BarangPvc::create([
            'nama_barang' => 'Produk Uji Laporan',
            'kode_barang' => $code,
            'kategori' => 'Outsole',
            'jenis' => 'Outsole Uji',
            'warna' => null,
            'satuan' => 'kodi',
            'stok_minimum' => 10,
            'stok_saat_ini' => $stock,
        ]);
    }

    public function test_report_pages_follow_role_access(): void
    {
        $this->get(route('reports.index'))->assertRedirect('/login');

        $this->actingAs($this->user('admin'))->get(route('admin.reports'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Reports/Index')->where('role', 'admin'));

        $this->actingAs($this->user('hr'))->get(route('reports.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Reports/Index')->where('role', 'hr'));

        $warehouse = $this->user('warehouse');
        $this->actingAs($warehouse)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($warehouse)->get(route('admin.reports'))->assertForbidden();

        // Ekspor mutasi stok bulanan khusus Admin.
        $this->actingAs($this->user('hr'))->get(route('admin.reports.stock.excel'))->assertForbidden();
    }

    public function test_attendance_recap_pdf_can_be_downloaded(): void
    {
        $karyawan = Karyawan::create([
            'nama' => 'Siti',
            'jabatan' => 'Operator Produksi',
            'tanggal_masuk' => '2024-01-01',
            'kategori_masa_kerja' => 'A',
            'is_active' => true,
        ]);
        Absensi::create([
            'id_karyawan' => $karyawan->id,
            'tanggal' => '2026-11-02',
            'jam_masuk' => '08:00',
            'jam_keluar' => '21:00',
            'durasi_jam' => 13,
            'jam_normal' => 13,
            'jam_lembur' => 0,
            'status_kehadiran' => 'Penuh',
            'sudah_pulang' => true,
        ]);

        foreach ([['hr', 'reports.attendance.pdf'], ['admin', 'admin.reports.attendance.pdf']] as [$role, $route]) {
            $this->actingAs($this->user($role))
                ->get(route($route, ['bulan' => '2026-11']))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertDownload('Laporan-Kehadiran-2026-11.pdf');
        }
    }

    public function test_payroll_excel_for_empty_period_shows_information_row(): void
    {
        $response = $this->actingAs($this->user('hr'))
            ->get(route('reports.payroll.excel', ['periode' => '2026-01']))
            ->assertOk()
            ->assertHeader('content-type', self::XLSX);

        $sheet = $this->loadSpreadsheet($response)->getActiveSheet();
        $this->assertSame('Belum ada slip gaji pada periode ini.', $sheet->getCell('A5')->getValue());
    }

    public function test_monthly_stock_excel_counts_only_production_not_initial_stock(): void
    {
        $product = $this->product('UJI-LAP-1', 0);
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => '2026-11-03', 'jumlah' => 50, 'jenis_transaksi' => BarangMasuk::JENIS_STOK_AWAL, 'keterangan' => 'Stok awal sistem']);
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => '2026-11-04', 'jumlah' => 20, 'jenis_transaksi' => BarangMasuk::JENIS_PRODUKSI]);

        $response = $this->actingAs($this->user('admin'))
            ->get(route('admin.reports.stock.excel', ['bulan' => '2026-11']))
            ->assertOk()
            ->assertHeader('content-type', self::XLSX);

        $sheet = $this->loadSpreadsheet($response)->getActiveSheet();
        $row = null;
        foreach ($sheet->getRowIterator(5) as $r) {
            if ($sheet->getCell('B'.$r->getRowIndex())->getValue() === 'UJI-LAP-1') {
                $row = $r->getRowIndex();
            }
        }

        $this->assertNotNull($row, 'Produk uji tidak ditemukan di laporan Excel.');
        $this->assertSame(20, (int) $sheet->getCell('E'.$row)->getValue());
    }

    public function test_warehouse_weekly_report_excludes_initial_stock_and_exports(): void
    {
        $product = $this->product('UJI-LAP-2', 0);
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => '2026-11-02', 'jumlah' => 100, 'jenis_transaksi' => BarangMasuk::JENIS_STOK_AWAL]);
        BarangMasuk::create(['id_barang' => $product->id, 'tanggal' => '2026-11-03', 'jumlah' => 30, 'jenis_transaksi' => BarangMasuk::JENIS_PRODUKSI]);

        $warehouse = $this->user('warehouse');

        $this->actingAs($warehouse)
            ->get(route('stock.weekly-report', ['type' => 'weekly', 'date' => '2026-11-03']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/WeeklyReport')
                ->where('totals.masuk', 30)
                ->where('period.start', '02 Nov 2026')
                ->has('rows', 1)
            );

        $this->actingAs($warehouse)
            ->get(route('stock.report.excel', ['type' => 'monthly', 'date' => '2026-11-01']))
            ->assertOk()
            ->assertHeader('content-type', self::XLSX);

        $this->actingAs($warehouse)
            ->get(route('stock.report.pdf', ['type' => 'weekly', 'date' => '2026-11-03']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // HR tidak dapat membuka laporan gudang.
        $this->actingAs($this->user('hr'))->get(route('stock.weekly-report'))->assertForbidden();
    }
}
