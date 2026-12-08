import { Head, Link, useForm, usePage } from "@inertiajs/react";
import SumberPvcLayout from "@/Layouts/SumberPvcLayout";
import { requestNumber, statusLabels, timeLabel, types, StockRequest } from "./Approvals";

type Line = { id_barang: number; tanggal: string; jumlah?: number; keterangan?: string;
  produk: { kode: string; nama: string; warna: string | null; ukuran: string | null; logo: string | null } };
type Detail = StockRequest & {
  pencatat_serah_terima: string | null; dicatat_serah_terima: string | null;
  pengajuan_asal_id: number | null; kepala_nama: string | null; pimpinan_nama: string | null;
  diperiksa_kepala: string | null; diperiksa_pimpinan: string | null; disahkan_pada: string | null; alasan_penolakan: string | null;
  data: { items: Line[]; pihak?: string; merek?: string; saldo_tercatat?: number; saldo_fisik?: number; sebab?: string; alasan?: string };
};
type Props = {
  pengajuan: Detail; stok: Record<number, number>; ada_foto_kepala: boolean; ada_foto_pimpinan: boolean; ada_foto_serah_terima: boolean; wajib_foto_pengesahan: boolean;
  boleh_memutuskan: boolean; perlu_pimpinan: boolean;
};
const reapplyRoute = { masuk: "stock.incoming", keluar: "stock.outgoing", koreksi: "stock.available" };
const reasons = { pencatatan: "Kesalahan pencatatan", hilang: "Barang hilang", rusak: "Penghapusan barang rusak" };
const linkStyle = "inline-block rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700";

