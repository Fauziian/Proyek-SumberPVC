<?php

namespace App\Services;

use App\Models\BarangPvc;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\NotifikasiStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class StockService
{
    public function recordIncomingBatch(array $items, ?string $referensi = null): void
    {
        DB::transaction(function () use ($items, $referensi) {
            $referensi ??= (string) Str::uuid();
            foreach (collect($items)->sortBy('id_barang') as $data) {
                $data['referensi'] = $referensi;
                $this->recordIncoming($data);
            }
        });
    }

    public function recordOutgoingBatch(array $items, ?string $referensi = null): void
    {
        DB::transaction(function () use ($items, $referensi) {
            $referensi ??= (string) Str::uuid();
            foreach (collect($items)->sortBy('id_barang') as $data) {
                $data['referensi'] = $referensi;
                $this->recordOutgoing($data);
            }
        });
    }

    /**
     * Catat barang masuk dan tambahkan ke stok saat ini.
     */
    public function recordIncoming(array $data): BarangMasuk
    {
        return DB::transaction(function () use ($data) {
            $barang = BarangPvc::aktif()->lockForUpdate()->findOrFail($data['id_barang']);

            // Buat record transaksi barang masuk
            $masuk = BarangMasuk::create([
                'id_barang' => $barang->id,
                'referensi' => $data['referensi'] ?? null,
                'tanggal' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'pemasok' => $data['pemasok'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            // Update stok fisik (increment)
            $barang->increment('stok_saat_ini', $data['jumlah']);

            return $masuk;
        });
    }

    /**
     * Catat barang keluar dan kurangi dari stok saat ini.
     * Validasi kecukupan stok sebelum memproses.
     */
    public function recordOutgoing(array $data): BarangKeluar
    {
        return DB::transaction(function () use ($data) {
            $barang = BarangPvc::aktif()->lockForUpdate()->findOrFail($data['id_barang']);

            // Validasi apakah stok mencukupi
            if ($barang->stok_saat_ini < $data['jumlah']) {
                throw new InvalidArgumentException(
                    "Stok {$barang->kode_barang} tinggal {$barang->stok_saat_ini} kodi. Jumlah diminta {$data['jumlah']} kodi."
                );
            }

            if ($barang->merek_logo && strcasecmp($barang->merek_logo, $data['merek'] ?? '') !== 0) {
                throw ValidationException::withMessages([
                    'merek' => "Varian {$barang->kode_barang} khusus untuk merek {$barang->merek_logo}.",
                ]);
            }

            // Buat record transaksi barang keluar
            $keluar = BarangKeluar::create([
                'id_barang' => $barang->id,
                'referensi' => $data['referensi'] ?? null,
                'tanggal' => $data['tanggal'],
                'jumlah' => $data['jumlah'],
                'tujuan_penggunaan' => $data['tujuan_penggunaan'],
                'merek' => $data['merek'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            // Update stok fisik (decrement)
            $barang->decrement('stok_saat_ini', $data['jumlah']);

            // Refresh model setelah update
            $barang->refresh();

            // Cek apakah stok di bawah minimum dan butuh notifikasi
            $this->checkAndNotifyStock($barang);

            return $keluar;
        });
    }

    public function adjustStock(int $productId, int $physicalStock, int $expectedStock, string $reason, ?int $userId, ?string $reference = null): void
    {
        DB::transaction(function () use ($productId, $physicalStock, $expectedStock, $reason, $userId, $reference) {
            $barang = BarangPvc::aktif()->lockForUpdate()->findOrFail($productId);
            $previous = $barang->stok_saat_ini;

            if ($previous !== $expectedStock || $physicalStock === $previous) {
                throw ValidationException::withMessages([
                    'saldo_fisik' => $previous !== $expectedStock
                        ? 'Stok sudah berubah. Buka ulang formulir dan periksa stok fisik.'
                        : 'Saldo fisik sudah sama dengan stok tercatat.',
                ]);
            }

            $barang->penyesuaianStok()->create([
                'user_id' => $userId,
                'referensi' => $reference,
                'tanggal' => now()->toDateString(),
                'saldo_sebelum' => $previous,
                'saldo_fisik' => $physicalStock,
                'jumlah' => $physicalStock - $previous,
                'alasan' => $reason,
            ]);
            $barang->update(['stok_saat_ini' => $physicalStock]);
            $this->checkAndNotifyStock($barang);
        });
    }

    /**
     * Memeriksa apakah stok saat ini berada di bawah batas minimum.
     * Jika ya, buat notifikasi stok baru secara otomatis.
     */
    public function checkAndNotifyStock(BarangPvc $barang): ?NotifikasiStok
    {
        if ($barang->stok_saat_ini <= $barang->stok_minimum) {
            // Cek apakah hari ini sudah ada notifikasi yang serupa untuk menghindari duplikasi
            $existingNotif = NotifikasiStok::where('id_barang', $barang->id)
                ->whereDate('tanggal', now()->toDateString())
                ->where('is_read', false)
                ->first();

            if (!$existingNotif) {
                return NotifikasiStok::create([
                    'id_barang' => $barang->id,
                    'pesan' => "Stok {$barang->nama_barang} ({$barang->kode_barang}) kritis: {$barang->stok_saat_ini} {$barang->satuan} (Batas minimum: {$barang->stok_minimum} {$barang->satuan})",
                    'tanggal' => now()->toDateString(),
                    'is_read' => false,
                ]);
            }
        }

        return null;
    }
}
