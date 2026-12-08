<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PayrollWorkbook
{
    private const HEADER = 6;
    private const FIRST = 7;
    private const RUPIAH = '"Rp" #,##0;[Red]("Rp" #,##0);"Rp" 0';
    private const HOURS = '#,##0.00';

    public function build(string $period, Collection $rows): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11)->getColor()->setRGB('18283A');
        $book->getProperties()->setCreator('Sumber PVC')->setTitle("Laporan Penggajian {$period}");
        $label = CarbonImmutable::parse($period.'-01')->locale('id')->translatedFormat('F Y');

        $this->summary($book->getActiveSheet(), $rows, $label);
        $this->detail($book->createSheet(), $rows, $label);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function summary(Worksheet $sheet, Collection $rows, string $period): void
    {
        $sheet->setTitle('Rekap Gaji');
        $final = $rows->where('status', 'final')->count();
        $this->header($sheet, 'N', 'REKAP PENGGAJIAN BULANAN', $period,
            $rows->count().' slip   •   '.$final.' final   •   '.($rows->count() - $final).' draf',
            ['A5:D5' => 'Karyawan', 'E5:H5' => 'Tarif dan kehadiran', 'I5:M5' => 'Komponen gaji (Rp)', 'N5:N5' => 'Verifikasi'],
            ['No.', 'Nama karyawan', 'Jabatan', 'Kelompok masa kerja', 'Tarif per jam', 'Hari hadir',
                'Jam normal', 'Jam lembur', 'Upah normal', 'Upah lembur', 'Tunjangan', 'Potongan', 'Total gaji', 'Status slip'],
            ['A' => 7, 'B' => 32, 'C' => 23, 'D' => 20, 'E' => 15, 'F' => 11, 'G' => 12, 'H' => 12,
                'I' => 17, 'J' => 17, 'K' => 16, 'L' => 16, 'M' => 19, 'N' => 13]);

        $line = self::FIRST;
        foreach ($rows as $index => $row) {
            $category = $row->rincian['kategori_masa_kerja'] ?? $row->karyawan->kategori_masa_kerja;
            $sheet->fromArray([$index + 1, null, null, null, $row->tarif_per_jam, (int) $row->hari_hadir,
                (float) $row->total_jam_normal, (float) $row->jam_lembur, $row->gaji_pokok, $row->insentif_lembur,
                $row->tunjangan, $row->potongan, $row->total_gaji, $row->status === 'final' ? 'Final' : 'Draf'], null, "A{$line}", true);
            $this->text($sheet, "B{$line}", $row->karyawan->nama);
            $this->text($sheet, "C{$line}", $row->karyawan->jabatan);
            $this->text($sheet, "D{$line}", match ($category) {
                'A' => 'A · < 5 tahun',
                'B' => 'B · ≥ 5 tahun',
                default => '—',
            });
            $line++;
        }

        $total = $this->finish($sheet, 'N', $line, ['F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'], 'A7',
            'Belum ada slip gaji pada periode ini.');
        foreach (['E', 'I', 'J', 'K', 'L', 'M'] as $column) {
            $sheet->getStyle("{$column}7:{$column}{$total}")->getNumberFormat()->setFormatCode(self::RUPIAH);
        }
        $sheet->getStyle("G7:H{$total}")->getNumberFormat()->setFormatCode(self::HOURS);
        $sheet->getStyle("M7:M{$total}")->getFont()->setBold(true);
        $sheet->getStyle("N7:N{$total}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->freezePane('C7');
    }

    private function detail(Worksheet $sheet, Collection $rows, string $period): void
    {
        $sheet->setTitle('Rincian Jam Kerja');
        $missing = $rows->filter(fn ($row) => $row->hari_hadir > 0 && empty($row->rincian['absensi']))->count();
        $note = $missing
            ? "{$missing} slip historis tidak memiliki rincian harian. Totalnya tetap tersedia di Rekap Gaji."
            : 'Rincian harian diambil dari catatan pada setiap slip gaji.';
        $this->header($sheet, 'I', 'RINCIAN JAM KERJA', $period, $note,
            ['A5:D5' => 'Karyawan dan tanggal', 'E5:I5' => 'Waktu kerja tercatat'],
            ['ID', 'Nama karyawan', 'Jabatan', 'Tanggal', 'Masuk (WIB)', 'Pulang (WIB)', 'Jam normal', 'Jam lembur', 'Durasi (jam)'],
            ['A' => 8, 'B' => 32, 'C' => 24, 'D' => 16, 'E' => 17, 'F' => 17, 'G' => 16, 'H' => 16, 'I' => 16]);

        $line = self::FIRST;
        foreach ($rows as $row) {
            foreach ($row->rincian['absensi'] ?? [] as $entry) {
                $sheet->setCellValue("A{$line}", $row->id_karyawan);
                foreach (['B' => $row->karyawan->nama, 'C' => $row->karyawan->jabatan, 'D' => $entry['tanggal'] ?? '—',
                    'E' => $entry['jam_masuk'] ?? '—', 'F' => $entry['jam_keluar'] ?? '—'] as $column => $value) {
                    $this->text($sheet, "{$column}{$line}", $value);
                }
                foreach (['G' => 'jam_normal', 'H' => 'jam_lembur', 'I' => 'durasi'] as $column => $field) {
                    if (isset($entry[$field])) {
                        $sheet->setCellValue("{$column}{$line}", (float) $entry[$field]);
                    }
                }
                $line++;
            }
        }
        $total = $this->finish($sheet, 'I', $line, ['G', 'H', 'I'], 'A7', 'Belum ada rincian harian pada slip periode ini.');
        $sheet->getStyle("G7:I{$total}")->getNumberFormat()->setFormatCode(self::HOURS);
        $sheet->freezePane('C7');
    }

    private function header(Worksheet $sheet, string $last, string $title, string $period, string $note,
        array $groups, array $headers, array $widths): void
    {
        $sheet->setShowGridlines(false);
        $sheet->getSheetView()->setZoomScale($last === 'N' ? 80 : 95);
        foreach ([1 => $title, 2 => "SUMBER PVC  |  {$period}", 3 => $note] as $line => $text) {
            $sheet->mergeCells("A{$line}:{$last}{$line}")->setCellValue("A{$line}", $text);
        }
        $sheet->getRowDimension(1)->setRowHeight(33);
        $sheet->getRowDimension(2)->setRowHeight(24);
        $sheet->getRowDimension(3)->setRowHeight(23);
        $sheet->getRowDimension(5)->setRowHeight(22);
        $sheet->getRowDimension(6)->setRowHeight(32);
        $this->fill($sheet, "A1:{$last}2", '102B42', 'FFFFFF');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(19);
        $this->fill($sheet, "A3:{$last}3", 'ECF4FB', '244560');
        foreach ($groups as $range => $label) {
            [$from, $to] = explode(':', $range);
            if ($from !== $to) {
                $sheet->mergeCells($range);
            }
            $sheet->setCellValue($from, $label);
        }
        $this->fill($sheet, "A5:{$last}5", '17647A', 'FFFFFF');
        $this->fill($sheet, "A6:{$last}6", '234D67', 'FFFFFF');
        $sheet->fromArray($headers, null, 'A'.self::HEADER);
        $sheet->getStyle("A5:{$last}6")->getFont()->setBold(true);
        $sheet->getStyle("A5:{$last}6")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    private function finish(Worksheet $sheet, string $last, int $next, array $sumColumns, string $start, string $empty): int
    {
        $hasRows = $next > self::FIRST;
        $end = $next - 1;
        if ($hasRows) {
            for ($line = self::FIRST; $line <= $end; $line++) {
                $sheet->getRowDimension($line)->setRowHeight(-1);
                if ($line % 2 === 0) {
                    $this->fill($sheet, "A{$line}:{$last}{$line}", 'F0F6FA', '18283A');
                }
            }
            $sheet->getStyle("B7:D{$end}")->getAlignment()->setWrapText(true);
            $sheet->setAutoFilter("A6:{$last}{$end}");
        } else {
            $sheet->mergeCells("A7:{$last}7")->setCellValue('A7', $empty);
            $sheet->getRowDimension(7)->setRowHeight(24);
            $next++;
        }

        $sheet->mergeCells("A{$next}:D{$next}")->setCellValue("A{$next}", 'TOTAL PERIODE');
        foreach ($sumColumns as $column) {
            $sheet->setCellValue("{$column}{$next}", $hasRows ? "=SUM({$column}7:{$column}{$end})" : 0);
        }
        $this->fill($sheet, "A{$next}:{$last}{$next}", 'D7EAF1', '102B42');
        $sheet->getStyle("A{$next}:{$last}{$next}")->getFont()->setBold(true);
        $sheet->getStyle("A{$next}:{$last}{$next}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('17647A');
        $sheet->getRowDimension($next)->setRowHeight(25);
        $sheet->getStyle("A1:{$last}{$next}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize($last === 'N' ? PageSetup::PAPERSIZE_A3 : PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(5, 6)
            ->setPrintArea("A1:{$last}{$next}");
        $sheet->getHeaderFooter()->setOddFooter('&LSumber PVC&RHalaman &P / &N');
        $sheet->setSelectedCell($start);

        return $next;
    }

    private function text(Worksheet $sheet, string $cell, ?string $text): void
    {
        $sheet->setCellValueExplicit($cell, $text ?? '—', DataType::TYPE_STRING);
    }

    private function fill(Worksheet $sheet, string $range, string $background, string $foreground): void
    {
        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($background);
        $style->getFont()->getColor()->setRGB($foreground);
    }
}
