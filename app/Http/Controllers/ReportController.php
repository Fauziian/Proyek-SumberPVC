<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Absensi;
use App\Services\AttendanceExceptionService;
use App\Services\PayrollWorkbook;
use App\Models\KomponenGaji;
use App\Models\BarangPvc;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Tampilkan halaman filter laporan.
     */
    public function index(Request $request): Response
    {
        $role = $request->user()->role;
        
        $periodes = KomponenGaji::select('periode')
            ->groupBy('periode')
            ->orderBy('periode', 'desc')
            ->pluck('periode')
            ->toArray();

        return Inertia::render('Reports/Index', [
            'periodes' => $periodes,
            'role' => $role,
        ]);
    }

    /**
     * Export Laporan Penggajian Bulanan ke Excel (Format XLSX).
     */
    public function exportPayrollExcel(Request $request, PayrollWorkbook $workbook): StreamedResponse
    {
        $periode = $request->input('periode', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = now()->format('Y-m');
        }

        $payroll = KomponenGaji::with('karyawan')
            ->where('periode', $periode)
            ->get();

        $spreadsheet = $workbook->build($periode, $payroll->sortBy(
            fn (KomponenGaji $row) => $row->karyawan->nama, SORT_NATURAL | SORT_FLAG_CASE
        )->values());

        $writer = new Xlsx($spreadsheet);

        return new StreamedResponse(function() use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Laporan-Gaji-' . $periode . '.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export Laporan Stok Gudang Bulanan ke Excel.
     */
    public function exportStockExcel(Request $request): StreamedResponse
    {
        $bulan = $request->input('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $barangs = BarangPvc::all();

        // Optimasi: Agregasi mutasi tanpa query berulang (N+1)
        $incomingTotals = BarangMasuk::whereYear('tanggal', substr($bulan, 0, 4))
            ->whereMonth('tanggal', substr($bulan, 5, 2))
            ->groupBy('id_barang')
            ->selectRaw('id_barang, SUM(jumlah) as total')
            ->pluck('total', 'id_barang');

        $outgoingTotals = BarangKeluar::whereYear('tanggal', substr($bulan, 0, 4))
            ->whereMonth('tanggal', substr($bulan, 5, 2))
            ->groupBy('id_barang')
            ->selectRaw('id_barang, SUM(jumlah) as total')
            ->pluck('total', 'id_barang');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Stok');

        $sheet->setCellValue('A1', 'LAPORAN MUTASI STOK PRODUK JADI SUMBER PVC OUTSOLE & TALI JEPIT');
        $sheet->setCellValue('A2', 'BULAN: ' . $bulan);
        $sheet->mergeCells('A1:K1');
        $sheet->mergeCells('A2:K2');

        $sheet->setCellValue('A4', 'No');
        $sheet->setCellValue('B4', 'Kode Barang');
        $sheet->setCellValue('C4', 'Nama Produk');
        $sheet->setCellValue('D4', 'Stok Minimum (kodi)');
        $sheet->setCellValue('E4', 'Total Masuk (kodi)');
        $sheet->setCellValue('F4', 'Total Keluar (kodi)');
        $sheet->setCellValue('G4', 'Stok Saat Ini (kodi)');

        $sheet->fromArray(['Model', 'Warna', 'Ukuran', 'Logo'], null, 'H4');

        $rowNum = 5;
        foreach ($barangs as $index => $b) {
            $totalMasuk = (int) ($incomingTotals[$b->id] ?? 0);
            $totalKeluar = (int) ($outgoingTotals[$b->id] ?? 0);

            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValue('B' . $rowNum, $b->kode_barang);
            $sheet->setCellValue('C' . $rowNum, $b->nama_barang);
            $sheet->setCellValue('D' . $rowNum, $b->stok_minimum);
            $sheet->setCellValue('E' . $rowNum, $totalMasuk);
            $sheet->setCellValue('F' . $rowNum, $totalKeluar);
            $sheet->setCellValue('G' . $rowNum, $b->stok_saat_ini);
            $sheet->fromArray([$b->kode_model, $b->warna, $b->labelUkuran(), $b->merek_logo], null, 'H'.$rowNum);
            $rowNum++;
        }

        $writer = new Xlsx($spreadsheet);

        return new StreamedResponse(function() use ($writer) {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Laporan-Stok-' . $bulan . '.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Download Laporan Rekap Kehadiran PDF.
     */
    public function downloadAttendancePdf(Request $request, AttendanceExceptionService $absence)
    {
        $bulan = $request->input('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $exceptions = $absence->approvedMonthly($bulan);

        // Ambil karyawan aktif atau yang memiliki riwayat pada bulan ini.
        $karyawans = Karyawan::where('is_active', true)
            ->orWhereHas('absensi', function ($q) use ($bulan) {
                $q->whereYear('tanggal', substr($bulan, 0, 4))
                  ->whereMonth('tanggal', substr($bulan, 5, 2));
            })
            ->orWhereIn('id', $exceptions->keys())
            ->get();

        $rekap = [];
        foreach ($karyawans as $emp) {
            $abs = Absensi::where('id_karyawan', $emp->id)
                ->whereYear('tanggal', substr($bulan, 0, 4))
                ->whereMonth('tanggal', substr($bulan, 5, 2))
                ->get();

            $rekap[] = [
                'nama' => $emp->nama,
                'jabatan' => $emp->jabatan,
                'penuh' => $abs->where('status_kehadiran', 'Penuh')->count(),
                'lembur' => $abs->where('status_kehadiran', 'Lembur')->count(),
                'setengah_hari' => $abs->where('status_kehadiran', 'Setengah Hari')->count(),
                'total_hadir' => $abs->count(),
                'izin' => (int) ($exceptions[$emp->id]['izin'] ?? 0),
                'sakit' => (int) ($exceptions[$emp->id]['sakit'] ?? 0),
                'tanpa_keterangan' => (int) ($exceptions[$emp->id]['tanpa_keterangan'] ?? 0),
            ];
        }

        $pdf = Pdf::loadView('pdf.attendance-report', [
            'rekap' => $rekap,
            'bulan' => Carbon::parse($bulan . '-01')->isoFormat('MMMM Y'),
            'tanggal_cetak' => now()->isoFormat('D MMMM Y'),
            'dibuat_oleh' => auth()->user()->nama ?? 'Staff HRD',
        ]);

        return $pdf->download("Laporan-Kehadiran-{$bulan}.pdf");
    }
}
