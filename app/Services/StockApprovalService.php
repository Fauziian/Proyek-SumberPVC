<?php

namespace App\Services;

use App\Models\BarangPvc;
use App\Models\PengajuanStok;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class StockApprovalService
{
    public function __construct(private StockService $stock) {}

    public static function photoRules(): array
    {
        return ['required', 'file', 'mimes:jpg,jpeg,png', 'image', 'max:4096', 'dimensions:max_width=5000,max_height=5000'];
    }

    public function submit(User $user, string $type, array $data, UploadedFile $photo, ?int $previousId): PengajuanStok
    {
        abort_unless($user->role === 'warehouse', 403);

        if ($previousId && !PengajuanStok::whereKey($previousId)->where('pengaju_id', $user->id)
            ->where('jenis', $type)->where('status', PengajuanStok::DITOLAK)->exists()) {
            throw ValidationException::withMessages(['pengajuan_asal_id' => 'Pengajuan asal harus milik Anda, sejenis, dan berstatus ditolak.']);
        }

        $items = BarangPvc::aktif()->whereIn('id', array_column($data['items'], 'id_barang'))->get()->keyBy('id');
        foreach ($data['items'] as &$line) {
            $product = $items->get($line['id_barang']);
            if (!$product) {
                throw ValidationException::withMessages(['items' => 'Salah satu varian sudah tidak aktif.']);
            }
            if ($type === 'keluar' && $product->merek_logo && strcasecmp($product->merek_logo, $data['merek'] ?? '') !== 0) {
                throw ValidationException::withMessages(['merek' => "Varian {$product->kode_barang} khusus untuk merek {$product->merek_logo}."]);
            }
            if ($type === 'koreksi' && $product->stok_saat_ini !== (int) $data['saldo_tercatat']) {
                throw ValidationException::withMessages(['saldo_fisik' => 'Saldo tercatat sudah berubah. Periksa stok sekali lagi.']);
            }
            $line['produk'] = $this->snapshot($product);
        }
        unset($line);

        $path = $this->storePhoto($photo);
        try {
            return PengajuanStok::create([
                'referensi' => (string) Str::uuid(),
                'pengajuan_asal_id' => $previousId,
                'pengaju_id' => $user->id,
                'pengaju_nama' => $user->nama,
                'jenis' => $type,
                'status' => $type === 'koreksi' ? PengajuanStok::MENUNGGU_KEPALA : PengajuanStok::MENUNGGU_PIMPINAN,
                'data' => $data,
                'foto_bukti' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk(config('filesystems.evidence_disk', 'local'))->delete($path);
            throw $exception;
        }
    }

    public function decide(PengajuanStok $submission, User $reviewer, string $decision, ?UploadedFile $photo, ?string $reason): void
    {
        $path = $photo ? $this->storePhoto($photo) : null;
        try {
            DB::transaction(function () use ($submission, $reviewer, $decision, $path, $reason) {
                $current = PengajuanStok::lockForUpdate()->findOrFail($submission->id);
                abort_if((int) $current->pengaju_id === $reviewer->id, 403);

                $isHead = $reviewer->role === 'warehouse_head';
                $isLeadership = $reviewer->role === 'leadership';
                abort_unless($isHead || $isLeadership, 403);
                abort_if($isLeadership && (int) $current->kepala_id === $reviewer->id, 403);
                $expected = $isHead ? PengajuanStok::MENUNGGU_KEPALA : PengajuanStok::MENUNGGU_PIMPINAN;
                if ($current->status !== $expected || ($isHead && $current->langsungKePimpinan())) {
                    throw ValidationException::withMessages(['keputusan' => 'Pengajuan ini sudah diproses atau belum sampai pada tahap persetujuan Anda.']);
                }

                $review = $isHead ? [
                    'kepala_id' => $reviewer->id, 'kepala_nama' => $reviewer->nama, 'diperiksa_kepala' => now(),
                ] : [
                    'pimpinan_id' => $reviewer->id, 'pimpinan_nama' => $reviewer->nama, 'diperiksa_pimpinan' => now(),
                ];

                if ($decision === 'tolak') {
                    $current->update([...$review, 'status' => PengajuanStok::DITOLAK, 'alasan_penolakan' => $reason]);
                    return;
                }

                if ($current->wajibFotoPengesahan($reviewer->role)) {
                    if (!$path) {
                        throw ValidationException::withMessages(['foto' => 'Unggah foto dokumen yang telah ditandatangani.']);
                    }
                    $review[$isHead ? 'foto_kepala' : 'foto_pimpinan'] = $path;
                }

                if ($isHead) {
                    if ($current->perluPimpinan()) {
                        $current->update([...$review, 'status' => PengajuanStok::MENUNGGU_PIMPINAN]);
                        return;
                    }
                }

                $this->applyStock($current);
                $current->update([...$review, 'status' => PengajuanStok::DISAHKAN, 'disahkan_pada' => now()]);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk(config('filesystems.evidence_disk', 'local'))->delete($path);
            }
            throw $exception;
        }
    }

    public function recordHandover(PengajuanStok $submission, User $staff, UploadedFile $photo): void
    {
        abort_unless($staff->role === 'warehouse' && (int) $submission->pengaju_id === $staff->id, 403);
        $path = $this->storePhoto($photo);

        try {
            DB::transaction(function () use ($submission, $staff, $path) {
                $current = PengajuanStok::lockForUpdate()->findOrFail($submission->id);
                if ($current->jenis !== 'keluar' || $current->status !== PengajuanStok::DISAHKAN || $current->foto_serah_terima) {
                    throw ValidationException::withMessages(['foto' => 'Bukti penerimaan hanya bisa dicatat satu kali setelah pengeluaran disahkan.']);
                }
                $current->update([
                    'foto_serah_terima' => $path,
                    'pencatat_serah_terima' => $staff->nama,
                    'dicatat_serah_terima' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk(config('filesystems.evidence_disk', 'local'))->delete($path);
            throw $exception;
        }
    }

    private function applyStock(PengajuanStok $submission): void
    {
        $data = $submission->data;
        try {
            $products = BarangPvc::aktif()->whereIn('id', array_column($data['items'], 'id_barang'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($data['items'] as $line) {
                $product = $products->get($line['id_barang']);
                if (!$product || $this->snapshot($product) != $line['produk']) {
                    throw ValidationException::withMessages(['keputusan' => 'Data salah satu varian telah berubah. Tolak pengajuan dan minta pengajuan baru.']);
                }
            }

            if ($submission->jenis === 'koreksi') {
                $this->stock->adjustStock(
                    $data['items'][0]['id_barang'], $data['saldo_fisik'], $data['saldo_tercatat'],
                    $data['alasan'], $submission->pengaju_id, $submission->referensi
                );
            } elseif ($submission->jenis === 'masuk') {
                $this->stock->recordIncomingBatch($data['items'], $submission->referensi);
            } else {
                $this->stock->recordOutgoingBatch($data['items'], $submission->referensi);
            }
        } catch (InvalidArgumentException|ModelNotFoundException $exception) {
            throw ValidationException::withMessages(['keputusan' => $exception instanceof InvalidArgumentException
                ? $exception->getMessage() : 'Salah satu varian sudah tidak tersedia.']);
        }
    }

    private function snapshot(BarangPvc $product): array
    {
        return [
            'kode' => $product->kode_barang, 'nama' => $product->nama_barang, 'warna' => $product->warna,
            'ukuran' => $product->labelUkuran(), 'logo' => $product->merek_logo,
        ];
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $diskName = config('filesystems.evidence_disk', 'local');
        $path = $photo->store('pengesahan-stok', $diskName);
        if (!$path) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak berhasil disimpan. Coba unggah ulang.']);
        }
        return $path;
    }
}
