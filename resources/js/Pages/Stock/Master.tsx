import React, { useState } from "react";
import { Head, router, useForm } from "@inertiajs/react";
import { Edit2, Package, Plus, Search, Trash2, X } from "lucide-react";
import SumberPvcLayout from "@/Layouts/SumberPvcLayout";
import Pagination from "@/Components/Pagination";
import { variantSize } from "@/Components/ProductVariantFields";

type Item = { id: number; kode_barang: string; nama_barang: string; kategori: "Tali Jepit" | "Outsole" | "Boloni Gunung"; jenis: string | null; warna: string | null; kode_model: string | null; ukuran: number | null; ukuran_akhir: number | null; merek_logo: string | null; stok_minimum: number; stok_saat_ini: number; keterangan: string | null };
type Props = { items: { data: Item[]; links: any[]; total: number; current_page: number; last_page: number }; filters: { search?: string | null; arsip?: boolean } };
const blank = { kode_barang: "", kategori: "Tali Jepit" as Item["kategori"], jenis: "", warna: "", kode_model: "", ukuran: "", merek_logo: "", stok_minimum: 2, stok_saat_ini: 0 };

export default function Master({ items, filters }: Props) {
  const [search, setSearch] = useState(filters.search || "");
  const [open, setOpen] = useState(false);
  const [editing, setEditing] = useState<Item | null>(null);
  const { data, setData, post, put, delete: destroy, reset, processing, errors } = useForm(blank);
  const isOutsole = data.kategori === "Outsole", isBoloni = data.kategori === "Boloni Gunung";
  const requireOutsoleDetails = isOutsole && (!editing || editing.kategori !== "Outsole" || !!(editing.ukuran || data.kode_model || data.ukuran || data.merek_logo));
  const openCreate = () => { setEditing(null); reset(); setOpen(true); };
  const openEdit = (item: Item) => {
    setEditing(item);
    setData({ kode_barang: item.kode_barang, kategori: item.kategori, jenis: item.jenis || "", warna: item.warna || "", kode_model: item.kode_model || "", ukuran: item.ukuran?.toString() || "", merek_logo: item.merek_logo || "", stok_minimum: item.stok_minimum, stok_saat_ini: 0 });
    setOpen(true);
  };
  const submit = (event: React.FormEvent) => {
    event.preventDefault();
    const done = () => { setOpen(false); reset(); };
    editing ? put(route("admin.master-products.update", editing.id), { onSuccess: done }) : post(route("admin.master-products.store"), { onSuccess: done });
  };
  const changeCategory = (kategori: Item["kategori"]) => setData({
    ...data, kategori,
    jenis: kategori === "Boloni Gunung" ? "" : data.jenis,
    kode_model: kategori === "Boloni Gunung" ? "" : data.kode_model,
  });

  return <SumberPvcLayout><Head title="Master Produk" />
    <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><h1 className="flex items-center gap-2 text-xl font-bold text-slate-800"><Package size={21} className="text-blue-600" />Master Produk</h1><p className="mt-1 text-xs text-slate-400">Atur kode, model, warna, ukuran, dan batas stok setiap varian dalam kodi.</p></div><button onClick={openCreate} className="inline-flex items-center gap-2 self-start rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white"><Plus size={14} />Tambah Master Produk</button></div>
    <button type="button" onClick={() => router.get(route("admin.master-products"), { search, arsip: filters.arsip ? 0 : 1 }, { preserveState: true })} className="self-start rounded-lg border bg-white px-4 py-2 text-xs font-semibold">
      {filters.arsip ? "Lihat katalog aktif" : "Lihat arsip produk lama"}
    </button>
    {filters.arsip && <p className="text-xs text-slate-600">Arsip produk sebelum standardisasi ukuran 35–43. Saldo pada arsip bukan stok siap kirim.</p>}
    <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><form onSubmit={event => { event.preventDefault(); router.get(route("admin.master-products"), { search, arsip: filters.arsip ? 1 : 0 }, { preserveState: true }); }} className="relative max-w-sm"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" /><input value={search} onChange={event => setSearch(event.target.value)} placeholder="Cari kategori, jenis, atau warna..." className="w-full rounded-lg border-slate-200 py-2 pl-9 text-xs" /></form></div>
    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div className="overflow-x-auto"><table className="w-full text-left text-xs"><thead className="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-400"><tr><th className="p-4">Kode</th><th className="p-4">Kategori</th><th className="p-4">Produk</th><th className="p-4">Warna</th><th className="p-4">Ukuran</th><th className="p-4">Stok Minimum</th><th className="p-4">Stok Awal/Saat Ini</th><th className="p-4 text-right">Aksi</th></tr></thead><tbody className="divide-y divide-slate-100">{items.data.map(item => <tr key={item.id}><td className="p-4 font-mono font-bold text-slate-600">{item.kode_barang}</td><td className="p-4">{item.kategori}</td><td className="p-4 font-semibold">{item.nama_barang}<p className="text-[10px] font-normal text-slate-500">{[item.kode_model, item.merek_logo && "Logo " + item.merek_logo].filter(Boolean).join(" · ")}</p></td><td className="p-4">{item.warna || "—"}</td><td className="p-4">{variantSize(item) ?? "—"}</td><td className="p-4">{item.stok_minimum} kodi</td><td className="p-4 font-bold text-blue-700">{item.stok_saat_ini} kodi</td><td className="p-4 text-right">{filters.arsip ? "Arsip" : <><button onClick={() => openEdit(item)} className="p-1.5 text-blue-600"><Edit2 size={14} /></button><button onClick={() => confirm(`Hapus ${item.nama_barang}?`) && destroy(route("admin.master-products.destroy", item.id))} className="p-1.5 text-red-500"><Trash2 size={14} /></button></>}</td></tr>)}{items.data.length === 0 && <tr><td colSpan={8} className="p-8 text-center text-slate-400">Belum ada master produk.</td></tr>}</tbody></table></div>
      {items.last_page > 1 && (
        <div className="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-4 py-3">
          <span className="text-[11px] text-slate-400">
            Halaman {items.current_page} dari {items.last_page} · {items.total} master produk
          </span>
          <Pagination links={items.links} searchParams={{ search, arsip: filters.arsip ? "1" : "0" }} />
        </div>
      )}
    </div>
    {open && <div className="fixed inset-0 z-50 flex items-center justify-center p-4"><div className="absolute inset-0 bg-slate-900/40" onClick={() => setOpen(false)} /><form onSubmit={submit} className="relative max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"><div className="flex items-center justify-between"><h2 className="text-sm font-bold">{editing ? "Ubah Master Produk" : "Tambah Master Produk"}</h2><button type="button" onClick={() => setOpen(false)}><X size={18} /></button></div><div className="grid gap-3 sm:grid-cols-2"><Field label="Kode barang" value={data.kode_barang} onChange={value => setData("kode_barang", value)} /><label className="text-[10px] font-bold uppercase text-slate-400">Kategori<select value={data.kategori} onChange={event => changeCategory(event.target.value as Item["kategori"])} className="mt-1 block w-full rounded-lg border-slate-200 py-2 text-xs"><option>Tali Jepit</option><option>Outsole</option><option>Boloni Gunung</option></select></label>{!isBoloni && <Field label={isOutsole ? "Nama model outsole" : "Jenis tali jepit"} value={data.jenis} onChange={value => setData("jenis", value)} />} <Field label="Warna" required={!isOutsole || requireOutsoleDetails} value={data.warna} onChange={value => setData("warna", value)} />
      {!isBoloni && <>
        <Field label="Kode model" required={requireOutsoleDetails} value={data.kode_model} onChange={value => setData("kode_model", value)} />
      </>}
      <label className="text-[10px] font-bold uppercase text-slate-400">Ukuran
        <select required value={data.ukuran} onChange={event => setData("ukuran", event.target.value)} className="mt-1 block w-full rounded-lg border-slate-200 py-2 text-xs">
          <option value="">Pilih ukuran</option>
          {Array.from({ length: 9 }, (_, index) => index + 35).map(size => <option key={size} value={size}>{size}</option>)}
        </select>
      </label>
      <Field label="Merek logo (opsional)" required={false} value={data.merek_logo} onChange={value => setData("merek_logo", value)} /><Field label="Stok minimum (kodi)" type="number" value={data.stok_minimum} onChange={value => setData("stok_minimum", Number(value))} />{!editing && <p className="text-xs text-slate-600">Ajukan barang masuk untuk mengisi stok awal.</p>}</div><p className="rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-slate-500">Kode barang harus unik untuk setiap kombinasi warna, ukuran, dan logo.</p>{Object.values(errors).map(error => <p key={error} className="text-xs text-red-600">{error}</p>)}<div className="flex justify-end gap-2"><button type="button" onClick={() => setOpen(false)} className="rounded-lg border px-4 py-2 text-xs font-bold">Batal</button><button disabled={processing} className="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white">Simpan</button></div></form></div>}
  </SumberPvcLayout>;
}
function Field({ label, value, onChange, type = "text", required = true }: { label: string; value: string | number; onChange: (value: string) => void; type?: string; required?: boolean }) { return <label className="text-[10px] font-bold uppercase text-slate-400">{label}<input required={required} type={type} value={value} onChange={event => onChange(event.target.value)} className="mt-1 block w-full rounded-lg border-slate-200 py-2 text-xs font-semibold normal-case text-slate-700" /></label>; }
