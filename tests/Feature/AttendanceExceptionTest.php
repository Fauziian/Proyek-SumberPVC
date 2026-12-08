<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Ketidakhadiran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttendanceExceptionTest extends TestCase
{
    use RefreshDatabase;

    private function hr(): User
    {
        return User::create([
            'nama' => 'HR Uji', 'username' => 'hr.absensi.uji',
            'role' => 'hr', 'password' => 'password', 'is_active' => true,
        ]);
    }

    private function employee(): Karyawan
    {
        return Karyawan::create([
            'nama' => 'Karyawan Tanpa Akun', 'jabatan' => 'Produksi',
            'tanggal_masuk' => '2025-01-01', 'kategori_masa_kerja' => 'A', 'is_active' => true,
        ]);
    }

    private function submit(Karyawan $employee, string $type, string $start, ?string $end = null): Ketidakhadiran
    {
        $this->post(route('attendance.exceptions.store'), [
            'id_karyawan' => $employee->id, 'jenis' => $type, 'mulai' => $start,
            'selesai' => $end ?? $start, 'alasan' => 'Keterangan uji HR',
        ])->assertSessionHasNoErrors();

        return Ketidakhadiran::latest('id')->firstOrFail();
    }

    private function review(Ketidakhadiran $item, array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('attendance.exceptions.review', $item), [...['keputusan' => 'setujui'], ...$data]);
    }

    public function test_izin_quota_is_counted_per_month_and_conflicting_check_in_is_blocked(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));
        $employee = $this->employee();
        $this->actingAs($this->hr());
        $crossMonth = $this->submit($employee, 'izin', '2026-10-30', '2026-11-02');

        $this->get(route('attendance.exceptions.show', $crossMonth))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('hari', ['2026-10-30', '2026-10-31', '2026-11-02'])
            ->where('indikator.izin.0.diajukan', 2)
            ->where('indikator.izin.1.diajukan', 1));

        $this->post(route('attendance.check-in'), [
            'id_karyawan' => $employee->id, 'tanggal' => '2026-11-02', 'jam_masuk' => '08:00',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('absensi', 0);
        $this->review($crossMonth)->assertSessionHasNoErrors();

        $extra = $this->submit($employee, 'izin', '2026-11-10', '2026-11-11');
        $this->review($extra)->assertSessionHasErrors('catatan');
        $this->review($extra, ['catatan' => 'Pengecualian disetujui HR.'])->assertSessionHasNoErrors();
        $this->get(route('attendance.exceptions.index', ['bulan' => '2026-11']))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('rekap.0.hadir', 0)->where('rekap.0.izin', 3));

        $this->review($crossMonth, ['keputusan' => 'batal', 'catatan' => 'Keterangan tanggal diperbaiki.'])->assertSessionHasNoErrors();
        $this->post(route('attendance.check-in'), [
            'id_karyawan' => $employee->id, 'tanggal' => '2026-11-02', 'jam_masuk' => '08:00',
        ])->assertSessionHas('success');
        $this->post(route('attendance.exceptions.store'), [
            'id_karyawan' => $employee->id, 'jenis' => 'sakit', 'mulai' => '2026-11-02', 'selesai' => '2026-11-02',
        ])->assertSessionHasErrors('mulai');
        $this->assertDatabaseCount('absensi', 1);
        $this->get(route('reports.attendance.pdf', ['bulan' => '2026-11']))->assertDownload('Laporan-Kehadiran-2026-11.pdf');
    }

    public function test_sick_days_require_evidence_when_continuous_and_repetition_only_flags_a_review(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));
        Storage::fake('local');
        $employee = $this->employee();
        $this->actingAs($this->hr());

        $first = $this->submit($employee, 'sakit', '2026-11-07');
        $this->review($first)->assertSessionHasNoErrors();
        $continuation = $this->submit($employee, 'sakit', '2026-11-09');
        $this->review($continuation)->assertSessionHasErrors('bukti');
        $this->review($continuation, ['bukti' => UploadedFile::fake()->image('surat.png')])->assertSessionHasNoErrors();
        $this->get(route('attendance.exceptions.proof', $continuation))->assertDownload('bukti-absensi-'.$continuation->id.'.png');

        $second = $this->submit($employee, 'sakit', '2026-11-16');
        $this->review($second)->assertSessionHasNoErrors();
        $third = $this->submit($employee, 'sakit', '2026-11-23');
        $this->get(route('attendance.exceptions.show', $third))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('indikator.sakit.0.kejadian', 3)
            ->where('indikator.wajib_bukti', false)
            ->where('indikator.perlu_tinjau', true));
        $this->review($third)->assertSessionHasNoErrors();

        $this->post(route('attendance.exceptions.store'), [
            'id_karyawan' => $employee->id, 'jenis' => 'tanpa_keterangan',
            'mulai' => '2026-11-25', 'selesai' => '2026-11-25',
        ])->assertSessionHasNoErrors();
        $absent = Ketidakhadiran::latest('id')->firstOrFail();
        $this->assertSame(Ketidakhadiran::TERVERIFIKASI, $absent->status);
        $this->assertSame('HR Uji', $absent->diputuskan_oleh);
        $this->review($absent)->assertSessionHasErrors('keputusan');
        $this->get(route('attendance.exceptions.index', ['bulan' => '2026-11']))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('rekap.0.sakit', 4)->where('rekap.0.tanpa_keterangan', 1));
        $this->review($absent, ['keputusan' => 'batal', 'catatan' => 'Karyawan memberi kabar.'])->assertSessionHasNoErrors();
        $this->assertSame(Ketidakhadiran::DIBATALKAN, $absent->fresh()->status);

        $outsider = User::create(['nama' => 'Gudang Uji', 'username' => 'gudang.absensi.uji', 'role' => 'warehouse',
            'password' => 'password', 'is_active' => true]);
        $this->actingAs($outsider)->getJson(route('attendance.exceptions.proof', $continuation))->assertForbidden();
    }
}
