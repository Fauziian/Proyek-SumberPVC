import React, { useState } from "react";
import { Head, router, useForm, usePage } from "@inertiajs/react";
import { Package, Search } from "lucide-react";
import SumberPvcLayout from "@/Layouts/SumberPvcLayout";
import StockEvidenceFields, { usePreviousStockRequest } from "@/Components/StockEvidenceFields";
import Pagination from "@/Components/Pagination";
import { variantDetail, StockProduct } from "@/Components/ProductVariantFields";

type Product = StockProduct & {
  satuan: string;
  stok_saat_ini: number; stok_minimum: number; status_stok: "aman" | "menipis" | "kritis" | "kosong";
};

type Props = {
  items: { data: Product[]; links: Array<{ url: string | null; label: string; active: boolean }>; current_page: number; last_page: number; total: number };
  filters: { search?: string; status?: string; kategori?: string; jenis?: string; ukuran?: string };
  jenis_tali_jepit: string[];
  ukuran_list: number[];
  adjustments: { data: Adjustment[]; links: Props["items"]["links"]; last_page: number };
};

type Adjustment = {
  id: number; tanggal: string; saldo_sebelum: number; saldo_fisik: number; jumlah: number; alasan: string;
  barang_pvc: { kode_barang: string; nama_barang: string };

};

const statusStyle = {
  aman: "bg-green-50 text-green-700 border-green-200",
  menipis: "bg-amber-50 text-amber-700 border-amber-200",
  kritis: "bg-orange-50 text-orange-700 border-orange-200",
  kosong: "bg-red-50 text-red-700 border-red-200",
};