export default function ApprovalDetail({ pengajuan: item, stok, ada_foto_kepala, ada_foto_pimpinan, ada_foto_serah_terima, wajib_foto_pengesahan, boleh_memutuskan, perlu_pimpinan }: Props) {
  const { auth } = usePage().props;
  const head = auth.user.role === "warehouse_head";
  const form = useForm({ keputusan: "sahkan", foto: null as File | null, alasan: "" });
  const handover = useForm({ foto: null as File | null });
  const pending = item.status === "menunggu_kepala" || item.status === "menunggu_pimpinan";
  const approveLabel = head && perlu_pimpinan ? "Teruskan ke Pimpinan"
    : item.jenis === "masuk" ? "Sahkan Barang Masuk"
    : item.jenis === "keluar" ? "Sahkan Barang Keluar" : "Sahkan Koreksi Stok";
  const correction = item.jenis === "koreksi";
  const difference = (item.data.saldo_fisik ?? 0) - (item.data.saldo_tercatat ?? 0);
  const photo = (kind: string) => route("stock.approvals.photo", [item.id, kind]);

  return <SumberPvcLayout><Head title={requestNumber(item.id)} />
    <Link href={route("stock.approvals.index")} className="text-xs font-semibold text-blue-700">← Riwayat pengajuan</Link>
    <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
      <div className="flex flex-wrap justify-between gap-3">
        <div><h1 className="text-xl font-bold text-slate-800">{requestNumber(item.id)} · {types[item.jenis]}</h1>
          <p className="mt-1 text-xs text-slate-600">Diajukan oleh {item.pengaju_nama} · {timeLabel(item.created_at)}</p></div>
        <span className="self-start rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold">{statusLabels[item.status]}</span>
      </div>
      {item.data.pihak && <p className="text-sm"><strong>{item.jenis === "masuk" ? "Asal" : "Tujuan"}:</strong> {item.data.pihak}{item.data.merek && <> · Merek {item.data.merek}</>}</p>}
      {item.pengajuan_asal_id && <p className="text-sm">Pengajuan asal: <Link className="font-semibold text-blue-700"
        href={route("stock.approvals.show", item.pengajuan_asal_id)}>{requestNumber(item.pengajuan_asal_id)}</Link></p>}
      <div className="overflow-x-auto">
        <table className="w-full text-left text-xs"><thead className="bg-slate-50"><tr>
          {["Tanggal", "Varian", "Jumlah (kodi)", "Catatan", ...(pending ? ["Saldo saat ini (kodi)"] : [])].map(label => <th className="p-3" key={label}>{label}</th>)}
        </tr></thead><tbody className="divide-y">{item.data.items.map(line => <tr key={line.id_barang}>
          <td className="p-3">{line.tanggal}</td>
          <td className="p-3"><strong>{line.produk.kode} · {line.produk.nama}</strong><br />{[line.produk.warna, line.produk.ukuran, line.produk.logo].filter(Boolean).join(" · ")}</td>
          <td className="p-3">{correction ? (difference > 0 ? "+" + difference : difference) : line.jumlah}</td>
          <td className="p-3">{line.keterangan || "—"}</td>
          {pending && <td className="p-3">{stok[line.id_barang] ?? "Tidak aktif"}</td>}
        </tr>)}</tbody></table>
      </div>
      {correction && <p className="text-xs text-slate-600">Saldo saat pengajuan {item.data.saldo_tercatat} kodi, hasil hitung {item.data.saldo_fisik} kodi.
        {" "}{reasons[item.data.sebab as keyof typeof reasons]} · {item.data.alasan}</p>}
      {pending && !boleh_memutuskan && <p className="rounded-lg bg-blue-50 p-3 text-xs text-blue-900">
        {item.status === "menunggu_kepala" ? "Tombol Sahkan dan Tolak tersedia di akun Kepala Gudang."
          : "Tombol Sahkan dan Tolak tersedia di akun Pimpinan untuk pengajuan ini."}
      </p>}
      {perlu_pimpinan && <p className="text-xs font-semibold text-amber-800">Saldo berubah setelah persetujuan Pimpinan.</p>}
      <div className="grid gap-4 sm:grid-cols-2">
        <a href={photo("bukti")} target="_blank" rel="noreferrer" className="rounded-lg border p-3 text-xs font-semibold text-blue-700">
          Foto bukti pendukung<img className="mt-2 h-36 max-w-full rounded object-contain" src={photo("bukti")} alt="Foto bukti pendukung" />
        </a>
        {ada_foto_kepala && <a href={photo("kepala")} target="_blank" rel="noreferrer" className="rounded-lg border p-3 text-xs font-semibold text-blue-700">
          Foto tanda tangan Kepala Gudang<img className="mt-2 h-36 max-w-full rounded object-contain" src={photo("kepala")} alt="Foto pengesahan Kepala Gudang" />
        </a>}
        {ada_foto_pimpinan && <a href={photo("pimpinan")} target="_blank" rel="noreferrer" className="rounded-lg border p-3 text-xs font-semibold text-blue-700">
          Foto tanda tangan Pimpinan<img className="mt-2 h-36 max-w-full rounded object-contain" src={photo("pimpinan")} alt="Foto pengesahan Pimpinan" />
        </a>}
      </div>
      {ada_foto_serah_terima && <a href={photo("serah-terima")} target="_blank" rel="noreferrer" className={linkStyle}>
        Foto bukti penerimaan bengkel
      </a>}
      <div className="space-y-1 text-xs text-slate-700">
        {item.kepala_nama && item.diperiksa_kepala && <p>Kepala Gudang: {item.kepala_nama} · {timeLabel(item.diperiksa_kepala)}</p>}
        {item.pimpinan_nama && item.diperiksa_pimpinan && <p>Pimpinan: {item.pimpinan_nama} · {timeLabel(item.diperiksa_pimpinan)}</p>}
        {item.dicatat_serah_terima && <p>Bukti penerimaan dicatat oleh {item.pencatat_serah_terima} · {timeLabel(item.dicatat_serah_terima)}</p>}
        {item.disahkan_pada && <p>Saldo diproses: {timeLabel(item.disahkan_pada)}</p>}
        {item.alasan_penolakan && <p className="font-semibold text-rose-700">Alasan penolakan: {item.alasan_penolakan}</p>}
      </div>
      <div className="flex flex-wrap gap-2">
        {boleh_memutuskan && <a className={linkStyle} href="#keputusan">Buka form pengesahan</a>}
        {pending && <a className={linkStyle} href={route("stock.approvals.pdf", [item.id, "pemeriksaan"])}>Unduh Lembar Pemeriksaan</a>}
        {item.status === "disahkan" && <a className={linkStyle} href={route("stock.approvals.pdf", [item.id, "pengesahan"])}>Unduh PDF Pengesahan</a>}
        {item.status === "ditolak" && auth.user.role === "warehouse" && <Link className={linkStyle}
          href={route(reapplyRoute[item.jenis], { ulang: item.id })}>Buat pengajuan perbaikan</Link>}
      </div>
    </section>
    {item.jenis === "keluar" && item.status === "disahkan" && !ada_foto_serah_terima && auth.user.role === "warehouse" &&
      <form className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5" onSubmit={event => {
        event.preventDefault();
        handover.post(route("stock.approvals.handover", item.id), { forceFormData: true, preserveScroll: true });
      }}>
        <h2 className="font-bold">Bukti penerimaan bengkel (opsional)</h2>
        <label className="block text-xs font-semibold">Foto bukti serah terima
          <input required className="mt-1 block text-xs" type="file" accept="image/jpeg,image/png"
            onChange={event => handover.setData("foto", event.target.files?.[0] ?? null)} />
        </label>
        {handover.errors.foto && <p className="text-xs text-red-700">{handover.errors.foto}</p>}
        <button disabled={handover.processing} className="rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white">Catat penerimaan</button>
      </form>}
    {boleh_memutuskan && <form id="keputusan" className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5" onSubmit={event => {
      event.preventDefault();
      form.post(route("stock.approvals.decide", item.id), { forceFormData: true, preserveScroll: true });
    }}>
      <h2 className="font-bold">{head ? "Keputusan Kepala Gudang" : "Keputusan Pimpinan"}</h2>
      <div className="flex flex-wrap gap-2" aria-label="Pilih keputusan">
        {["sahkan", "tolak"].map(value => <button type="button" key={value} aria-pressed={form.data.keputusan === value}
          className={linkStyle + (form.data.keputusan === value ? " ring-2 ring-blue-500" : "")}
          onClick={() => { if (form.data.keputusan !== value) { form.setData({ keputusan: value, foto: null, alasan: "" }); form.clearErrors(); } }}>
          {value === "sahkan" ? "Setujui" : "Tolak"}
        </button>)}
      </div>
      {wajib_foto_pengesahan && form.data.keputusan === "sahkan" && <label className="block text-xs font-semibold">Foto dokumen bertanda tangan (JPG/PNG, maks. 5 MB)
        <input required className="mt-1 block max-w-full text-xs" type="file" accept="image/jpeg,image/png"
          onChange={event => form.setData("foto", event.target.files?.[0] ?? null)} />
      </label>}
      {form.data.keputusan === "tolak" && <label className="block text-xs font-semibold">Alasan penolakan
        <textarea required maxLength={500} className="mt-1 block w-full rounded-lg border-slate-200 text-xs" value={form.data.alasan}
          onChange={event => form.setData("alasan", event.target.value)} />
      </label>}
      {Object.entries(form.errors).map(([field, message]) => <p key={field} className="text-xs text-red-700">{message}</p>)}
      <button disabled={form.processing} className="rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white">{form.data.keputusan === "sahkan" ? approveLabel : "Tolak Pengajuan"}</button>
    </form>}
  </SumberPvcLayout>;
}
