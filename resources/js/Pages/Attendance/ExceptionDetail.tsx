import { Head, Link, useForm } from "@inertiajs/react";
import SumberPvcLayout from "@/Layouts/SumberPvcLayout";
import { RecordItem, statusLabel, typeLabel } from "./Exceptions";

type Props = {
  item: RecordItem & {
    alasan: string | null; dicatat_oleh: string; diputuskan_oleh: string | null; diputuskan_pada: string | null;
    catatan_keputusan: string | null; dibatalkan_oleh: string | null; dibatalkan_pada: string | null; alasan_batal: string | null;
  };
  hari: string[]; ada_bukti: boolean;
  indikator: {
    izin: { bulan: string; terpakai: number; sisa: number; diajukan: number }[];
    sakit: { bulan: string; kejadian: number }[];
    melewati_jatah: boolean; wajib_bukti: boolean; perlu_tinjau: boolean;
  };
};
const timeLabel = (date: string) => new Intl.DateTimeFormat("id-ID", { dateStyle: "long", timeStyle: "short", timeZone: "Asia/Jakarta" })
  .format(new Date(date)) + " WIB";

export default function ExceptionDetail({ item, hari, ada_bukti, indikator }: Props) {
  const pending = item.status === "menunggu";
  const form = useForm({ keputusan: pending ? "setujui" : "batal", catatan: "", bukti: null as File | null });
  const approving = form.data.keputusan === "setujui";
  const canReview = pending || item.status === "terverifikasi";
  return <SumberPvcLayout><Head title="Verifikasi ketidakhadiran" />
    <Link href={route("attendance.exceptions.index", { bulan: item.mulai.slice(0, 7) })} className="text-xs font-semibold text-blue-700">
      ← Daftar izin dan sakit
    </Link>
    <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
      <div className="flex flex-wrap justify-between gap-3"><div><h1 className="text-xl font-bold">{typeLabel[item.jenis]} · {item.karyawan.nama}</h1>
        <p className="mt-1 text-sm text-slate-600">{item.mulai} s.d. {item.selesai} · {hari.length} hari kerja</p></div>
        <span className="self-start rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold">{statusLabel[item.status]}</span></div>
      <p className="text-xs text-slate-600">Hari yang dihitung: {hari.join(", ")}</p>
      {item.alasan && <p className="whitespace-pre-wrap text-sm">{item.alasan}</p>}
      <div className="space-y-1 text-xs text-slate-700">
        <p>Dicatat HR: {item.dicatat_oleh}</p>
        {item.diputuskan_oleh && <p>Keputusan HR: {item.diputuskan_oleh}{item.diputuskan_pada && " · " + timeLabel(item.diputuskan_pada)}.</p>}
        {item.catatan_keputusan && <p>Catatan keputusan: {item.catatan_keputusan}</p>}
        {item.dibatalkan_oleh && <p>Dibatalkan oleh {item.dibatalkan_oleh}{item.dibatalkan_pada && " · " + timeLabel(item.dibatalkan_pada)}. Alasan: {item.alasan_batal}</p>}
      </div>
      {ada_bukti && <a className="inline-block rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700"
        href={route("attendance.exceptions.proof", item.id)}>Unduh bukti pendukung</a>}
      {pending && <div className="space-y-2 text-xs">
        {indikator.izin.map(month => <p key={month.bulan}>Periode {month.bulan} · Terpakai {month.terpakai} hari · Sisa {month.sisa} hari · Diajukan {month.diajukan} hari.</p>)}
        {indikator.sakit.map(month => <p key={month.bulan}>Periode {month.bulan} · {month.kejadian} kejadian sakit, termasuk catatan ini.</p>)}
        {indikator.melewati_jatah && <p className="font-semibold text-amber-800">Jatah terlampaui. Persetujuan memerlukan alasan pengecualian.</p>}
        {indikator.wajib_bukti && !ada_bukti && <p className="font-semibold text-amber-800">Surat keterangan diperlukan sebelum verifikasi.</p>}
        {indikator.perlu_tinjau && <p className="font-semibold text-amber-800">Perlu ditinjau karena sakit berulang. HR tetap dapat memverifikasi.</p>}
      </div>}
    </section>
    {canReview && <form className="space-y-3 rounded-xl border border-slate-200 bg-white p-5" onSubmit={event => {
      event.preventDefault(); form.post(route("attendance.exceptions.review", item.id), { forceFormData: true, preserveScroll: true });
    }}>
      <h2 className="text-sm font-bold">{pending ? "Keputusan HR" : "Batalkan catatan yang telah diverifikasi"}</h2>
      {pending && <label className="block text-xs font-semibold">Keputusan
        <select value={form.data.keputusan} onChange={event => form.setData({ keputusan: event.target.value, catatan: "", bukti: null })}
          className="mt-1 block rounded-lg border-slate-200 text-sm">
          <option value="setujui">Setujui / verifikasi</option><option value="tolak">Tolak</option><option value="batal">Batalkan catatan</option>
        </select>
      </label>}
      <label className="block text-xs font-semibold">{approving && !indikator.melewati_jatah ? "Catatan (opsional)" : "Alasan keputusan"}
        <textarea rows={2} required={!approving || indikator.melewati_jatah} maxLength={500} className="mt-1 block w-full rounded-lg border-slate-200 text-sm"
          value={form.data.catatan} onChange={event => form.setData("catatan", event.target.value)} />
      </label>
      {item.jenis === "sakit" && approving && !ada_bukti && <label className="block text-xs font-semibold">Unggah surat keterangan / bukti
        <input type="file" required={indikator.wajib_bukti} accept="image/jpeg,image/png,application/pdf"
          className="mt-1 block max-w-full text-xs" onChange={event => form.setData("bukti", event.target.files?.[0] ?? null)} /></label>}
      {Object.entries(form.errors).map(([key, error]) => <p key={key} className="text-xs text-rose-700">{error}</p>)}
      <button disabled={form.processing} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">
        {approving ? "Verifikasi keterangan" : form.data.keputusan === "tolak" ? "Tolak catatan" : "Batalkan catatan"}
      </button>
    </form>}
  </SumberPvcLayout>;
}
