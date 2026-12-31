<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\BarangPvc;
use App\Models\Karyawan;
use App\Models\KomponenGaji;
use App\Models\NotifikasiStok;
use App\Models\PengajuanStok;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dashboard utama berdasarkan Role Pengguna (5 peran).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->role;

        $data = [
            'role' => $role,
            'stats' => [],
        ];

        if ($role === 'admin') {
            // BR-12 (BUG-009): Bulan berjalan selalu memakai periode saat ini (0 mutlak jika belum ada slip).
            $periodeGaji = Carbon::now()->format('Y-m');
            $totalGaji = KomponenGaji::where('periode', $periodeGaji)->sum('total_gaji');
            $totalGajiFinal = KomponenGaji::where('periode', $periodeGaji)->where('status', 'final')->sum('total_gaji');

            $data['stats'] = [
                'total_karyawan' => Karyawan::where('is_active', true)->count(),
                'hadir_hari_ini' => Absensi::whereDate('tanggal', now()->toDateString())->count(),
                'total_stok' => BarangPvc::aktif()->sum('stok_saat_ini'),
                'total_gaji_bulan_ini' => $totalGaji,
                'total_gaji_final' => $totalGajiFinal,
                'periode_gaji' => Carbon::createFromFormat('Y-m', $periodeGaji)->locale('id')->isoFormat('MMMM Y'),
                'recent_logins' => User::whereNotNull('last_login_at')
                    ->orderBy('last_login_at', 'desc')
                    ->take(5)
                    ->get(['nama', 'username', 'role', 'last_login_at']),
            ];
        } elseif ($role === 'hr') {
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
                'total_payroll_bulan_lalu' => KomponenGaji::where('periode', Carbon::now()->subMonthNoOverflow()->format('Y-m'))
                    ->sum('total_gaji'),
            ];

            $data['recent_absensi'] = Absensi::with('karyawan:id,nama,jabatan')
                ->orderBy('tanggal', 'desc')
                ->take(5)
                ->get();
        } elseif (in_array($role, ['warehouse', 'warehouse_head', 'leadership'], true)) {
            $data['stats'] = $this->stockStats();

            $data['notifikasi_kritis'] = NotifikasiStok::with('barangPvc')
                ->where('is_read', false)
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();

            $data['stok_tersedia'] = BarangPvc::aktif()
                ->orderByRaw('CASE WHEN stok_saat_ini > 0 THEN 0 ELSE 1 END')
                ->orderByDesc('stok_saat_ini')
                ->orderBy('kategori')
                ->orderBy('jenis')
                ->orderBy('warna')
                ->get(['id', 'kategori', 'jenis', 'warna', 'stok_saat_ini', 'stok_minimum', 'satuan']);

            $data['recent_masuk'] = BarangMasuk::with('barangPvc')
                ->orderBy('tanggal', 'desc')
                ->take(3)
                ->get();

            $data['recent_keluar'] = BarangKeluar::with('barangPvc')
                ->orderBy('tanggal', 'desc')
                ->take(3)
                ->get();

            if ($role === 'warehouse_head' || $role === 'leadership') {
                $targetStatus = $role === 'warehouse_head'
                    ? PengajuanStok::MENUNGGU_KEPALA
                    : PengajuanStok::MENUNGGU_PIMPINAN;

                $data['stats']['menunggu_pengesahan'] = PengajuanStok::where('status', $targetStatus)->count();
                $data['stats']['disahkan_hari_ini'] = PengajuanStok::where('status', PengajuanStok::DISAHKAN)
                    ->whereDate('disahkan_pada', now()->toDateString())
                    ->count();

                $data['pengajuan_menunggu'] = PengajuanStok::where('status', $targetStatus)
                    ->orderBy('created_at', 'desc')
                    ->take(5)
                    ->get(['id', 'jenis', 'status', 'referensi', 'pengaju_nama', 'created_at', 'data']);
            }
        }

        // TASK-040 / TASK-024 — Data grafik Recharts per role
        $data['charts'] = $this->buildCharts($role);
        $data['aktifitas_terbaru'] = $this->getRecentActivities($role);

        return Inertia::render('Dashboard', $data);
    }

    /** Ringkasan jumlah varian stok aktif per level status. */
    private function stockStats(): array
    {
        $kritisCount = BarangPvc::aktif()->statusStok('kritis')->count();
        $kosongCount = BarangPvc::aktif()->statusStok('kosong')->count();

        return [
            'total_jenis_barang' => BarangPvc::aktif()->count(),
            'stok_aman' => BarangPvc::aktif()->statusStok('aman')->count(),
            'stok_menipis' => BarangPvc::aktif()->statusStok('menipis')->count(),
            'stok_kritis' => $kritisCount + $kosongCount,
            'stok_kosong' => $kosongCount,
        ];
    }

    /**
     * Susun data grafik dashboard sesuai role.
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
            'warehouse', 'warehouse_head', 'leadership' => [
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

    /** Barang masuk vs barang keluar per hari, dalam kodi. */
    private function dailyStockTrend(int $days): array
    {
        $dates = $this->lastDays($days);
        $start = $dates[0]->toDateString();

        $masuk = BarangMasuk::whereDate('tanggal', '>=', $start)->get(['tanggal', 'jumlah'])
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

    /** Barang masuk vs barang keluar per bulan, dalam kodi. */
    private function monthlyStockTrend(int $months): array
    {
        $periods = $this->lastMonths($months);
        $start = $periods[0]->toDateString();

        $masuk = BarangMasuk::whereDate('tanggal', '>=', $start)->get(['tanggal', 'jumlah'])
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

    /** Komposisi jumlah varian produk aktif per status stok. */
    private function stockComposition(): array
    {
        return [
            ['status' => 'aman', 'label' => 'Aman', 'value' => BarangPvc::aktif()->statusStok('aman')->count()],
            ['status' => 'menipis', 'label' => 'Menipis', 'value' => BarangPvc::aktif()->statusStok('menipis')->count()],
            ['status' => 'kritis', 'label' => 'Kritis', 'value' => BarangPvc::aktif()->statusStok('kritis')->count()],
            ['status' => 'kosong', 'label' => 'Kosong', 'value' => BarangPvc::aktif()->statusStok('kosong')->count()],
        ];
    }

    /** Total stok fisik (kodi) per kategori produk aktif. */
    private function stockPerCategory(): array
    {
        return BarangPvc::aktif()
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

    /** Label produk tanpa bagian kosong. */
    private function productLabel(?BarangPvc $barang): string
    {
        if (! $barang) {
            return 'produk';
        }

        $label = $barang->kategori === 'Boloni Gunung' ? 'Boloni Gunung' : ($barang->jenis ?: $barang->kategori);

        return $barang->warna ? "{$label} warna {$barang->warna}" : $label;
    }

    /** Log aktivitas terbaru global untuk feed dashboard. */
    private function getRecentActivities(string $role): array
    {
        $activities = [];

        foreach (BarangMasuk::with('barangPvc')->orderBy('created_at', 'desc')->take(3)->get() as $m) {
            $activities[] = [
                'id' => 'BM-' . $m->id,
                'type' => 'stock',
                'text' => 'Hasil cetak ' . $this->productLabel($m->barangPvc) . " masuk {$m->jumlah} kodi",
                'time' => $m->created_at->diffForHumans(),
                'timestamp' => $m->created_at->timestamp,
            ];
        }

        foreach (BarangKeluar::with('barangPvc')->orderBy('created_at', 'desc')->take(3)->get() as $k) {
            $activities[] = [
                'id' => 'BK-' . $k->id,
                'type' => 'stock',
                'text' => 'Pengiriman ' . $this->productLabel($k->barangPvc) . " sebanyak {$k->jumlah} kodi ke {$k->tujuan_penggunaan}",
                'time' => $k->created_at->diffForHumans(),
                'timestamp' => $k->created_at->timestamp,
            ];
        }

        foreach (NotifikasiStok::with('barangPvc')->orderBy('created_at', 'desc')->take(3)->get() as $n) {
            $activities[] = [
                'id' => 'NTF-' . $n->id,
                'type' => 'alert',
                'text' => $n->pesan,
                'time' => $n->created_at->diffForHumans(),
                'timestamp' => $n->created_at->timestamp,
            ];
        }

        if (in_array($role, ['warehouse', 'warehouse_head', 'leadership'], true)) {
            usort($activities, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            return array_slice($activities, 0, 6);
        }

        foreach (Karyawan::orderBy('created_at', 'desc')->take(2)->get() as $emp) {
            $activities[] = [
                'id' => 'EMP-' . $emp->id,
                'type' => 'employee',
                'text' => "Pendaftaran Karyawan Baru: {$emp->nama} sebagai {$emp->jabatan}",
                'time' => $emp->created_at->diffForHumans(),
                'timestamp' => $emp->created_at->timestamp,
            ];
        }

        usort($activities, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return array_slice($activities, 0, 6);
    }
}
