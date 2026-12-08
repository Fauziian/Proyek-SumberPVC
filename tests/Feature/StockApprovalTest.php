<?php

namespace Tests\Feature;

use App\Models\BarangPvc;
use App\Models\PengajuanStok;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StockApprovalTest extends TestCase
{
    use RefreshDatabase, InteractsWithStockApprovals;

    private function user(string $role, string $name = ''): User
    {
        return User::create([
            'nama' => $name ?: $role, 'username' => $name ?: $role,
            'password' => 'password', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function product(): BarangPvc
    {
        return BarangPvc::create([
            'nama_barang' => 'Boloni Gunung', 'kode_barang' => 'BG-PTH-UJI-40',
            'kategori' => 'Boloni Gunung', 'warna' => 'Putih', 'ukuran' => 40, 'satuan' => 'kodi',
            'stok_minimum' => 2, 'stok_saat_ini' => 11,
        ]);
    }

    private function outgoing(BarangPvc $product): array
    {
        return [
            'pelanggan' => 'Bengkel Pijara', 'merek' => 'Pijara', 'foto' => $this->stockPhoto(),
            'items' => [['id_barang' => $product->id, 'tanggal' => today()->toDateString(), 'jumlah' => 3]],
        ];
    }

    public function test_only_approval_changes_stock_and_enables_private_final_pdf(): void
    {
        $staff = $this->user('warehouse');
        $head = $this->user('warehouse_head');
        $lead = $this->user('leadership');
        $product = $this->product();
        $this->actingAs($staff)->post(route('stock.outgoing.store'), $this->outgoing($product))->assertSessionHasNoErrors();
        $request = PengajuanStok::sole();
        $this->assertSame(PengajuanStok::MENUNGGU_PIMPINAN, $request->status);
        $this->assertSame(11, $product->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('barang_keluar', 0);
        Storage::disk('local')->assertExists($request->foto_bukti);
        $this->get(route('stock.approvals.pdf', [$request, 'pemeriksaan']))->assertDownload('pemeriksaan-'.$request->nomor().'.pdf');
        $this->get(route('stock.approvals.pdf', [$request, 'pengesahan']))->assertForbidden();

        $this->actingAs($this->user('warehouse', 'staf-lain'))
            ->get(route('stock.approvals.photo', [$request, 'bukti']))->assertForbidden();
        $this->actingAs($head)->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan'])
            ->assertSessionHasErrors('keputusan');

        $staff->update(['role' => 'leadership']);
        $this->actingAs($staff)->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan', 'foto' => $this->stockPhoto()])
            ->assertForbidden();

        $this->actingAs($lead)->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan'])
            ->assertSessionHasErrors('foto');
        $this->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan', 'foto' => $this->stockPhoto()])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('barang_keluar', ['referensi' => $request->referensi, 'jumlah' => 3]);
        $this->assertSame($lead->id, $request->fresh()->pimpinan_id);
        $this->assertNull($request->fresh()->kepala_id);
        $this->get(route('stock.approvals.photo', [$request, 'pimpinan']))->assertOk();
        $pdf = $this->get(route('stock.approvals.pdf', [$request, 'pengesahan']))
            ->assertDownload('pengesahan-'.$request->nomor().'.pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan', 'foto' => $this->stockPhoto()])
            ->assertSessionHasErrors('keputusan');
        $this->assertDatabaseCount('barang_keluar', 1);
        $this->assertSame(8, $product->fresh()->stok_saat_ini);
        $this->assertCount(2, Storage::disk('local')->allFiles('pengesahan-stok'));

        $staff->update(['role' => 'warehouse']);
        $this->actingAs($staff)->post(route('stock.approvals.handover', $request), ['foto' => $this->stockPhoto()])
            ->assertSessionHasNoErrors();
        $this->get(route('stock.approvals.photo', [$request, 'serah-terima']))->assertOk();
        $this->post(route('stock.approvals.handover', $request), ['foto' => $this->stockPhoto()])
            ->assertSessionHasErrors('foto');
        $this->assertSame(8, $product->fresh()->stok_saat_ini);
        $this->assertCount(3, Storage::disk('local')->allFiles('pengesahan-stok'));
    }

    public function test_daily_pdf_uses_indonesia_approval_date_and_role_scope(): void
    {
        $staff = $this->user('warehouse');
        $other = $this->user('warehouse', 'staf-lain');
        $head = $this->user('warehouse_head');
        $lead = $this->user('leadership');
        $product = $this->product();

        $this->actingAs($staff)->post(route('stock.outgoing.store'), $this->outgoing($product))->assertSessionHasNoErrors();
        $own = PengajuanStok::latest('id')->firstOrFail();
        $this->actingAs($lead)->post(route('stock.approvals.decide', $own), ['keputusan' => 'sahkan', 'foto' => $this->stockPhoto()])
            ->assertSessionHasNoErrors();

        $storageZone = config('app.timezone');
        $start = \Carbon\CarbonImmutable::parse('2026-11-15 00:00:00', 'Asia/Jakarta');
        $own->update(['disahkan_pada' => $start->setTimezone($storageZone)]);
        $own->refresh();
        $otherApproved = $own->replicate();
        $otherApproved->fill(['referensi' => (string) \Illuminate\Support\Str::uuid(), 'pengaju_id' => $other->id])->save();
        $before = $own->replicate();
        $before->fill(['referensi' => (string) \Illuminate\Support\Str::uuid(), 'disahkan_pada' => $start->subSecond()->setTimezone($storageZone)])->save();
        $pending = $own->replicate();
        $pending->fill(['referensi' => (string) \Illuminate\Support\Str::uuid(), 'status' => PengajuanStok::MENUNGGU_PIMPINAN])->save();
        $incoming = $own->replicate();
        $incoming->fill(['referensi' => (string) \Illuminate\Support\Str::uuid(), 'jenis' => 'masuk'])->save();

        $uri = route('stock.approvals.daily-pdf', ['tanggal' => '2026-11-15', 'jenis' => 'keluar']);
        $file = 'pengesahan-harian-keluar-2026-11-15.pdf';
        $pdf = $this->actingAs($lead)->get($uri)->assertDownload($file);
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $document = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $document->shouldReceive('setPaper')->twice()->with('a4', 'landscape')->andReturnSelf();
        $document->shouldReceive('download')->with($file)->twice()->andReturn(response('%PDF'));
        Pdf::shouldReceive('loadView')->once()->withArgs(fn ($view, $data) =>
            $view === 'pdf.stock-approval-daily' && $data['own'] &&
            $data['entries']->modelKeys() === [$own->id] && $data['total'] === 3)->andReturn($document);
        Pdf::shouldReceive('loadView')->once()->withArgs(fn ($view, $data) =>
            $view === 'pdf.stock-approval-daily' && !$data['own'] &&
            $data['entries']->modelKeys() === [$own->id, $otherApproved->id] && $data['total'] === 6)->andReturn($document);
        $this->actingAs($staff)->get($uri)->assertOk();
        $this->actingAs($head)->get($uri)->assertOk();
    }

    public function test_loss_correction_requires_two_people_and_rejected_requests_can_be_linked(): void
    {
        $staff = $this->user('warehouse');
        $head = $this->user('warehouse_head');
        $lead = $this->user('leadership');
        $product = $this->product();
        $form = [
            'id_barang' => $product->id, 'saldo_tercatat' => 11, 'saldo_fisik' => 9,
            'sebab' => 'hilang', 'alasan' => 'Selisih hasil pemeriksaan gudang',
        ];
        $this->actingAs($staff)->post(route('stock.adjustments.store'), [...$form, 'foto' => $this->stockPhoto()])
            ->assertSessionHasNoErrors();
        $initial = PengajuanStok::sole();
        $this->actingAs($head)->post(route('stock.approvals.decide', $initial), ['keputusan' => 'tolak'])
            ->assertSessionHasErrors('alasan');
        $this->post(route('stock.approvals.decide', $initial), ['keputusan' => 'tolak', 'alasan' => 'Hitung bersama saksi.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(11, $product->fresh()->stok_saat_ini);

        $this->actingAs($staff)->post(route('stock.adjustments.store'), [
            ...$form, 'foto' => $this->stockPhoto(), 'pengajuan_asal_id' => $initial->id,
        ])->assertSessionHasNoErrors();
        $request = PengajuanStok::latest('id')->firstOrFail();
        $this->assertEquals($initial->id, $request->pengajuan_asal_id);
        $this->actingAs($head)->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan', 'foto' => $this->stockPhoto()])
            ->assertSessionHasNoErrors();
        $this->assertSame(PengajuanStok::MENUNGGU_PIMPINAN, $request->fresh()->status);
        $this->assertSame(11, $product->fresh()->stok_saat_ini);
        $this->actingAs($lead)->post(route('stock.approvals.decide', $request), ['keputusan' => 'sahkan'])
            ->assertSessionHasNoErrors();
        $this->assertSame(9, $product->fresh()->stok_saat_ini);
        $this->assertSame(PengajuanStok::DISAHKAN, $request->fresh()->status);
        $this->assertDatabaseHas('penyesuaian_stok', ['referensi' => $request->referensi, 'jumlah' => -2]);
    }
}
