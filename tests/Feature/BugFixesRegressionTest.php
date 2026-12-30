<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\KomponenGaji;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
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
}
