<?php

namespace Tests\Feature;

use App\Models\BarangPvc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class WarehouseStockTest extends TestCase
{
    use RefreshDatabase, InteractsWithStockApprovals;

    private function warehouse(): User
    {
        return User::create([
            'nama' => 'Staf Gudang Test',
            'username' => 'gudang.test',
            'password' => 'password',
            'role' => 'warehouse',
            'is_active' => true,
        ]);
    }

    private function product(string $code, int $stock = 0): BarangPvc
    {
        return BarangPvc::create([
            'nama_barang' => 'Pria Dewasa - Putih',
            'kode_barang' => $code,
            'kategori' => 'Tali Jepit',
            'jenis' => 'Pria Dewasa',
            'warna' => 'Putih',
            'satuan' => 'kodi',
            'stok_minimum' => 10,
            'stok_saat_ini' => $stock,
        ]);
    }

    public function test_multiple_print_results_are_saved_at_once(): void
    {
        $first = $this->product('TJ-TEST-1');
        $second = $this->product('TJ-TEST-2');

        $this->actingAs($this->warehouse())->postStockAndApprove(route('stock.incoming.store'), [
            'items' => [
                ['id_barang' => $first->id, 'tanggal' => '2026-09-04', 'jumlah' => 100, 'keterangan' => null],
                ['id_barang' => $second->id, 'tanggal' => '2026-09-04', 'jumlah' => 50, 'keterangan' => null],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(100, $first->fresh()->stok_saat_ini);
        $this->assertSame(50, $second->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('barang_masuk', 2);
    }

    public function test_customer_shipment_reduces_each_product_stock(): void
    {
        $first = $this->product('TJ-TEST-3', 100);
        $second = $this->product('TJ-TEST-4', 80);

        $this->actingAs($this->warehouse())->postStockAndApprove(route('stock.outgoing.store'), [
            'pelanggan' => 'Toko Sandal Jaya',
            'items' => [
                ['id_barang' => $first->id, 'tanggal' => '2026-09-04', 'jumlah' => 25, 'keterangan' => null],
                ['id_barang' => $second->id, 'tanggal' => '2026-09-04', 'jumlah' => 30, 'keterangan' => null],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(75, $first->fresh()->stok_saat_ini);
        $this->assertSame(50, $second->fresh()->stok_saat_ini);
        $this->assertDatabaseHas('barang_keluar', ['tujuan_penggunaan' => 'Toko Sandal Jaya']);
    }

    public function test_variant_shipment_and_stock_adjustment_keep_separate_balances(): void
    {
        $size39 = $this->product('PVC-009-HTM-39', 5);
        $size40 = $this->product('PVC-009-HTM-40', 5);
        $size39->update(['ukuran' => 39]);
        $size40->update(['ukuran' => 40]);
        $this->actingAs($this->warehouse());

        $date = now()->toDateString();
        $this->postStockAndApprove(route('stock.outgoing.store'), [
            'pelanggan' => 'Bengkel Cipta Langkah',
            'merek' => 'Lantara',
            'items' => [
                ['id_barang' => $size39->id, 'tanggal' => $date, 'jumlah' => 1],
                ['id_barang' => $size40->id, 'tanggal' => $date, 'jumlah' => 6],
            ],
        ])->assertSessionHasErrors('keputusan');
        $this->assertDatabaseCount('barang_keluar', 0);
        $this->assertSame(5, $size39->fresh()->stok_saat_ini);

        $this->postStockAndApprove(route('stock.outgoing.store'), [
            'pelanggan' => 'Bengkel Cipta Langkah',
            'merek' => 'Lantara',
            'items' => [
                ['id_barang' => $size39->id, 'tanggal' => $date, 'jumlah' => 1],
                ['id_barang' => $size40->id, 'tanggal' => $date, 'jumlah' => 2],
            ],
        ])->assertSessionHasNoErrors();
        $reference = $size39->barangKeluar()->firstOrFail()->referensi;
        $this->assertNotEmpty($reference);
        $this->assertDatabaseHas('barang_keluar', [
            'id_barang' => $size40->id, 'merek' => 'Lantara', 'referensi' => $reference,
        ]);

        $adjustment = [
            'id_barang' => $size40->id, 'saldo_tercatat' => 5, 'saldo_fisik' => 2,
            'alasan' => 'Selisih saat hitung fisik', 'sebab' => 'pencatatan',
        ];
        $this->postStockAndApprove(route('stock.adjustments.store'), $adjustment)->assertSessionHasErrors('saldo_fisik');
        $this->postStockAndApprove(route('stock.adjustments.store'), [...$adjustment, 'saldo_tercatat' => 3])
            ->assertSessionHasNoErrors();

        $this->assertSame(4, $size39->fresh()->stok_saat_ini);
        $this->assertSame(2, $size40->fresh()->stok_saat_ini);
        $this->assertDatabaseHas('penyesuaian_stok', ['id_barang' => $size40->id, 'jumlah' => -1]);
        $this->get(route('stock.available', ['ukuran' => 40, 'status' => 'menipis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 1)
                ->where('items.data.0.id', $size40->id)
                ->where('items.data.0.status_stok', 'menipis'));
        $this->get(route('stock.weekly-report'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('totals.penyesuaian', -1)->where('totals.selisih', -4));
    }

    public function test_strap_size_filter_and_logo_stock_are_separate(): void
    {
        $this->seed(\Database\Seeders\DemoStrapStockSeeder::class);
        $plain = BarangPvc::where('kode_barang', 'TJ-PD-HTM-39-41')->firstOrFail();
        $logo = BarangPvc::where('kode_barang', 'TJ-PD-HTM-39-41-PJR')->firstOrFail();
        $this->actingAs($this->warehouse())
            ->get(route('stock.available', ['kategori' => 'Tali Jepit', 'ukuran' => 40]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 2)
                ->where('items.data.0.kode_barang', $plain->kode_barang)
                ->where('items.data.0.ukuran_akhir', 41)
                ->where('items.data.1.merek_logo', 'Pijara'));

        $shipment = [
            'pelanggan' => 'Bengkel Karya Pijak',
            'merek' => 'Lantara',
            'items' => [['id_barang' => $logo->id, 'tanggal' => now()->toDateString(), 'jumlah' => 1]],
        ];
        $this->postStockAndApprove(route('stock.outgoing.store'), $shipment)->assertSessionHasErrors('merek');
        $this->assertSame(2, $logo->fresh()->stok_saat_ini);
        $this->postStockAndApprove(route('stock.outgoing.store'), [...$shipment, 'merek' => 'Pijara'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $logo->fresh()->stok_saat_ini);
        $this->assertSame(8, $plain->fresh()->stok_saat_ini);
    }

    public function test_admin_can_create_a_boloni_size_and_cannot_create_out_of_range_stock(): void
    {
        $this->actingAs(User::create([
            'nama' => 'Admin Test',
            'username' => 'admin.test',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]));
        $variant = [
            'kode_barang' => 'BG-TEST-35',
            'kategori' => 'Boloni Gunung',
            'warna' => 'Hitam Uji',
            'ukuran' => '35',
            'stok_saat_ini' => 0,
            'stok_minimum' => 1,
        ];
        $this->post(route('admin.master-products.store'), [...$variant, 'ukuran' => '34'])
            ->assertSessionHasErrors('ukuran');
        $this->post(route('admin.master-products.store'), $variant)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('barang_pvc', [
            'kode_barang' => 'BG-TEST-35', 'ukuran' => 35, 'ukuran_akhir' => null, 'satuan' => 'kodi',
        ]);
    }

    public function test_demo_catalog_fills_all_sizes_and_preserves_legacy_history(): void
    {
        $legacy = $this->product('TJ-TEST-LEGACY', 7);
        $legacy->update(['jenis' => 'Model Uji Arsip']);
        $this->seed(\Database\Seeders\DemoCatalogSizesSeeder::class);

        $active = BarangPvc::aktif()->where('kode_barang', 'like', 'TJ-TEST-LEGACY-%')->orderBy('ukuran')->get();
        $this->assertSame(range(35, 43), $active->pluck('ukuran')->all());
        $this->assertTrue($active->every(fn ($item) => $item->stok_saat_ini > 0 && $item->satuan === 'kodi'));
        $this->assertTrue($legacy->fresh()->diarsipkan);
        $this->assertSame(7, $legacy->fresh()->stok_saat_ini);

        $transactions = \App\Models\BarangMasuk::count();
        $this->seed(\Database\Seeders\DemoCatalogSizesSeeder::class);
        $this->assertSame($transactions, \App\Models\BarangMasuk::count());

        $this->actingAs($this->warehouse())->postStockAndApprove(route('stock.outgoing.store'), [
            'pelanggan' => 'Bengkel Test',
            'items' => [['id_barang' => $legacy->id, 'tanggal' => now()->toDateString(), 'jumlah' => 1]],
        ])->assertSessionHasErrors('items.0.id_barang');
        $this->get(route('stock.outgoing'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('barang_list', fn ($items) => collect($items)
                ->where('jenis', 'Model Uji Arsip')->pluck('ukuran')->values()->all() === range(35, 43)));
    }

    public function test_warehouse_can_view_weekly_stock_report(): void
    {
        $product = $this->product('TJ-TEST-WEEK', 100);
        $warehouse = $this->warehouse();

        $this->actingAs($warehouse)->postStockAndApprove(route('stock.incoming.store'), [
            'items' => [['id_barang' => $product->id, 'tanggal' => '2026-09-02', 'jumlah' => 20, 'keterangan' => null]],
        ]);

        $this->actingAs($warehouse)->postStockAndApprove(route('stock.outgoing.store'), [
            'pelanggan' => 'Pelanggan Test',
            'items' => [['id_barang' => $product->id, 'tanggal' => '2026-09-03', 'jumlah' => 5, 'keterangan' => null]],
        ]);

        $this->actingAs($warehouse)
            ->get(route('stock.weekly-report', ['week' => '2026-09-02']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/WeeklyReport')
                ->where('totals.masuk', 20)
                ->where('totals.keluar', 5)
                ->where('totals.selisih', 15)
                ->has('rows', 1)
            );

        $this->actingAs($warehouse)
            ->get(route('stock.report.excel', ['type' => 'weekly', 'date' => '2026-09-02']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($warehouse)
            ->get(route('stock.report.pdf', ['type' => 'monthly', 'date' => '2026-09-01']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
