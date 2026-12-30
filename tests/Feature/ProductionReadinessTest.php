<?php

namespace Tests\Feature;

use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\Ketidakhadiran;
use App\Models\User;
use App\Services\StockApprovalService;
use Database\Seeders\ProductionAccountSeeder;
use Database\Seeders\ProductionDemoSeeder;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['admin', 'hr', 'warehouse', 'warehouse_head', 'leadership'];

    private function setPasswords(): void
    {
        foreach (self::ROLES as $role) {
            config()->set("seeder.passwords.{$role}", "rahasia-uji-{$role}");
        }
    }

    public function test_seeder_creates_five_working_accounts_and_keeps_changed_passwords(): void
    {
        $this->setPasswords();
        $this->seed(ProductionAccountSeeder::class);

        $this->assertDatabaseCount('users', 5);
        foreach (self::ROLES as $role) {
            $user = User::where('username', $role)->where('role', $role)->firstOrFail();
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check("rahasia-uji-{$role}", $user->password));
        }

        User::where('username', 'admin')->firstOrFail()->update(['password' => 'sudah-diganti-admin']);
        $this->seed(ProductionAccountSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertTrue(Hash::check('sudah-diganti-admin', User::where('username', 'admin')->value('password')));
    }

    public function test_seeder_creates_nothing_when_a_password_is_missing(): void
    {
        $this->setPasswords();
        config()->set('seeder.passwords.leadership', null);

        try {
            $this->seed(ProductionAccountSeeder::class);
            $this->fail('Seeder seharusnya menolak kata sandi kosong.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('SEED_LEADERSHIP_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_demo_seeder_adds_consistent_data_without_new_accounts_and_only_once(): void
    {
        $this->setPasswords();
        $this->seed([ProductionAccountSeeder::class, ProductionDemoSeeder::class]);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('karyawan', 23);
        $this->assertDatabaseCount('komponen_gaji', 46);
        $this->assertDatabaseMissing('absensi', ['tanggal' => now('Asia/Jakarta')->toDateString()]);
        foreach (BarangPvc::withSum('barangMasuk', 'jumlah')->withSum('barangKeluar', 'jumlah')->get() as $item) {
            $this->assertSame((int) $item->stok_saat_ini, $item->barang_masuk_sum_jumlah - $item->barang_keluar_sum_jumlah);
        }

        $this->expectException(RuntimeException::class);
        $this->seed(ProductionDemoSeeder::class);
    }

    public function test_b2_disk_can_be_created(): void
    {
        config()->set('filesystems.disks.b2', [
            ...config('filesystems.disks.b2'),
            'key' => 'uji', 'secret' => 'uji', 'region' => 'us-west-004', 'bucket' => 'uji',
            'endpoint' => 'https://b2.example.test',
        ]);

        $this->assertInstanceOf(AwsS3V3Adapter::class, Storage::disk('b2'));
    }

    public function test_failed_attendance_record_and_review_remove_files_from_evidence_disk(): void
    {
        Storage::fake('b2');
        config()->set('filesystems.evidence_disk', 'b2');
        $this->travelTo('2026-11-30 10:00:00');
        $this->actingAs(User::create([
            'nama' => 'HR Uji', 'username' => 'hr.uji', 'role' => 'hr', 'password' => 'password', 'is_active' => true,
        ]));
        $employee = Karyawan::create([
            'nama' => 'Karyawan Uji', 'jabatan' => 'Produksi', 'tanggal_masuk' => '2025-01-01',
            'kategori_masa_kerja' => 'A', 'is_active' => true,
        ]);
        $data = [
            'id_karyawan' => $employee->id, 'jenis' => 'sakit', 'mulai' => '2026-11-09', 'selesai' => '2026-11-09',
            'bukti' => UploadedFile::fake()->image('surat.png'),
        ];

        $this->post(route('attendance.exceptions.store'), $data)->assertSessionHasNoErrors();
        $this->assertCount(1, Storage::disk('b2')->allFiles('bukti-absensi'));

        // Tanggal yang sama ditolak setelah berkas kedua tersimpan.
        $this->post(route('attendance.exceptions.store'), [...$data, 'bukti' => UploadedFile::fake()->image('dua.png')])
            ->assertSessionHasErrors('mulai');
        $this->assertCount(1, Storage::disk('b2')->allFiles('bukti-absensi'));

        // Bukti kedua pada catatan yang sama juga ditolak setelah tersimpan.
        $this->post(route('attendance.exceptions.review', Ketidakhadiran::firstOrFail()), [
            'keputusan' => 'setujui', 'bukti' => UploadedFile::fake()->image('tiga.png'),
        ])->assertSessionHasErrors('bukti');
        $this->assertCount(1, Storage::disk('b2')->allFiles('bukti-absensi'));
    }

    public function test_stock_report_pdf_handles_the_full_demo_catalog(): void
    {
        $this->setPasswords();
        $this->seed([ProductionAccountSeeder::class, ProductionDemoSeeder::class]);

        $response = $this->actingAs(User::where('role', 'leadership')->firstOrFail())
            ->get(route('stock.report.pdf', ['type' => 'monthly']));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_vercel_runs_near_the_database_and_ships_its_ca_certificate(): void
    {
        $vercel = json_decode(file_get_contents(base_path('vercel.json')), true);
        $this->assertSame(['sin1'], $vercel['regions']);
        // vercel-php 0.9.0 belum mendukung Fluid compute: setiap request gagal 500 (vercel-community/php#650).
        $this->assertFalse($vercel['fluid']);
        $certificate = openssl_x509_parse(file_get_contents(database_path('certs/isrg-root-x1.pem')));
        $this->assertSame('ISRG Root X1', $certificate['subject']['CN']);
        $this->assertStringContainsString('/database/certs/isrg-root-x1.pem', file_get_contents(base_path('api/index.php')));
    }

    public function test_uploads_stay_below_the_vercel_request_limit(): void
    {
        $passes = fn (int $kilobytes) => Validator::make(
            ['foto' => UploadedFile::fake()->image('bukti.jpg')->size($kilobytes)],
            ['foto' => StockApprovalService::photoRules()],
        )->passes();
        $this->assertTrue($passes(4096));
        $this->assertFalse($passes(4097));

        $this->actingAs(User::create([
            'nama' => 'HR Uji', 'username' => 'hr.uji', 'role' => 'hr', 'password' => 'password', 'is_active' => true,
        ]))->post(route('attendance.exceptions.store'), [
            'bukti' => UploadedFile::fake()->image('surat.jpg')->size(4097),
        ])->assertSessionHasErrors('bukti');
    }
}
