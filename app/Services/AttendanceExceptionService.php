<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Karyawan;
use App\Models\Ketidakhadiran;
use App\Models\KomponenGaji;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttendanceExceptionService
{
    public function rules(): array
    {
        $row = (array) DB::table('aturan_absensi')->where('id', 1)->first();
        unset($row['id']);
        $row['hari_kerja'] = json_decode($row['hari_kerja'], true, flags: JSON_THROW_ON_ERROR);

        return $row;
    }

    public function saveRules(array $data): void
    {
        $days = array_map('intval', $data['hari_kerja']);
        sort($days);
        DB::table('aturan_absensi')->where('id', 1)->update([...$data, 'hari_kerja' => json_encode($days)]);
    }

    public function forDate(string $date): Collection
    {
        return Ketidakhadiran::withDays()->active()->where('hari.tanggal', $date)
            ->get(['ketidakhadiran.id', 'id_karyawan', 'jenis', 'status'])->keyBy('id_karyawan');
    }

    public function approvedMonthly(string $month): Collection
    {
        $start = CarbonImmutable::parse($month.'-01');
        return Ketidakhadiran::withDays()->where('status', Ketidakhadiran::TERVERIFIKASI)
            ->whereBetween('hari.tanggal', [$start->toDateString(), $start->endOfMonth()->toDateString()])
            ->selectRaw('id_karyawan, jenis, COUNT(*) as jumlah')->groupBy('id_karyawan', 'jenis')
            ->get()->groupBy('id_karyawan')->map(fn ($rows) => $rows->pluck('jumlah', 'jenis'));
    }

    public function submit(array $data, string $actor, ?UploadedFile $file): Ketidakhadiran
    {
        $rules = $this->rules();
        $start = CarbonImmutable::parse($data['mulai'], 'Asia/Jakarta');
        $end = CarbonImmutable::parse($data['selesai'], 'Asia/Jakarta');
        if ($start->diffInDays($end) > 62) {
            $this->invalid('selesai', 'Maksimum rentang satu catatan adalah 63 hari kalender.');
        }
        if ($data['jenis'] !== 'izin' && $end->greaterThan(now('Asia/Jakarta')->startOfDay())) {
            $this->invalid('selesai', 'Sakit dan Tanpa Keterangan hanya bisa dicatat sampai hari ini.');
        }

        $days = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            if (in_array($day->dayOfWeekIso, $rules['hari_kerja'], true)) {
                $days[] = $day->toDateString();
            }
        }
        if (!$days) {
            $this->invalid('mulai', 'Rentang tanggal tidak mencakup hari kerja yang ditetapkan HR.');
        }

        $path = $file ? $this->storeFile($file) : null;
        try {
            return DB::transaction(function () use ($data, $actor, $days, $path) {
                $employee = Karyawan::lockForUpdate()->findOrFail($data['id_karyawan']);
                if (!$employee->is_active || ($employee->tanggal_masuk && $days[0] < $employee->tanggal_masuk->toDateString())) {
                    $this->invalid('id_karyawan', 'Pilih karyawan aktif dan tanggal setelah atau pada tanggal mulai kerja.');
                }
                $this->guardFinal($employee->id, $days);
                if (Ketidakhadiran::withDays()->active()->where('id_karyawan', $employee->id)->whereIn('hari.tanggal', $days)->exists()) {
                    $this->invalid('mulai', 'Sudah ada catatan izin, sakit, atau tanpa keterangan pada salah satu tanggal.');
                }
                $this->guardPresence($employee->id, $days);

                $direct = $data['jenis'] === 'tanpa_keterangan';
                $record = Ketidakhadiran::create([
                    'id_karyawan' => $employee->id, 'jenis' => $data['jenis'],
                    'mulai' => $data['mulai'], 'selesai' => $data['selesai'],
                    'status' => $direct ? Ketidakhadiran::TERVERIFIKASI : Ketidakhadiran::MENUNGGU,
                    'diputuskan_oleh' => $direct ? $actor : null,
                    'diputuskan_pada' => $direct ? now() : null,
                    'alasan' => $data['alasan'] ?? null, 'bukti' => $path, 'dicatat_oleh' => $actor,
                ]);
                DB::table('hari_ketidakhadiran')->insert(array_map(fn ($date) => [
                    'ketidakhadiran_id' => $record->id, 'tanggal' => $date,
                ], $days));

                return $record;
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk(config('filesystems.evidence_disk', 'local'))->delete($path);
            }
            throw $exception;
        }
    }

    public function review(Ketidakhadiran $record, string $decision, ?string $note, string $actor, ?UploadedFile $file): void
    {
        $path = $file ? $this->storeFile($file) : null;
        try {
            DB::transaction(function () use ($record, $decision, $note, $actor, $path) {
                Karyawan::lockForUpdate()->findOrFail($record->id_karyawan);
                $item = Ketidakhadiran::lockForUpdate()->findOrFail($record->id);
                $days = $this->days($item);
                if ($decision === 'batal') {
                    if (!in_array($item->status, [Ketidakhadiran::MENUNGGU, Ketidakhadiran::TERVERIFIKASI], true)) {
                        $this->invalid('keputusan', 'Catatan ini sudah tidak aktif.');
                    }
                    if ($item->status === Ketidakhadiran::TERVERIFIKASI) {
                        $this->guardFinal($item->id_karyawan, $days);
                    }
                    $item->update([
                        'status' => Ketidakhadiran::DIBATALKAN, 'dibatalkan_oleh' => $actor,
                        'dibatalkan_pada' => now(), 'alasan_batal' => $note,
                    ]);

                    return;
                }

                if ($item->status !== Ketidakhadiran::MENUNGGU) {
                    $this->invalid('keputusan', 'Catatan ini sudah diputuskan.');
                }
                if ($path && $item->bukti) {
                    $this->invalid('bukti', 'Bukti sudah tersimpan untuk catatan ini.');
                }
                if ($decision === 'setujui') {
                    $this->guardFinal($item->id_karyawan, $days);
                    $this->guardPresence($item->id_karyawan, $days);
                    $metrics = $this->metrics($item);
                    if ($metrics['melewati_jatah'] && !$note) {
                        $this->invalid('catatan', 'Isi alasan pengecualian karena pengajuan melebihi jatah izin.');
                    }
                    if ($metrics['wajib_bukti'] && !$item->bukti && !$path) {
                        $this->invalid('bukti', 'Unggah surat keterangan sebelum memverifikasi sakit berturut-turut.');
                    }
                }
                $item->update([
                    'status' => $decision === 'setujui' ? Ketidakhadiran::TERVERIFIKASI : Ketidakhadiran::DITOLAK,
                    'diputuskan_oleh' => $actor, 'diputuskan_pada' => now(), 'catatan_keputusan' => $note,
                    'bukti' => $path ?? $item->bukti,
                ]);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk(config('filesystems.evidence_disk', 'local'))->delete($path);
            }
            throw $exception;
        }
    }

    public function days(Ketidakhadiran $item): array
    {
        return DB::table('hari_ketidakhadiran')->where('ketidakhadiran_id', $item->id)
            ->orderBy('tanggal')->pluck('tanggal')->all();
    }

    public function metrics(Ketidakhadiran $item): array
    {
        $rules = $this->rules();
        $days = $this->days($item);
        $months = collect($days)->groupBy(fn ($date) => substr($date, 0, 7));
        $metrics = ['izin' => [], 'sakit' => [], 'melewati_jatah' => false, 'wajib_bukti' => false, 'perlu_tinjau' => false];

        if ($item->jenis === 'izin') {
            foreach ($months as $month => $dates) {
                $start = CarbonImmutable::parse($month.'-01');
                $used = $this->otherApprovedDays($item)->whereBetween('hari.tanggal', [
                    $start->toDateString(), $start->endOfMonth()->toDateString(),
                ])->count();
                $remaining = max(0, $rules['jatah_izin'] - $used);
                $metrics['izin'][] = ['bulan' => $month, 'terpakai' => $used, 'sisa' => $remaining, 'diajukan' => $dates->count()];
                $metrics['melewati_jatah'] = $metrics['melewati_jatah'] || $dates->count() > $remaining;
            }
        } elseif ($item->jenis === 'sakit' && $days) {
            $start = CarbonImmutable::parse($days[0])->startOfMonth()->subMonth();
            $end = CarbonImmutable::parse(end($days))->endOfMonth()->addMonthNoOverflow()->endOfMonth();
            $all = $this->otherApprovedDays($item)->whereBetween('hari.tanggal', [$start->toDateString(), $end->toDateString()])
                ->pluck('hari.tanggal')->concat($days)->unique()->sort()->values();
            $groups = [];
            $previous = null;
            foreach ($all as $date) {
                if ($previous === null || $this->nextWorkday($previous, $rules['hari_kerja']) < $date) {
                    $groups[] = [];
                }
                $groups[array_key_last($groups)][] = $date;
                $previous = $date;
            }

            foreach ($groups as $group) {
                if (array_intersect($group, $days) && count($group) >= $rules['sakit_wajib_bukti']) {
                    $metrics['wajib_bukti'] = true;
                }
            }
            foreach ($months as $month => $dates) {
                $incidents = count(array_filter($groups, fn ($group) => collect($group)->contains(fn ($date) => str_starts_with($date, $month.'-'))));
                $metrics['sakit'][] = ['bulan' => $month, 'kejadian' => $incidents];
                $metrics['perlu_tinjau'] = $metrics['perlu_tinjau'] || $incidents >= $rules['sakit_perlu_tinjau'];
            }
        }

        return $metrics;
    }

    private function otherApprovedDays(Ketidakhadiran $item): \Illuminate\Database\Eloquent\Builder
    {
        return Ketidakhadiran::withDays()->where('id_karyawan', $item->id_karyawan)
            ->where('jenis', $item->jenis)->where('status', Ketidakhadiran::TERVERIFIKASI)
            ->where('ketidakhadiran.id', '!=', $item->id);
    }

    private function nextWorkday(string $date, array $weekdays): string
    {
        $next = CarbonImmutable::parse($date)->addDay();
        while (!in_array($next->dayOfWeekIso, $weekdays, true)) {
            $next = $next->addDay();
        }

        return $next->toDateString();
    }

    private function guardFinal(int $employee, array $days): void
    {
        $months = array_unique(array_map(fn ($date) => substr($date, 0, 7), $days));
        if (KomponenGaji::where('id_karyawan', $employee)->whereIn('periode', $months)->where('status', 'final')->exists()) {
            $this->invalid('keputusan', 'Salah satu periode penggajian sudah final. Catatan absensi tidak dapat diubah.');
        }
    }

    private function guardPresence(int $employee, array $days): void
    {
        if (Absensi::where('id_karyawan', $employee)->whereIn(DB::raw('DATE(tanggal)'), $days)->exists()) {
            $this->invalid('mulai', 'Salah satu tanggal sudah memiliki absen masuk. Periksa catatan hadir terlebih dahulu.');
        }
    }

    private function storeFile(UploadedFile $file): string
    {
        $diskName = config('filesystems.evidence_disk', 'local');
        $path = $file->store('bukti-absensi', $diskName);
        if (!$path) {
            $this->invalid('bukti', 'Bukti gagal disimpan.');
        }

        return $path;
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
