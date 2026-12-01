<?php

namespace Tests\Feature\Warehouse;

use App\Models\BarangMasuk;
use App\Models\BarangPvc;
use App\Models\NotifikasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * TASK-022 — Pengujian modul Gudang: stok tersedia, barang masuk, barang keluar,
 * dan alert stok kritis.
 */
class StockTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman Inertia memuat aset Vite; manifest build tidak diperlukan saat tes.
        $this->withoutVite();
    }

    private function warehouse(): User
    {
        return User::factory()->create(['role' => 'warehouse']);
    }

    private function product(string $code, int $stock = 0, int $minimum = 25, string $warna = 'Putih'): BarangPvc
    {
        return BarangPvc::create([
            'nama_barang' => "Pria Dewasa - {$warna}",
            'kode_barang' => $code,
            'kategori' => 'Tali Jepit',
            'jenis' => 'Pria Dewasa',
            'warna' => $warna,
            'satuan' => 'kodi',
            'stok_minimum' => $minimum,
            'stok_saat_ini' => $stock,
        ]);
    }

    public function test_only_warehouse_can_open_stock_pages(): void
    {
        $pages = ['stock.available', 'stock.incoming', 'stock.outgoing', 'stock.notifications'];

        foreach ($pages as $page) {
            $this->get(route($page))->assertRedirect('/login');
        }

        foreach (['admin', 'hr'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            foreach ($pages as $page) {
                $this->actingAs($user)->get(route($page))->assertForbidden();
            }
        }

        $warehouse = $this->warehouse();
        $this->actingAs($warehouse)->get(route('stock.available'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Stock/Available'));
        $this->actingAs($warehouse)->get(route('stock.incoming'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Stock/Incoming'));
        $this->actingAs($warehouse)->get(route('stock.outgoing'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Stock/Outgoing'));
        $this->actingAs($warehouse)->get(route('stock.notifications'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Stock/Notifications'));
    }

    public function test_available_stock_can_be_filtered_by_status(): void
    {
        // Kode unik "UJI-" agar tidak bercampur dengan produk bawaan migrasi.
        $this->product('UJI-AMAN', 100, 25, 'Putih');      // aman
        $this->product('UJI-MENIPIS', 30, 25, 'Hitam');    // menipis (<= 32.5)
        $this->product('UJI-KRITIS', 20, 25, 'Merah');     // kritis (<= minimum)
        $this->product('UJI-KOSONG', 0, 25, 'Biru');       // kosong

        $warehouse = $this->warehouse();

        foreach (['aman' => 'UJI-AMAN', 'menipis' => 'UJI-MENIPIS', 'kritis' => 'UJI-KRITIS', 'kosong' => 'UJI-KOSONG'] as $status => $code) {
            $this->actingAs($warehouse)
                ->get(route('stock.available', ['status' => $status, 'search' => 'UJI-']))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->has('items.data', 1)
                    ->where('items.data.0.kode_barang', $code)
                    ->where('items.data.0.status_stok', $status)
                );
        }
    }

    public function test_incoming_print_result_adds_stock_as_production(): void
    {
        $product = $this->product('TJ-IN-1', 10);

        $this->actingAs($this->warehouse())->post(route('stock.incoming.store'), [
            'items' => [['id_barang' => $product->id, 'tanggal' => now()->toDateString(), 'jumlah' => 40, 'keterangan' => 'Mesin 2']],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(50, $product->fresh()->stok_saat_ini);
        $this->assertDatabaseHas('barang_masuk', [
            'id_barang' => $product->id,
            'jumlah' => 40,
            'jenis_transaksi' => BarangMasuk::JENIS_PRODUKSI,
        ]);
    }

    public function test_incoming_rejects_future_date_and_duplicate_product(): void
    {
        $product = $this->product('TJ-IN-2', 10);

        $this->actingAs($this->warehouse())->post(route('stock.incoming.store'), [
            'items' => [
                ['id_barang' => $product->id, 'tanggal' => now()->addDay()->toDateString(), 'jumlah' => 5],
                ['id_barang' => $product->id, 'tanggal' => now()->toDateString(), 'jumlah' => 5],
            ],
        ])->assertSessionHasErrors(['items.0.tanggal', 'items.0.id_barang']);

        $this->assertSame(10, $product->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('barang_masuk', 0);
    }

    public function test_outgoing_with_insufficient_stock_is_rejected_and_rolled_back(): void
    {
        $enough = $this->product('TJ-OUT-1', 100, 25, 'Putih');
        $short = $this->product('TJ-OUT-2', 5, 25, 'Hitam');

        $this->actingAs($this->warehouse())->post(route('stock.outgoing.store'), [
            'pelanggan' => 'Toko Sandal Jaya',
            'items' => [
                ['id_barang' => $enough->id, 'tanggal' => now()->toDateString(), 'jumlah' => 10],
                ['id_barang' => $short->id, 'tanggal' => now()->toDateString(), 'jumlah' => 10],
            ],
        ])->assertSessionHas('error');

        // Satu transaksi gagal: seluruh batch dibatalkan.
        $this->assertSame(100, $enough->fresh()->stok_saat_ini);
        $this->assertSame(5, $short->fresh()->stok_saat_ini);
        $this->assertDatabaseCount('barang_keluar', 0);
    }

    public function test_outgoing_below_minimum_creates_critical_alert_and_restock_resolves_it(): void
    {
        $product = $this->product('TJ-ALERT', 40, 25);
        $warehouse = $this->warehouse();

        $this->actingAs($warehouse)->post(route('stock.outgoing.store'), [
            'pelanggan' => 'Toko Makmur',
            'items' => [['id_barang' => $product->id, 'tanggal' => now()->toDateString(), 'jumlah' => 20]],
        ])->assertSessionHas('success');

        $this->assertSame(20, $product->fresh()->stok_saat_ini);
        $this->assertDatabaseHas('notifikasi_stok', ['id_barang' => $product->id, 'is_read' => false]);

        // Badge menu gudang membaca jumlah notifikasi yang belum dibaca.
        $this->actingAs($warehouse)->get(route('stock.notifications'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('unread_count', 1)
                ->where('unread_notifications_count', 1)
            );

        // Stok diisi kembali di atas minimum: alert lama otomatis selesai.
        $this->actingAs($warehouse)->post(route('stock.incoming.store'), [
            'items' => [['id_barang' => $product->id, 'tanggal' => now()->toDateString(), 'jumlah' => 30]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(50, $product->fresh()->stok_saat_ini);
        $this->assertSame(0, NotifikasiStok::where('is_read', false)->count());
    }

    public function test_notifications_can_be_marked_as_read(): void
    {
        $first = $this->product('TJ-N-1', 5, 25, 'Putih');
        $second = $this->product('TJ-N-2', 5, 25, 'Hitam');
        $notifA = NotifikasiStok::create(['id_barang' => $first->id, 'pesan' => 'Stok kritis A', 'tanggal' => now()->toDateString(), 'is_read' => false]);
        NotifikasiStok::create(['id_barang' => $second->id, 'pesan' => 'Stok kritis B', 'tanggal' => now()->toDateString(), 'is_read' => false]);

        $warehouse = $this->warehouse();

        $this->actingAs($warehouse)->put(route('stock.notifications.read', $notifA))->assertSessionHas('success');
        $this->assertTrue($notifA->fresh()->is_read);
        $this->assertSame(1, NotifikasiStok::where('is_read', false)->count());

        $this->actingAs($warehouse)->post(route('stock.notifications.read-all'))->assertSessionHas('success');
        $this->assertSame(0, NotifikasiStok::where('is_read', false)->count());
    }

    public function test_initial_stock_from_master_product_is_not_counted_as_production(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.master-products.store'), [
            'kode_barang' => 'TJ-AWAL',
            'kategori' => 'Tali Jepit',
            'jenis' => 'Pria Dewasa',
            'warna' => 'Putih',
            'stok_minimum' => 10,
            'stok_saat_ini' => 60,
        ])->assertSessionHasNoErrors();

        $product = BarangPvc::where('kode_barang', 'TJ-AWAL')->firstOrFail();
        $this->assertSame(60, $product->stok_saat_ini);
        $this->assertDatabaseHas('barang_masuk', [
            'id_barang' => $product->id,
            'jumlah' => 60,
            'jenis_transaksi' => BarangMasuk::JENIS_STOK_AWAL,
        ]);
        $this->assertSame(0, BarangMasuk::produksi()->where('id_barang', $product->id)->count());
    }
}