export default function Available({ items, filters, jenis_tali_jepit, ukuran_list, adjustments }: Props) {
  const [search, setSearch] = useState(filters.search ?? "");
  const [status, setStatus] = useState(filters.status ?? "");
  const [kategori, setKategori] = useState(filters.kategori ?? "");
  const [jenis, setJenis] = useState(filters.jenis ?? "");
  const [ukuran, setUkuran] = useState(filters.ukuran ?? "");
  const [selected, setSelected] = useState<Product | null>(null);
  const previous = usePreviousStockRequest();
  const { auth } = usePage().props;
  const canAdjust = auth.user.role === "warehouse";
  const adjustment = useForm({
    id_barang: 0, saldo_tercatat: 0, saldo_fisik: "", alasan: "", sebab: "pencatatan",
    foto: null as File | null, pengajuan_asal_id: previous,
  });
  const applyFilter = (nextStatus = status, nextKategori = kategori, nextJenis = jenis, nextUkuran = ukuran) =>
    router.get(route("stock.available"), { search, status: nextStatus, kategori: nextKategori, jenis: nextJenis, ukuran: nextUkuran }, { preserveState: true, preserveScroll: true });

  function openAdjustment(item: Product) {
    adjustment.clearErrors();
    adjustment.setData({ id_barang: item.id, saldo_tercatat: item.stok_saat_ini, saldo_fisik: "", alasan: "", sebab: "pencatatan", foto: null, pengajuan_asal_id: previous });
    setSelected(item);
  }

  const statusLabel = { aman: "Tersedia", menipis: "Menipis", kritis: "Kritis", kosong: "Habis" };

  return <SumberPvcLayout>
    <Head title="Stok Barang Tersedia" />
    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <div className="flex items-center gap-2"><Package size={22} className="text-blue-600" /><h1 className="text-xl font-bold text-slate-800">Stok Barang Tersedia</h1></div>
        <p className="mt-1 text-xs text-slate-400">Lihat seluruh stok barang jadi di gudang dalam satuan kodi.</p>
      </div>
      <div className="rounded-xl bg-blue-600 px-4 py-3 text-white shadow-sm"><p className="text-[10px] font-bold uppercase tracking-wider text-blue-100">Total varian produk</p><p className="text-xl font-black">{items.total}</p></div>
    </div>

    <div className="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
      <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <form onSubmit={event => { event.preventDefault(); applyFilter(); }} className="relative w-full md:max-w-sm">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input value={search} onChange={event => setSearch(event.target.value)} placeholder="Cari produk, warna, atau kode..." className="w-full rounded-lg border-slate-200 py-2 pl-9 pr-3 text-xs" />
        </form>
        <div className="flex flex-col gap-2 sm:flex-row">
          <select value={kategori} onChange={event => { const nextKategori = event.target.value; const nextJenis = nextKategori === "Tali Jepit" ? jenis : ""; setKategori(nextKategori); setJenis(nextJenis); applyFilter(status, nextKategori, nextJenis); }} className="rounded-lg border-slate-200 py-2 text-xs sm:w-48">
            <option value="">Semua kategori</option><option value="Tali Jepit">Tali Jepit</option><option value="Boloni Gunung">Boloni Gunung</option><option value="Outsole">Outsole</option>
          </select>
          <select aria-label="Ukuran" value={ukuran} onChange={event => { setUkuran(event.target.value); applyFilter(status, kategori, jenis, event.target.value); }} className="rounded-lg border-slate-200 py-2 text-xs">
            <option value="">Semua ukuran</option>{ukuran_list.map(size => <option key={size} value={size}>{size}</option>)}
          </select>
          <select value={status} onChange={event => { setStatus(event.target.value); applyFilter(event.target.value); }} className="rounded-lg border-slate-200 py-2 text-xs sm:w-48">
          <option value="">Semua status stok</option><option value="aman">Tersedia</option><option value="menipis">Stok menipis</option><option value="kritis">Stok kritis</option><option value="kosong">Habis</option>
          </select>
        </div>
      </div>
      {kategori === "Tali Jepit" && <label className="flex flex-col gap-1 border-t border-slate-100 pt-3 text-[10px] font-bold uppercase tracking-wide text-slate-400 sm:w-56">
        Jenis Tali Jepit
        <select value={jenis} onChange={event => { setJenis(event.target.value); applyFilter(status, kategori, event.target.value); }} className="rounded-lg border-slate-200 py-2 text-xs font-semibold normal-case text-slate-700">
          <option value="">Semua jenis jepit</option>{jenis_tali_jepit.map(item => <option key={item} value={item}>{item}</option>)}
        </select>
      </label>}
    </div>

    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div className="overflow-x-auto"><table className="w-full text-left text-xs"><thead className="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-400"><tr><th className="px-5 py-4">Kode</th><th className="px-5 py-4">Kategori</th><th className="px-5 py-4">Produk</th><th className="px-5 py-4">Stok minimum</th><th className="px-5 py-4">Stok tersedia</th><th className="px-5 py-4">Status</th>{canAdjust && <th className="px-5 py-4">Aksi</th>}</tr></thead><tbody className="divide-y divide-slate-100">
        {items.data.length === 0 ? <tr><td colSpan={canAdjust ? 7 : 6} className="px-5 py-10 text-center text-slate-400">Produk tidak ditemukan.</td></tr> : items.data.map(item => <tr key={item.id} className="hover:bg-slate-50/60"><td className="px-5 py-4 font-mono font-bold text-slate-600">{item.kode_barang}</td><td className="px-5 py-4 text-slate-500">{item.kategori}</td><td className="px-5 py-4"><p className="font-bold text-slate-800">{item.nama_barang}</p><p className="mt-0.5 text-[10px] text-slate-500">{variantDetail(item)}</p></td><td className="px-5 py-4 text-slate-500">{item.stok_minimum} {item.satuan}</td><td className="px-5 py-4 text-base font-black text-slate-800">{item.stok_saat_ini} <span className="text-[10px] font-bold text-slate-400">{item.satuan}</span></td><td className="px-5 py-4"><span className={`inline-flex rounded-full border px-2 py-1 text-[10px] font-bold uppercase ${statusStyle[item.status_stok]}`}>{statusLabel[item.status_stok]}</span></td>{canAdjust && <td className="px-5 py-4"><button type="button" className="whitespace-nowrap font-semibold text-blue-700" onClick={() => openAdjustment(item)}>Ajukan koreksi</button></td>}</tr>)}
      </tbody></table></div>
      {items.last_page > 1 && (
        <div className="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-5 py-3">
          <span className="text-[11px] text-slate-400">Halaman {items.current_page} dari {items.last_page}</span>
          <Pagination links={items.links} />
        </div>
      )}
    </div>
    <section className="rounded-2xl border border-slate-200 bg-white p-4">
      <h2 className="mb-3 text-sm font-bold text-slate-800">Riwayat penyesuaian stok</h2>
      {adjustments.data.length === 0 ? <p className="text-xs text-slate-500">Belum ada penyesuaian.</p> :
        <div className="overflow-x-auto"><table className="w-full text-left text-xs">
          <thead className="bg-slate-50"><tr>{["Tanggal", "Varian", "Sebelum", "Fisik", "Koreksi", "Alasan"].map(label => <th className="p-3" key={label}>{label}</th>)}</tr></thead>
          <tbody className="divide-y">{adjustments.data.map(row => <tr key={row.id}>
            <td className="whitespace-nowrap p-3">{row.tanggal}</td>
            <td className="p-3">{row.barang_pvc.kode_barang} · {row.barang_pvc.nama_barang}</td>
            <td className="whitespace-nowrap p-3">{row.saldo_sebelum} kodi</td>
            <td className="whitespace-nowrap p-3">{row.saldo_fisik} kodi</td>
            <td className="whitespace-nowrap p-3">{row.jumlah > 0 ? "+" : ""}{row.jumlah} kodi</td>
            <td className="p-3">{row.alasan}</td>
          </tr>)}</tbody>
        </table></div>}
      {adjustments.last_page > 1 && <div className="mt-3 flex justify-end"><Pagination links={adjustments.links} /></div>}
    </section>

    {selected && <div className="fixed inset-0 z-50 grid place-items-center bg-slate-900/40 p-4">
      <form role="dialog" aria-modal="true" aria-labelledby="adjust-heading" className="max-h-[90vh] w-full max-w-xl space-y-4 overflow-y-auto rounded-xl bg-white p-5 shadow-xl"
        onSubmit={event => {
          event.preventDefault();
          adjustment.post(route("stock.adjustments.store"), { forceFormData: true, preserveScroll: true, onSuccess: () => setSelected(null) });
        }}>
        <h2 id="adjust-heading" className="font-bold">Ajukan koreksi stok</h2>
        <p className="text-xs text-slate-600">{selected.kode_barang} · {selected.nama_barang}<br />Tercatat {selected.stok_saat_ini} kodi</p>
        <label className="block text-xs font-semibold">Saldo fisik (kodi)
          <input required type="number" min={0} value={adjustment.data.saldo_fisik} onChange={event => adjustment.setData("saldo_fisik", event.target.value)} className="mt-1 block w-full rounded-lg border-slate-200 text-xs" />
        </label>
        <label className="block text-xs font-semibold">Penyebab
          <select value={adjustment.data.sebab} onChange={event => adjustment.setData("sebab", event.target.value)} className="mt-1 block w-full rounded-lg border-slate-200 text-xs">
            <option value="pencatatan">Kesalahan pencatatan</option><option value="hilang">Barang hilang</option><option value="rusak">Penghapusan barang rusak</option>
          </select>
        </label>
        <label className="block text-xs font-semibold">Alasan
          <textarea required maxLength={500} value={adjustment.data.alasan} onChange={event => adjustment.setData("alasan", event.target.value)} className="mt-1 block w-full rounded-lg border-slate-200 text-xs" />
        </label>
        <StockEvidenceFields previous={adjustment.data.pengajuan_asal_id}
          onPrevious={value => adjustment.setData("pengajuan_asal_id", value)} onPhoto={file => adjustment.setData("foto", file)} />
        {Object.values(adjustment.errors).map(message => <p key={message} className="text-xs text-red-700">{message}</p>)}
        <div className="flex justify-end gap-2 text-xs font-semibold">
          <button type="button" disabled={adjustment.processing} onClick={() => setSelected(null)} className="rounded-lg border px-3 py-2">Batal</button>
          <button disabled={adjustment.processing} className="rounded-lg bg-blue-600 px-3 py-2 text-white">Kirim pengajuan</button>
        </div>
      </form>
    </div>}
  </SumberPvcLayout>;
}
