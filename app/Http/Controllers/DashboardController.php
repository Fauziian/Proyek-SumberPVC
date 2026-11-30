<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Absensi;
use App\Models\KomponenGaji;
use App\Models\BarangPvc;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\NotifikasiStok;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dashboard utama berdasarkan Role Pengguna.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->role;

        // Data yang dikirim disesuaikan dengan role
        $data = [
            'role' => $role,
            'stats' => [],
        ];

        // 1. Data Umum untuk Dashboard
        if ($role === 'admin') {
            // Pakai bulan berjalan; bila belum ada slip, tampilkan bulan lalu dengan label periode yang jelas.
            $periodeGaji = Carbon::now()->format('Y-m');
            if (! KomponenGaji::where('periode', $periodeGaji)->exists()) {
                $periodeGaji = Carbon::now()->subMonth()->format('Y-m');
            }
            $totalGaji = KomponenGaji::where('periode', $periodeGaji)->sum('total_gaji');
            $totalGajiFinal = KomponenGaji::where('periode', $periodeGaji)->where('status', 'final')->sum('total_gaji');

            $data['stats'] = [
                'total_karyawan' => Karyawan::where('is_active', true)->count(),
                'hadir_hari_ini' => Absensi::whereDate('tanggal', now()->toDateString())->count(),
                'total_stok' => BarangPvc::sum('stok_saat_ini'),
                'total_gaji_bulan_ini' => $totalGaji,
                'total_gaji_final' => $totalGajiFinal,
                'periode_gaji' => Carbon::createFromFormat('Y-m', $periodeGaji)->locale('id')->isoFormat('MMMM Y'),
                'recent_logins' => User::whereNotNull('last_login_at')
                    ->orderBy('last_login_at', 'desc')
                    ->take(5)
                    ->get(['nama', 'username', 'role', 'last_login_at']),
            ];
        } 
        
        elseif ($role === 'hr') {
            $currentMonth = Carbon::now()->format('Y-m');
            $data['stats'] = [
                'total_karyawan' => Karyawan::where('is_active', true)->count(),
                'karyawan_nonaktif' => Karyawan::where('is_active', false)->count(),
                'hadir_hari_ini' => Absensi::whereDate('tanggal', now()->toDateString())->count(),
                'sedang_bekerja' => Absensi::whereDate('tanggal', now()->toDateString())
                    ->where('sudah_pulang', false)
                    ->count(),
                'setengah_hari_ini' => Absensi::whereDate('tanggal', now()->toDateString())
                    ->where('status_kehadiran', 'Setengah Hari')
                    ->where('sudah_pulang', true)
                    ->count(),
                'total_payroll_bulan_lalu' => KomponenGaji::where('periode', Carbon::now()->subMonth()->format('Y-m'))
                    ->sum('total_gaji'),
            ];

            // Rincian absensi terbaru
            $data['recent_absensi'] = Absensi::with('karyawan:id,nama,jabatan')
                ->orderBy('tanggal', 'desc')
                ->take(5)
                ->get();
        } 
        
        elseif ($role === 'warehouse') {
            $data['stats'] = [
                'total_jenis_barang' => BarangPvc::count(),
                'stok_aman' => BarangPvc::statusStok('aman')->count(),
                'stok_menipis' => BarangPvc::statusStok('menipis')->count(),
                // Kartu "Kritis / Kosong" di dashboard menggabungkan dua status paling mendesak
                'stok_kritis' => BarangPvc::statusStok('kritis')->count() + BarangPvc::statusStok('kosong')->count(),
                'stok_kosong' => BarangPvc::statusStok('kosong')->count(),
            ];

            $data['notifikasi_kritis'] = NotifikasiStok::with('barangPvc')
                ->where('is_read', false)
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();

            // Ringkasan stok fisik yang dapat langsung dilihat petugas gudang.
            $data['stok_tersedia'] = BarangPvc::query()
                ->orderByRaw('CASE WHEN stok_saat_ini > 0 THEN 0 ELSE 1 END')
                ->orderByDesc('stok_saat_ini')
                ->orderBy('kategori')
                ->orderBy('jenis')
                ->orderBy('warna')
                ->get(['id', 'kategori', 'jenis', 'warna', 'stok_saat_ini', 'stok_minimum', 'satuan']);

            // Riwayat transaksi gudang terbaru
            $data['recent_masuk'] = BarangMasuk::with('barangPvc')
                ->orderBy('tanggal', 'desc')
                ->take(3)
                ->get();
                
            $data['recent_keluar'] = BarangKeluar::with('barangPvc')
                ->orderBy('tanggal', 'desc')
                ->take(3)
                ->get();
        } 
        
        // TASK-024 — Data grafik Recharts per role
        $data['charts'] = $this->buildCharts($role);

        // Shared logs aktivitas
        $data['aktifitas_terbaru'] = $this->getRecentActivities($role);

        return Inertia::render('Dashboard', $data);
    }

    /**
     * TASK-024 — Susun data grafik dashboard sesuai role.
     * Pengelompokan tanggal dilakukan di PHP agar sama di SQLite maupun MySQL.
     */
    private function buildCharts(?string $role): array
    {
        return match ($role) {
            'admin' => [
                'tren_mutasi' => $this->monthlyStockTrend(6),
                'tren_gaji' => $this->monthlyPayrollTrend(6),
                'kehadiran_harian' => $this->dailyAttendanceTrend(7),
            ],
            'hr' => [
                'kehadiran_harian' => $this->dailyAttendanceTrend(7),
                'tren_gaji' => $this->monthlyPayrollTrend(6),
            ],
            'warehouse' => [
                'mutasi_harian' => $this->dailyStockTrend(7),
                'komposisi_stok' => $this->stockComposition(),
                'stok_per_kategori' => $this->stockPerCategory(),
            ],
            default => [],
        };
    }

    /** Daftar tanggal N hari terakhir (termasuk hari ini). */
    private function lastDays(int $days): array
    {
        $today = Carbon::today();

        return collect(range($days - 1, 0))
            ->map(fn (int $offset) => $today->copy()->subDays($offset))
            ->all();
    }

    /** Daftar awal bulan N bulan terakhir (termasuk bulan berjalan). */
    private function lastMonths(int $months): array
    {
        $current = Carbon::today()->startOfMonth();

        return collect(range($months - 1, 0))
            ->map(fn (int $offset) => $current->copy()->subMonths($offset))
            ->all();
    }

    /** Barang masuk (hasil cetak) vs barang keluar per hari, dalam kodi. */
    private function dailyStockTrend(int $days): array
    {
        $dates = $this->lastDays($days);
        $start = $dates[0]->toDateString();

        $masuk = BarangMasuk::produksi()->whereDate('tanggal', '>=', $start)->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->toDateString())
            ->map->sum('jumlah');
        $keluar = BarangKeluar::whereDate('tanggal', '>=', $start)->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->toDateString())
            ->map->sum('jumlah');

        return array_map(fn (Carbon $date) => [
            'label' => $date->locale('id')->isoFormat('ddd, D/M'),
            'masuk' => (int) ($masuk[$date->toDateString()] ?? 0),
            'keluar' => (int) ($keluar[$date->toDateString()] ?? 0),
        ], $dates);
    }

    /** Barang masuk (hasil cetak) vs barang keluar per bulan, dalam kodi. */
    private function monthlyStockTrend(int $months): array
    {
        $periods = $this->lastMonths($months);
        $start = $periods[0]->toDateString();

        $masuk = BarangMasuk::produksi()->whereDate('tanggal', '>=', $start)->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->format('Y-m'))
            ->map->sum('jumlah');
        $keluar = BarangKeluar::whereDate('tanggal', '>=', $start)->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->format('Y-m'))
            ->map->sum('jumlah');

        return array_map(fn (Carbon $month) => [
            'label' => $month->locale('id')->isoFormat('MMM YY'),
            'masuk' => (int) ($masuk[$month->format('Y-m')] ?? 0),
            'keluar' => (int) ($keluar[$month->format('Y-m')] ?? 0),
        ], $periods);
    }

    /** Total gaji per periode bulan (seluruh slip dan yang sudah final). */
    private function monthlyPayrollTrend(int $months): array
    {
        $periods = $this->lastMonths($months);
        $keys = array_map(fn (Carbon $month) => $month->format('Y-m'), $periods);

        $totals = KomponenGaji::whereIn('periode', $keys)
            ->get(['periode', 'total_gaji', 'status'])
            ->groupBy('periode');

        return array_map(function (Carbon $month) use ($totals) {
            $rows = $totals->get($month->format('Y-m'), collect());

            return [
                'label' => $month->locale('id')->isoFormat('MMM YY'),
                'total' => (int) $rows->sum('total_gaji'),
                'final' => (int) $rows->where('status', 'final')->sum('total_gaji'),
            ];
        }, $periods);
    }

    /** Jumlah kehadiran per hari berdasarkan status (Penuh, Lembur, Setengah Hari, Belum Pulang). */
    private function dailyAttendanceTrend(int $days): array
    {
        $dates = $this->lastDays($days);

        $absensi = Absensi::whereDate('tanggal', '>=', $dates[0]->toDateString())
            ->get(['tanggal', 'status_kehadiran', 'sudah_pulang'])
            ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->toDateString());

        return array_map(function (Carbon $date) use ($absensi) {
            $rows = $absensi->get($date->toDateString(), collect());
            $selesai = $rows->where('sudah_pulang', true);

            return [
                'label' => $date->locale('id')->isoFormat('ddd, D/M'),
                'penuh' => $selesai->where('status_kehadiran', 'Penuh')->count(),
                'lembur' => $selesai->where('status_kehadiran', 'Lembur')->count(),
                'setengah_hari' => $selesai->where('status_kehadiran', 'Setengah Hari')->count(),
                'belum_pulang' => $rows->where('sudah_pulang', false)->count(),
            ];
        }, $dates);
    }

    /** Komposisi jumlah varian produk per status stok. */
    private function stockComposition(): array
    {
        return [
            ['status' => 'aman', 'label' => 'Aman', 'value' => BarangPvc::statusStok('aman')->count()],
            ['status' => 'menipis', 'label' => 'Menipis', 'value' => BarangPvc::statusStok('menipis')->count()],
            ['status' => 'kritis', 'label' => 'Kritis', 'value' => BarangPvc::statusStok('kritis')->count()],
            ['status' => 'kosong', 'label' => 'Kosong', 'value' => BarangPvc::statusStok('kosong')->count()],
        ];
    }

    /** Total stok fisik (kodi) per kategori produk. */
    private function stockPerCategory(): array
    {
        return BarangPvc::query()
            ->selectRaw('kategori, SUM(stok_saat_ini) as total, COUNT(*) as varian')
            ->groupBy('kategori')
            ->orderBy('kategori')
            ->get()
            ->map(fn ($row) => [
                'kategori' => $row->kategori,
                'total' => (int) $row->total,
                'varian' => (int) $row->varian,
            ])
            ->all();
    }

    /**
     * Label produk tanpa bagian kosong (Outsole tidak punya warna, Boloni tidak punya jenis).
     */
    private function productLabel(?BarangPvc $barang): string
    {
        if (! $barang) {
            return 'produk';
        }

        $label = $barang->kategori === 'Boloni Gunung' ? 'Boloni Gunung' : ($barang->jenis ?: $barang->kategori);

        return $barang->warna ? "{$label} warna {$barang->warna}" : $label;
    }

    /**
     * Dapatkan log aktivitas terbaru secara global untuk feed dashboard.
     */
    private function getRecentActivities(string $role): array
    {
        $activities = [];

        // 1. Aktivitas Barang Masuk
        $masuk = BarangMasuk::with('barangPvc')->orderBy('created_at', 'desc')->take(3)->get();
        foreach ($masuk as $m) {
            $activities[] = [
                'id' => 'BM-' . $m->id,
                'type' => 'stock',
                'text' => ($m->jenis_transaksi === BarangMasuk::JENIS_STOK_AWAL ? 'Stok awal ' : 'Hasil cetak ') . $this->productLabel($m->barangPvc) . " masuk {$m->jumlah} kodi",
                'time' => $m->created_at->diffForHumans(),
                'timestamp' => $m->created_at->timestamp,
            ];
        }

        // 2. Aktivitas Barang Keluar
        $keluar = BarangKeluar::with('barangPvc')->orderBy('created_at', 'desc')->take(3)->get();
        foreach ($keluar as $k) {
            $activities[] = [
                'id' => 'BK-' . $k->id,
                'type' => 'stock',
                'text' => 'Pengiriman ' . $this->productLabel($k->barangPvc) . " sebanyak {$k->jumlah} kodi ke {$k->tujuan_penggunaan}",
                'time' => $k->created_at->diffForHumans(),
                'timestamp' => $k->created_at->timestamp,
            ];
        }

        // 3. Notifikasi Stok Baru
        $notif = NotifikasiStok::with('barangPvc')->orderBy('created_at', 'desc')->take(3)->get();
        foreach ($notif as $n) {
            $activities[] = [
                'id' => 'NTF-' . $n->id,
                'type' => 'alert',
                'text' => $n->pesan,
                'time' => $n->created_at->diffForHumans(),
                'timestamp' => $n->created_at->timestamp,
            ];
        }

        if ($role === 'warehouse') {
            usort($activities, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            return array_slice($activities, 0, 6);
        }

        // 4. Aktivitas Karyawan Baru
        $karyawan = Karyawan::orderBy('created_at', 'desc')->take(2)->get();
        foreach ($karyawan as $emp) {
            $activities[] = [
                'id' => 'EMP-' . $emp->id,
                'type' => 'employee',
                'text' => "Pendaftaran Karyawan Baru: {$emp->nama} sebagai {$emp->jabatan}",
                'time' => $emp->created_at->diffForHumans(),
                'timestamp' => $emp->created_at->timestamp,
            ];
        }

        // Urutkan berdasarkan waktu terbaru
        usort($activities, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return array_slice($activities, 0, 6);
    }
}
