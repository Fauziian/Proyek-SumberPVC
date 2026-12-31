<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\KomponenGaji;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BugFixesRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_bug_006_payroll_cannot_be_finalized_when_open_attendance_exists_in_period(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);
        $karyawan = Karyawan::create([
            'nama' => 'Sari',
            'jabatan' => 'Operator',
            'tanggal_masuk' => '2024-01-01',
            'kategori_masa_kerja' => 'A',
            'is_active' => true,
        ]);

        $attendance = Absensi::create([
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

        $slip = KomponenGaji::create([
            'id_karyawan' => $karyawan->id,
            'periode' => now()->format('Y-m'),
            'gaji_pokok' => 100_000,
            'tunjangan' => 0,
            'potongan' => 0,
            'insentif_lembur' => 0,
            'total_gaji' => 100_000,
            'status' => 'draft',
        ]);

        $this->actingAs($hr)
            ->from(route('payroll.index'))
            ->put(route('payroll.finalize', $slip))
            ->assertRedirect(route('payroll.index'))
            ->assertSessionHas('error');

        $this->assertSame('draft', $slip->fresh()->status);

        $attendance->update([
            'jam_keluar' => '16:00',
            'durasi_jam' => 8,
            'jam_normal' => 8,
            'sudah_pulang' => true,
        ]);

        $this->actingAs($hr)
            ->from(route('payroll.index'))
            ->put(route('payroll.finalize', $slip))
            ->assertRedirect(route('payroll.index'))
            ->assertSessionHas('success');

        $this->assertSame('final', $slip->fresh()->status);
    }

    public function test_bug_007_stock_filter_separates_kritis_and_menipis(): void
    {
        $warehouse = User::factory()->create(['role' => 'warehouse']);

        $kritis = BarangPvc::create([
            'nama_barang' => 'Outsole Kritis',
            'kode_barang' => 'UJI-KRT-40',
            'kategori' => 'Outsole',
            'jenis' => 'Model K',
            'ukuran' => 40,
            'kode_model' => 'MK-40',
            'satuan' => 'kodi',
            'stok_minimum' => 25,
            'stok_saat_ini' => 20,
        ]);

        $menipis = BarangPvc::create([
            'nama_barang' => 'Outsole Menipis',
            'kode_barang' => 'UJI-MNP-41',
            'kategori' => 'Outsole',
            'jenis' => 'Model M',
            'ukuran' => 41,
            'kode_model' => 'MM-41',
            'satuan' => 'kodi',
            'stok_minimum' => 25,
            'stok_saat_ini' => 28,
        ]);

        $this->assertSame('kritis', $kritis->status_stok);
        $this->assertSame('menipis', $menipis->status_stok);

        $this->actingAs($warehouse)
            ->get(route('stock.available', ['status' => 'menipis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.id', $menipis->id)
                ->where('items.data.0.status_stok', 'menipis')
            );

        $this->actingAs($warehouse)
            ->get(route('stock.available', ['status' => 'kritis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.id', $kritis->id)
                ->where('items.data.0.status_stok', 'kritis')
            );
    }

    public function test_bug_004_evidence_storage_uses_configured_evidence_disk(): void
    {
        Storage::fake('s3');
        config()->set('filesystems.evidence_disk', 's3');

        $warehouse = User::factory()->create(['role' => 'warehouse']);
        $product = BarangPvc::create([
            'nama_barang' => 'Tali Bukti',
            'kode_barang' => 'TJ-BKT-39',
            'kategori' => 'Tali Jepit',
            'jenis' => 'Reguler',
            'warna' => 'Hitam',
            'ukuran' => 39,
            'kode_model' => 'REG-39',
            'satuan' => 'kodi',
            'stok_minimum' => 5,
            'stok_saat_ini' => 10,
        ]);

        $this->actingAs($warehouse)->post(route('stock.incoming.store'), [
            'foto' => UploadedFile::fake()->image('bukti.jpg'),
            'items' => [
                ['id_barang' => $product->id, 'tanggal' => now()->toDateString(), 'jumlah' => 5],
            ],
        ])->assertSessionHasNoErrors();

        $files = Storage::disk('s3')->allFiles('pengesahan-stok');
        $this->assertCount(1, $files);
    }

    /** Tanggal 31 tidak boleh menggeser periode bulan yang lebih pendek ke bulan berikutnya. */
    public static function tanggalProses(): array
    {
        return [
            'November diproses tanggal 30' => ['2026-12-30 09:00', '2026-11'],
            'November diproses tanggal 31' => ['2026-12-31 09:00', '2026-11'],
            'Februari diproses tanggal 29' => ['2027-03-29 09:00', '2027-02'],
        ];
    }

    #[DataProvider('tanggalProses')]
    public function test_bug_005_payroll_uses_tenure_rate_and_correct_month_on_any_day(string $sekarang, string $periode): void
    {
        $this->travelTo(Carbon::parse($sekarang));
        $hr = User::factory()->create(['role' => 'hr']);
        $karyawan = $this->karyawanDenganAbsensi('2020-01-01', $periode.'-10', true);

        $this->actingAs($hr)
            ->post(route('payroll.calculate'), ['periode' => $periode])
            ->assertSessionHas('success');

        $slip = KomponenGaji::where('id_karyawan', $karyawan->id)->where('periode', $periode)->firstOrFail();
        $this->assertEquals(17_000, $slip->tarif_per_jam);
        $this->assertEquals(136_000, $slip->total_gaji);
    }

    #[DataProvider('tanggalProses')]
    public function test_bug_006_finalize_is_rejected_for_open_attendance_on_any_day(string $sekarang, string $periode): void
    {
        $this->travelTo(Carbon::parse($sekarang));
        $hr = User::factory()->create(['role' => 'hr']);
        $karyawan = $this->karyawanDenganAbsensi('2024-01-01', $periode.'-10', false);
        $slip = KomponenGaji::create([
            'id_karyawan' => $karyawan->id,
            'periode' => $periode,
            'gaji_pokok' => 0,
            'tunjangan' => 0,
            'potongan' => 0,
            'insentif_lembur' => 0,
            'total_gaji' => 0,
            'status' => 'draft',
        ]);

        $this->actingAs($hr)
            ->put(route('payroll.finalize', $slip))
            ->assertSessionHas('error');

        $this->assertSame('draft', $slip->fresh()->status);
    }

    public function test_bug_006_finalize_recalculates_draft_after_checkout(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 09:00'));
        $hr = User::factory()->create(['role' => 'hr']);
        $karyawan = $this->karyawanDenganAbsensi('2024-01-01', '2026-11-10', false);

        $this->actingAs($hr)->post(route('payroll.calculate'), ['periode' => '2026-11']);
        $slip = KomponenGaji::where('id_karyawan', $karyawan->id)->firstOrFail();
        $this->assertEquals(0, $slip->total_gaji);

        $absensi = Absensi::where('id_karyawan', $karyawan->id)->firstOrFail();
        $this->put(route('attendance.check-out', $absensi), ['durasi_jam' => 8])->assertSessionHas('success');
        $this->put(route('payroll.finalize', $slip))->assertSessionHas('success');

        $slip->refresh();
        $this->assertSame('final', $slip->status);
        $this->assertEquals(96_000, $slip->total_gaji);
        $this->assertEquals(1, $slip->hari_hadir);
        $this->assertCount(1, $slip->rincian['absensi']);
    }

    private function karyawanDenganAbsensi(string $tanggalMasuk, string $tanggal, bool $sudahPulang): Karyawan
    {
        $karyawan = Karyawan::create([
            'nama' => 'Karyawan Uji',
            'jabatan' => 'Operator',
            'tanggal_masuk' => $tanggalMasuk,
            'kategori_masa_kerja' => 'A',
            'is_active' => true,
        ]);

        Absensi::create([
            'id_karyawan' => $karyawan->id,
            'tanggal' => $tanggal,
            'jam_masuk' => '08:00',
            'jam_keluar' => $sudahPulang ? '16:00' : '08:00',
            'durasi_jam' => $sudahPulang ? 8 : 0,
            'jam_normal' => $sudahPulang ? 8 : 0,
            'jam_lembur' => 0,
            'status_kehadiran' => 'Penuh',
            'sudah_pulang' => $sudahPulang,
        ]);

        return $karyawan;
    }
}
