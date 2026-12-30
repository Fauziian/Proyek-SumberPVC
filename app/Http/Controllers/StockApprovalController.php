<?php

namespace App\Http\Controllers;

use App\Models\BarangPvc;
use App\Models\PengajuanStok;
use App\Services\StockApprovalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StockApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate(['status' => ['nullable', Rule::in([
            PengajuanStok::MENUNGGU_KEPALA, PengajuanStok::MENUNGGU_PIMPINAN, PengajuanStok::DISAHKAN, PengajuanStok::DITOLAK,
        ])]]);
        $user = $request->user();
        $query = PengajuanStok::query()->select(['id', 'jenis', 'status', 'pengaju_nama', 'created_at']);
        if ($user->role === 'warehouse') {
            $query->where('pengaju_id', $user->id);
        }
        if ($data['status'] ?? null) {
            $query->where('status', $data['status']);
        }

        return Inertia::render('Stock/Approvals', [
            'items' => $query->latest('id')->paginate(15)->withQueryString(),
            'status' => $data['status'] ?? '',
        ]);
    }

    public function dailyPdf(Request $request): \Illuminate\Http\Response
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
        ]);

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $data['tanggal'], 'Asia/Jakarta');
        $storageZone = config('app.timezone');
        $query = PengajuanStok::query()
            ->where('jenis', $data['jenis'])
            ->where('status', PengajuanStok::DISAHKAN)
            ->where('disahkan_pada', '>=', $day->setTimezone($storageZone))
            ->where('disahkan_pada', '<', $day->addDay()->setTimezone($storageZone));
        $own = $request->user()->role === 'warehouse';
        if ($own) {
            $query->where('pengaju_id', $request->user()->id);
        }

        $entries = $query->orderBy('disahkan_pada')->orderBy('id')->get();
        $total = $entries->sum(fn (PengajuanStok $entry) => array_sum(array_column($entry->data['items'], 'jumlah')));
        $type = $data['jenis'];

        return Pdf::loadView('pdf.stock-approval-daily', compact('entries', 'total', 'day', 'type', 'own'))
            ->setPaper('a4', 'landscape')->download('pengesahan-harian-'.$type.'-'.$data['tanggal'].'.pdf');
    }

    public function show(Request $request, PengajuanStok $pengajuan): Response
    {
        $this->authorizeRead($request, $pengajuan);
        $ids = array_column($pengajuan->data['items'], 'id_barang');
        $stock = BarangPvc::aktif()->whereIn('id', $ids)->pluck('stok_saat_ini', 'id');

        return Inertia::render('Stock/ApprovalDetail', [
            'pengajuan' => $pengajuan,
            'stok' => (object) $stock->all(),
            'ada_foto_serah_terima' => $pengajuan->foto_serah_terima !== null,
            'ada_foto_kepala' => $pengajuan->foto_kepala !== null,
            'ada_foto_pimpinan' => $pengajuan->foto_pimpinan !== null,
            'wajib_foto_pengesahan' => $pengajuan->wajibFotoPengesahan($request->user()->role),
            'boleh_memutuskan' => $this->canDecide($request, $pengajuan),
            'perlu_pimpinan' => $pengajuan->perluPimpinan(),
        ]);
    }

    public function decide(Request $request, PengajuanStok $pengajuan, StockApprovalService $approval): RedirectResponse
    {
        abort_if((int) $pengajuan->pengaju_id === $request->user()->id, 403);
        $requiresPhoto = $pengajuan->wajibFotoPengesahan($request->user()->role) && $request->input('keputusan') === 'sahkan';
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['sahkan', 'tolak'])],
            'foto' => $requiresPhoto ? StockApprovalService::photoRules() : ['prohibited'],
            'alasan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:500'],
        ]);

        $approval->decide($pengajuan, $request->user(), $data['keputusan'], $request->file('foto'), $data['alasan'] ?? null);

        $message = match ($pengajuan->fresh()->status) {
            PengajuanStok::DISAHKAN => 'Pengajuan disahkan. Stok sudah diperbarui dan PDF pengesahan tersedia.',
            PengajuanStok::MENUNGGU_PIMPINAN => 'Pengajuan diteruskan ke Pimpinan. Stok masih menunggu persetujuan terakhir.',
            default => 'Pengajuan ditolak. Saldo stok tetap.',
        };

        return back()->with('success', $message);
    }

    public function handover(Request $request, PengajuanStok $pengajuan, StockApprovalService $approval): RedirectResponse
    {
        $this->authorizeRead($request, $pengajuan);
        $request->validate(['foto' => StockApprovalService::photoRules()]);
        $approval->recordHandover($pengajuan, $request->user(), $request->file('foto'));

        return back()->with('success', 'Bukti penerimaan berhasil dicatat.');
    }

    public function photo(Request $request, PengajuanStok $pengajuan, string $jenis): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeRead($request, $pengajuan);
        $path = match ($jenis) {
            'kepala' => $pengajuan->foto_kepala,
            'pimpinan' => $pengajuan->foto_pimpinan,
            'serah-terima' => $pengajuan->foto_serah_terima,
            default => $pengajuan->foto_bukti,
        };
        $disk = Storage::disk(config('filesystems.evidence_disk', 'local'));
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function pdf(Request $request, PengajuanStok $pengajuan, string $jenis): \Illuminate\Http\Response
    {
        $this->authorizeRead($request, $pengajuan);
        $final = $jenis === 'pengesahan';
        abort_unless($final ? $pengajuan->status === PengajuanStok::DISAHKAN
            : in_array($pengajuan->status, [PengajuanStok::MENUNGGU_KEPALA, PengajuanStok::MENUNGGU_PIMPINAN], true), 403);

        $photo = null;
        $path = $pengajuan->foto_pimpinan ?? $pengajuan->foto_kepala;
        $signatory = $pengajuan->foto_pimpinan || (!$final && $pengajuan->langsungKePimpinan()) ? 'Pimpinan' : 'Kepala Gudang';
        if ($final && $path) {
            $disk = Storage::disk(config('filesystems.evidence_disk', 'local'));
            abort_unless($disk->exists($path), 404, 'Foto pengesahan tidak ditemukan.');
            $photo = 'data:'.$disk->mimeType($path).';base64,'.base64_encode($disk->get($path));
        }

        return Pdf::loadView('pdf.stock-approval', compact('pengajuan', 'final', 'photo', 'signatory'))
            ->download($jenis.'-'.$pengajuan->nomor().'.pdf');
    }

    private function authorizeRead(Request $request, PengajuanStok $pengajuan): void
    {
        abort_if($request->user()->role === 'warehouse' && (int) $pengajuan->pengaju_id !== $request->user()->id, 403);
    }

    private function canDecide(Request $request, PengajuanStok $pengajuan): bool
    {
        $user = $request->user();
        return (int) $pengajuan->pengaju_id !== $user->id
            && (($user->role === 'warehouse_head' && !$pengajuan->langsungKePimpinan() && $pengajuan->status === PengajuanStok::MENUNGGU_KEPALA)
                || ($user->role === 'leadership' && (int) $pengajuan->kepala_id !== $user->id
                    && $pengajuan->status === PengajuanStok::MENUNGGU_PIMPINAN));
    }
}
