<?php

namespace App\Http\Controllers;

use App\Models\BarangPvc;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\NotifikasiStok;
use App\Models\Pelanggan;
use App\Models\PenyesuaianStok;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use App\Services\StockService;
use App\Services\StockApprovalService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockController extends Controller
{
    protected StockService $stockService;

    public function __construct(StockService $stockService, private StockApprovalService $approval)
    {
        $this->stockService = $stockService;
    }

    /** Halaman Admin untuk mengatur master produk jadi dan variannya. */
    public function master(Request $request): Response
    {
        $archived = $request->boolean('arsip');
        $query = BarangPvc::where('diarsipkan', $archived);
        if ($search = $request->input('search')) {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%")
                    ->orWhere('jenis', 'like', "%{$search}%")
                    ->orWhere('warna', 'like', "%{$search}%")
                    ->orWhere('kode_model', 'like', "%{$search}%")
                    ->orWhere('merek_logo', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Stock/Master', [
            'items' => $query->orderBy('kategori')->orderBy('jenis')->orderBy('warna')->paginate(12)->withQueryString(),
            'filters' => ['search' => $request->input('search'), 'arsip' => $archived],
        ]);
    }

    /**
     * Tampilkan katalog dan stok barang jadi.
     */
    public function index(Request $request): Response
    {
        $query = BarangPvc::aktif();

        // Pencarian
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                  ->orWhere('kode_barang', 'like', "%{$search}%")
                  ->orWhere('jenis', 'like', "%{$search}%")
                  ->orWhere('warna', 'like', "%{$search}%")
                    ->orWhere('kode_model', 'like', "%{$search}%")
                    ->orWhere('merek_logo', 'like', "%{$search}%");
            });
        }

        // Filter status stok (kosong, menipis, aman)
        if ($status = $request->input('status')) {
            if ($status === 'kosong') {
                $query->where('stok_saat_ini', 0);
            } elseif ($status === 'menipis') {
                $query->where('stok_saat_ini', '>', 0)->whereColumn('stok_saat_ini', '<=', 'stok_minimum');
            } elseif ($status === 'aman') {
                $query->whereColumn('stok_saat_ini', '>', 'stok_minimum');
            }
        }

        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        if ($ukuran = $request->integer('ukuran')) {
            $query->where(fn ($match) => $match->where('ukuran', $ukuran)
                ->orWhere(fn ($range) => $range->where('ukuran', '<=', $ukuran)->where('ukuran_akhir', '>=', $ukuran)));
        }

        if ($jenis = $request->input('jenis')) {
            $query->where('jenis', $jenis);
        }

        $items = $query
            ->orderByRaw('CASE WHEN stok_saat_ini > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('stok_saat_ini')
            ->orderBy('nama_barang', 'asc')
            ->paginate(10)
            ->withQueryString();

        // Tambahkan computed status_stok ke paginated items
        $items->getCollection()->transform(function($item) {
            $item->status_stok = $item->status_stok; // triggers accessor
            return $item;
        });

        return Inertia::render('Stock/Available', [
            'items' => $items,
            'filters' => $request->only(['search', 'status', 'kategori', 'jenis', 'ukuran']),
            'ukuran_list' => BarangPvc::aktif()->whereNotNull('ukuran')->select('ukuran', 'ukuran_akhir')->distinct()->get()
                ->flatMap(fn (BarangPvc $item) => range($item->ukuran, $item->ukuran_akhir ?? $item->ukuran))
                ->unique()->sort()->values(),
            'adjustments' => PenyesuaianStok::with('barangPvc:id,nama_barang,kode_barang')->latest('id')->paginate(10, ['*'], 'adjustments_page')->withQueryString(),
            'jenis_tali_jepit' => BarangPvc::aktif()->where('kategori', 'Tali Jepit')
                ->whereNotNull('jenis')
                ->distinct()
                ->orderBy('jenis')
                ->pluck('jenis')
                ->values(),
        ]);
    }

    /**
     * Daftarkan master barang PVC baru.
     */
    public function storeItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_barang' => ['nullable', 'string', 'max:255'],
            'kode_barang' => ['required', 'string', 'unique:barang_pvc,kode_barang', 'max:50'],
            'kategori' => ['required', 'in:Tali Jepit,Outsole,Boloni Gunung'],
            'jenis' => ['nullable', 'string', 'max:100'],
            'warna' => ['nullable', 'string', 'max:100'],
            'kode_model' => ['nullable', 'alpha_dash:ascii', 'max:30'],
            'ukuran' => ['required', 'integer', 'between:35,43'],
            'ukuran_akhir' => ['prohibited'],
            'merek_logo' => ['nullable', 'string', 'max:100'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'stok_saat_ini' => ['nullable', 'integer', 'in:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->normalizeProductVariant($validated, $request);
        $validated['nama_barang'] = $this->productName($validated);
        $validated['satuan'] = 'kodi';
        $validated['stok_saat_ini'] = 0;
        BarangPvc::create($validated);

        return redirect()->back()->with('success', 'Produk jadi berhasil didaftarkan.');
    }

    /**
     * Update data master barang PVC.
     */
    public function updateItem(Request $request, BarangPvc $item): RedirectResponse
    {
        abort_if($item->diarsipkan, 403);
        $validated = $request->validate([
            'nama_barang' => ['nullable', 'string', 'max:255'],
            'kode_barang' => ['required', 'string', 'max:50', 'unique:barang_pvc,kode_barang,' . $item->id],
            'kategori' => ['required', 'in:Tali Jepit,Outsole,Boloni Gunung'],
            'jenis' => ['nullable', 'string', 'max:100'],
            'warna' => ['nullable', 'string', 'max:100'],
            'kode_model' => ['nullable', 'alpha_dash:ascii', 'max:30'],
            'ukuran' => ['required', 'integer', 'between:35,43'],
            'ukuran_akhir' => ['prohibited'],
            'merek_logo' => ['nullable', 'string', 'max:100'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->normalizeProductVariant($validated, $request);
        $validated['nama_barang'] = $this->productName($validated);
        $item->update($validated);

        $this->stockService->checkAndNotifyStock($item);

        return redirect()->back()->with('success', 'Data produk berhasil diperbarui.');
    }

    /**
     * Hapus barang PVC.
     */
    public function destroyItem(BarangPvc $item): RedirectResponse
    {
        abort_if($item->diarsipkan, 403);
        // Cek jika barang sudah memiliki riwayat transaksi
        if ($item->barangMasuk()->exists() || $item->barangKeluar()->exists() || $item->penyesuaianStok()->exists()) {
            return redirect()->back()->with('error', 'Produk tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
        }

        $item->delete();
        return redirect()->back()->with('success', 'Produk berhasil dihapus.');
    }

    /** Terapkan struktur varian masing-masing kategori barang jadi. */
    private function normalizeProductVariant(array &$validated, Request $request): void
    {
        $legacyItem = $request->route('item');
        if ($validated['kategori'] === 'Outsole') {
            $request->validate([
                'kode_model' => ['required'],
                'warna' => ['required'],
                'ukuran' => ['required'],
            ]);
        }

        $validated['kode_model'] = isset($validated['kode_model']) ? strtoupper($validated['kode_model']) : null;
        $validated['ukuran'] = $validated['ukuran'] ?? null;
        $validated['ukuran_akhir'] = null;
        $validated['merek_logo'] = $validated['merek_logo'] ?? null;

        if ($validated['kategori'] === 'Boloni Gunung') {
            $validated['kode_model'] = null;
        }


        if ($validated['kategori'] === 'Outsole') {
            $request->validate(['jenis' => ['required', 'string', 'max:100']]);
        } elseif ($validated['kategori'] === 'Boloni Gunung') {
            $request->validate(['warna' => ['required', 'string', 'max:100']]);
            $validated['jenis'] = null;
        } else {
            $request->validate([
                'jenis' => ['required', 'string', 'max:100'],
                'warna' => ['required', 'string', 'max:100'],
            ]);
        }
        if ($validated['ukuran'] || $validated['kategori'] === 'Boloni Gunung') {
            $modelColumn = $validated['kategori'] === 'Outsole' ? 'kode_model' : 'jenis';
            $duplicate = BarangPvc::where('kategori', $validated['kategori'])
                ->where($modelColumn, $validated[$modelColumn] ?? null)
                ->where('warna', $validated['warna'] ?? null)
                ->where('ukuran', $validated['ukuran'])
                ->where('ukuran_akhir', $validated['ukuran_akhir'])
                ->where('merek_logo', $validated['merek_logo']);
            if ($legacyItem) {
                $duplicate->whereKeyNot($legacyItem->id);
            }
            if ($duplicate->exists()) {
                throw ValidationException::withMessages(['kode_barang' => 'Varian dengan kombinasi tersebut sudah terdaftar.']);
            }
        }
    }

    /** Bentuk nama otomatis agar selalu mengikuti kombinasi master produk. */
    private function productName(array $product): string
    {
        if ($product['kategori'] === 'Outsole') {
            return $product['jenis'];
        }

        return $product['kategori'] === 'Boloni Gunung'
            ? "Boloni Gunung - {$product['warna']}"
            : "Tali Jepit {$product['jenis']}";
    }

    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_barang' => ['required', 'integer', Rule::exists('barang_pvc', 'id')->where('diarsipkan', 0)],
            'saldo_fisik' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'saldo_tercatat' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'max:500'],
            'sebab' => ['required', Rule::in(['pencatatan', 'hilang', 'rusak'])],
            ...$this->approvalFields(),
        ]);

        if ((int) $data['saldo_fisik'] === (int) $data['saldo_tercatat'] || (
            $data['sebab'] !== 'pencatatan' && (int) $data['saldo_fisik'] >= (int) $data['saldo_tercatat']
        )) {
            throw ValidationException::withMessages(['saldo_fisik' => 'Masukkan saldo yang berbeda. Barang hilang atau rusak harus mengurangi stok.']);
        }
        return $this->submitApproval($request, 'koreksi', [
            'items' => [['id_barang' => (int) $data['id_barang'], 'tanggal' => now()->toDateString()]],
            'saldo_fisik' => (int) $data['saldo_fisik'],
            'saldo_tercatat' => (int) $data['saldo_tercatat'],
            'sebab' => $data['sebab'],
            'alasan' => $data['alasan'],
        ]);
    }

    /**
     * Tampilkan riwayat barang masuk.
     */
    public function incoming(Request $request): Response
    {
        $query = BarangMasuk::with('barangPvc');

        if ($search = $request->input('search')) {
            $query->whereHas('barangPvc', function($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                  ->orWhere('kode_barang', 'like', "%{$search}%")
                        ->orWhere('merek_logo', 'like', "%{$search}%");
            });
        }

        $transactions = $query->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $barangList = BarangPvc::aktif()->orderBy('kategori')->orderBy('jenis')->orderBy('warna')->orderBy('ukuran')
            ->get(['id', 'nama_barang', 'kode_barang', 'kategori', 'jenis', 'warna', 'ukuran', 'ukuran_akhir', 'merek_logo', 'satuan']);

        return Inertia::render('Stock/Incoming', [
            'transactions' => $transactions,
            'barang_list' => $barangList,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Simpan transaksi barang masuk (Restock).
     */
    public function storeIncoming(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            ...$this->approvalFields(),
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id_barang' => ['required', 'distinct', Rule::exists('barang_pvc', 'id')->where('diarsipkan', 0)],
            'items.*.tanggal' => ['required', 'date', 'before_or_equal:today'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'items.*.id_barang.distinct' => 'Produk tidak boleh dipilih lebih dari satu kali dalam satu transaksi.',
            'items.*.tanggal.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
        ]);

        return $this->submitApproval($request, 'masuk', [
            'pihak' => 'Bagian Produksi Sumber PVC',
            'items' => array_map(fn ($item) => [...$item, 'pemasok' => 'Bagian Produksi Sumber PVC'], $validated['items']),
        ]);
    }

    /**
     * Tampilkan riwayat barang keluar.
     */
    public function outgoing(Request $request): Response
    {
        $query = BarangKeluar::with('barangPvc');

        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->whereHas('barangPvc', function($sub) use ($search) {
                    $sub->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('kode_barang', 'like', "%{$search}%")
                        ->orWhere('merek_logo', 'like', "%{$search}%");
                })->orWhere('tujuan_penggunaan', 'like', "%{$search}%")
                    ->orWhere('merek', 'like', "%{$search}%");
            });
        }

        $transactions = $query->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $barangList = BarangPvc::aktif()->orderBy('kategori')->orderBy('jenis')->orderBy('warna')->orderBy('ukuran')
            ->get(['id', 'nama_barang', 'kode_barang', 'kategori', 'jenis', 'warna', 'ukuran', 'ukuran_akhir', 'merek_logo', 'satuan', 'stok_saat_ini']);

        return Inertia::render('Stock/Outgoing', [
            'transactions' => $transactions,
            'barang_list' => $barangList,
            'bengkel' => Pelanggan::where('is_active', true)->orderBy('nama')->get(['nama', 'merek']),
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Simpan transaksi barang keluar (Usage / Production).
     */
    public function storeOutgoing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pelanggan' => ['required', 'string', 'max:255'],
            'merek' => ['nullable', 'string', 'max:100'],
            ...$this->approvalFields(),
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id_barang' => ['required', 'distinct', Rule::exists('barang_pvc', 'id')->where('diarsipkan', 0)],
            'items.*.tanggal' => ['required', 'date', 'before_or_equal:today'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'items.*.id_barang.distinct' => 'Produk tidak boleh dipilih lebih dari satu kali dalam satu transaksi.',
            'items.*.tanggal.before_or_equal' => 'Tanggal pengiriman tidak boleh melebihi hari ini.',
        ]);

        $brand = $validated['merek'] ?? Pelanggan::where('nama', $validated['pelanggan'])->value('merek');
        $items = array_map(fn ($item) => [
            ...$item,
            'tujuan_penggunaan' => $validated['pelanggan'],
            'merek' => $brand,
        ], $validated['items']);
        return $this->submitApproval($request, 'keluar', [
            'pihak' => $validated['pelanggan'], 'merek' => $brand, 'items' => $items,
        ]);
    }

    private function approvalFields(): array
    {
        return [
            'foto' => StockApprovalService::photoRules(),
            'pengajuan_asal_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private function submitApproval(Request $request, string $type, array $data): RedirectResponse
    {
        $pengajuan = $this->approval->submit(
            $request->user(), $type, $data, $request->file('foto'), $request->integer('pengajuan_asal_id') ?: null
        );

        return redirect()->route('stock.approvals.show', $pengajuan)
            ->with('success', $pengajuan->nomor().' menunggu pengesahan '.($pengajuan->langsungKePimpinan() ? 'Pimpinan.' : 'Kepala Gudang.'));
    }

    /**
     * Ringkasan mutasi stok per minggu untuk staf gudang.
     */
    public function weeklyReport(Request $request): Response
    {
        return Inertia::render('Stock/WeeklyReport', $this->stockReportData($request));
    }

    public function exportStockReportExcel(Request $request): StreamedResponse
    {
        $data = $this->stockReportData($request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Gudang');
        $sheet->setShowGridlines(false);
        $sheet->mergeCells('A1:H1')->setCellValue('A1', 'LAPORAN MUTASI BARANG JADI - SUMBER PVC');
        $sheet->mergeCells('A2:H2')->setCellValue('A2', strtoupper($data['period']['label']).': '.$data['period']['start'].' - '.$data['period']['end']);
        $sheet->fromArray(['No', 'Kategori', 'Varian', 'Warna', 'Masuk (kodi)', 'Keluar (kodi)', 'Penyesuaian (kodi)', 'Selisih (kodi)'], null, 'A4');

        $row = 5;
        foreach ($data['rows'] as $index => $item) {
            $sheet->fromArray([$index + 1, $item['kategori'], $item['jenis'], $item['warna'], $item['masuk'], $item['keluar'], $item['penyesuaian'], $item['selisih']], null, 'A'.$row++);
        }
        $sheet->fromArray(['', '', '', 'TOTAL', $data['totals']['masuk'], $data['totals']['keluar'], $data['totals']['penyesuaian'], $data['totals']['selisih']], null, 'A'.$row);

        $sheet->getStyle('A1:H1')->applyFromArray(['font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->getStyle('A2:H2')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => '1E40AF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->getStyle('A4:H4')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->getStyle('A'.$row.':H'.$row)->applyFromArray(['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']], 'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]]]);
        $sheet->getStyle('E5:H'.$row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('E5:H'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->freezePane('A5');
        foreach (['A' => 7, 'B' => 18, 'C' => 52, 'D' => 16, 'E' => 17, 'F' => 17, 'G' => 20, 'H' => 17] as $column => $width) $sheet->getColumnDimension($column)->setWidth($width);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->setAutoFilter('A4:H'.max(4, $row - 1));

        $writer = new Xlsx($spreadsheet);
        $filename = 'Laporan-Gudang-'.$data['period']['type'].'-'.$data['period']['key'].'.xlsx';
        return new StreamedResponse(fn () => $writer->save('php://output'), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function exportStockReportPdf(Request $request)
    {
        $data = $this->stockReportData($request);
        return Pdf::loadView('pdf.stock-report', $data)
            ->setPaper('a4', 'landscape')
            ->download('Laporan-Gudang-'.$data['period']['type'].'-'.$data['period']['key'].'.pdf');
    }

    private function stockReportData(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:weekly,monthly'],
            'date' => ['nullable', 'date'],
            'week' => ['nullable', 'date'],
        ]);
        $type = $validated['type'] ?? 'weekly';
        $requestedDate = $validated['date'] ?? $validated['week'] ?? now()->toDateString();
        $date = Carbon::parse($requestedDate);
        $start = $type === 'monthly' ? $date->copy()->startOfMonth() : $date->copy()->startOfWeek(Carbon::MONDAY);
        $end = $type === 'monthly' ? $date->copy()->endOfMonth() : $date->copy()->endOfWeek(Carbon::SUNDAY);

        $incoming = BarangMasuk::query()
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->selectRaw('id_barang, SUM(jumlah) as total')
            ->groupBy('id_barang')
            ->pluck('total', 'id_barang');

        $outgoing = BarangKeluar::query()
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->selectRaw('id_barang, SUM(jumlah) as total')
            ->groupBy('id_barang')
            ->pluck('total', 'id_barang');

        $adjustments = PenyesuaianStok::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('id_barang, SUM(jumlah) as total')
            ->groupBy('id_barang')
            ->pluck('total', 'id_barang');

        $productIds = $incoming->keys()->merge($outgoing->keys())->merge($adjustments->keys())->unique();
        $rows = BarangPvc::query()
            ->whereIn('id', $productIds)
            ->orderBy('kategori')->orderBy('jenis')->orderBy('warna')
            ->get(['id', 'kode_barang', 'kategori', 'nama_barang', 'warna', 'ukuran', 'ukuran_akhir', 'merek_logo'])
            ->map(fn (BarangPvc $product) => [
                'id' => $product->id,
                'kategori' => $product->kategori,
                'jenis' => implode(' · ', array_filter([
                    $product->nama_barang, $product->kode_barang,
                    $product->ukuran ? 'Uk. '.$product->labelUkuran() : null,
                    $product->merek_logo ? 'Logo '.$product->merek_logo : null,
                ])),
                'warna' => $product->warna,
                'masuk' => (int) ($incoming[$product->id] ?? 0),
                'keluar' => (int) ($outgoing[$product->id] ?? 0),
                'penyesuaian' => (int) ($adjustments[$product->id] ?? 0),
                'selisih' => (int) ($incoming[$product->id] ?? 0) - (int) ($outgoing[$product->id] ?? 0) + (int) ($adjustments[$product->id] ?? 0),
            ])->values();

        return [
            'period' => [
                'type' => $type,
                'date' => $type === 'monthly' ? $start->format('Y-m') : $start->toDateString(),
                'key' => $type === 'monthly' ? $start->format('Y-m') : $start->toDateString(),
                'label' => $type === 'monthly' ? 'Periode Bulanan' : 'Periode Mingguan',
                'start' => $start->translatedFormat('d M Y'),
                'end' => $end->translatedFormat('d M Y'),
            ],
            'rows' => $rows,
            'totals' => [
                'masuk' => (int) $incoming->sum(),
                'keluar' => (int) $outgoing->sum(),
                'penyesuaian' => (int) $adjustments->sum(),
                'selisih' => (int) $incoming->sum() - (int) $outgoing->sum() + (int) $adjustments->sum(),
            ],
        ];
    }

    /**
     * Tampilkan daftar notifikasi stok kritis.
     */
    public function notifications(): Response
    {
        $notifications = NotifikasiStok::with('barangPvc')
            ->orderBy('is_read', 'asc')
            ->orderBy('tanggal', 'desc')
            ->get();

        return Inertia::render('Stock/Notifications', [
            'notifications' => $notifications,
            'unread_count' => NotifikasiStok::where('is_read', false)->count(),
        ]);
    }

    /**
     * Tandai notifikasi stok telah dibaca.
     */
    public function markAsRead(NotifikasiStok $notification): RedirectResponse
    {
        $notification->update(['is_read' => true]);
        return redirect()->back()->with('success', 'Notifikasi ditandai dibaca.');
    }

    /**
     * Tandai semua notifikasi dibaca.
     */
    public function readAllNotifications(): RedirectResponse
    {
        NotifikasiStok::where('is_read', false)->update(['is_read' => true]);
        return redirect()->back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
