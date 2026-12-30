<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Karyawan;
use App\Models\Ketidakhadiran;
use App\Services\AttendanceExceptionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceExceptionController extends Controller
{
    public function __construct(private AttendanceExceptionService $attendance) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'karyawan' => ['nullable', 'integer'],
        ]);
        $month = $filters['bulan'] ?? (isset($filters['tanggal']) ? substr($filters['tanggal'], 0, 7) : now('Asia/Jakarta')->format('Y-m'));
        $start = CarbonImmutable::parse($month.'-01');
        $end = $start->endOfMonth();
        $exceptions = $this->attendance->approvedMonthly($month);
        $present = Absensi::whereBetween('tanggal', [$start->toDateString(), $end->addDay()->toDateString()])
            ->whereDate('tanggal', '<=', $end->toDateString())->selectRaw('id_karyawan, COUNT(*) as jumlah')
            ->groupBy('id_karyawan')->pluck('jumlah', 'id_karyawan');
        $staff = Karyawan::query()->where('is_active', true)->orWhereIn('id', $exceptions->keys()->merge($present->keys())->unique())
            ->orderBy('nama')->get(['id', 'nama', 'is_active']);

        return Inertia::render('Attendance/Exceptions', [
            'bulan' => $month,
            'hari_ini' => now('Asia/Jakarta')->toDateString(),
            'tanggal_awal' => $filters['tanggal'] ?? now('Asia/Jakarta')->toDateString(),
            'karyawan_awal' => $filters['karyawan'] ?? null,
            'aturan' => $this->attendance->rules(),
            'karyawan' => $staff->where('is_active', true)->values(),
            'rekap' => $staff->map(fn ($employee) => [
                'id' => $employee->id, 'nama' => $employee->nama,
                'hadir' => (int) ($present[$employee->id] ?? 0),
                'izin' => (int) ($exceptions[$employee->id]['izin'] ?? 0),
                'sakit' => (int) ($exceptions[$employee->id]['sakit'] ?? 0),
                'tanpa_keterangan' => (int) ($exceptions[$employee->id]['tanpa_keterangan'] ?? 0),
            ]),
            'items' => Ketidakhadiran::with('karyawan:id,nama')
                ->where('mulai', '<=', $end->toDateString())->where('selesai', '>=', $start->toDateString())
                ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")->latest('id')
                ->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_karyawan' => ['required', 'integer', 'exists:karyawan,id'],
            'jenis' => ['required', Rule::in(Ketidakhadiran::TYPES)],
            'mulai' => ['required', 'date_format:Y-m-d'],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
            'alasan' => ['required_if:jenis,izin', 'nullable', 'string', 'max:500'],
            'bukti' => $this->proofRules(),
        ]);

        $item = $this->attendance->submit($data, $request->user()->nama, $request->file('bukti'));

        return redirect()->route('attendance.exceptions.show', $item)
            ->with('success', $item->status === Ketidakhadiran::TERVERIFIKASI
                ? 'Tanpa Keterangan berhasil dicatat dan sudah masuk rekap.'
                : 'Keterangan dicatat dan menunggu verifikasi HR.');
    }

    public function show(Ketidakhadiran $ketidakhadiran): Response
    {
        return Inertia::render('Attendance/ExceptionDetail', [
            'item' => $ketidakhadiran->load('karyawan:id,nama'),
            'hari' => $this->attendance->days($ketidakhadiran),
            'indikator' => $this->attendance->metrics($ketidakhadiran),
            'ada_bukti' => $ketidakhadiran->bukti !== null,
        ]);
    }

    public function review(Request $request, Ketidakhadiran $ketidakhadiran): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'tolak', 'batal'])],
            'catatan' => ['required_if:keputusan,tolak,batal', 'nullable', 'string', 'max:500'],
            'bukti' => $request->input('keputusan') === 'setujui' ? $this->proofRules() : ['prohibited'],
        ]);
        $this->attendance->review($ketidakhadiran, $data['keputusan'], $data['catatan'] ?? null, $request->user()->nama, $request->file('bukti'));

        return back()->with('success', 'Keputusan verifikasi berhasil dicatat.');
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jatah_izin' => ['required', 'integer', 'between:0,31'],
            'sakit_wajib_bukti' => ['required', 'integer', 'between:1,31'],
            'sakit_perlu_tinjau' => ['required', 'integer', 'between:1,31'],
            'hari_kerja' => ['required', 'array', 'min:1', 'max:7'],
            'hari_kerja.*' => ['required', 'integer', 'distinct', 'between:1,7'],
        ]);
        $this->attendance->saveRules($data);

        return back()->with('success', 'Aturan absensi berhasil diperbarui.');
    }

    public function proof(Ketidakhadiran $ketidakhadiran): StreamedResponse
    {
        $disk = Storage::disk(config('filesystems.evidence_disk', 'local'));
        abort_unless($ketidakhadiran->bukti && $disk->exists($ketidakhadiran->bukti), 404);

        return $disk->download($ketidakhadiran->bukti, 'bukti-absensi-'.$ketidakhadiran->id.'.'.pathinfo($ketidakhadiran->bukti, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function proofRules(): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'];
    }
}
