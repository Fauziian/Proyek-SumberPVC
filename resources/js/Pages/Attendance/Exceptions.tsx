import { Head, Link, router, useForm } from "@inertiajs/react";
import Pagination from "@/Components/Pagination";
import SumberPvcLayout from "@/Layouts/SumberPvcLayout";

export const typeLabel = { izin: "Izin", sakit: "Sakit", tanpa_keterangan: "Tanpa Keterangan" };
export const statusLabel = { menunggu: "Menunggu Verifikasi", terverifikasi: "Terverifikasi", ditolak: "Ditolak", dibatalkan: "Dibatalkan" };
export type RecordItem = {
  id: number; jenis: keyof typeof typeLabel; status: keyof typeof statusLabel; mulai: string; selesai: string;
  karyawan: { id: number; nama: string };
};
type Rules = { jatah_izin: number; sakit_wajib_bukti: number; sakit_perlu_tinjau: number; hari_kerja: number[] };
type Props = {
  bulan: string; hari_ini: string; tanggal_awal: string; karyawan_awal: number | null;
  aturan: Rules; karyawan: { id: number; nama: string }[];
  items: { data: RecordItem[]; links: { url: string | null; label: string; active: boolean }[]; last_page: number };
  rekap: { id: number; nama: string; hadir: number; izin: number; sakit: number; tanpa_keterangan: number }[];
};
const inputStyle = "mt-1 block w-full rounded-lg border-slate-200 text-sm font-normal";
const section = "space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-6";
const weekdays = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];

export default function Exceptions(props: Props) {
  const { bulan, items, rekap, aturan, karyawan, hari_ini } = props;
  const form = useForm({
    id_karyawan: String(props.karyawan_awal ?? ""), jenis: "izin", mulai: props.tanggal_awal,
    selesai: props.tanggal_awal, alasan: "", bukti: null as File | null,
  });
  const rules = useForm(aturan);
  const direct = form.data.jenis === "tanpa_keterangan";
  const sick = form.data.jenis === "sakit";
  const lastDate = form.data.jenis === "izin" ? undefined : hari_ini;

  return <SumberPvcLayout><Head title="Izin dan Sakit" />
    <Link href={route("attendance.index")} className="text-xs font-semibold text-blue-700">← Absensi harian</Link>
    <div><h1 className="text-xl font-bold text-slate-800">Izin, Sakit, dan Tanpa Keterangan</h1>
      <p className="mt-1 text-sm text-slate-600">Catat Izin atau Sakit untuk diverifikasi. Tanpa Keterangan langsung masuk rekap setelah dicatat.</p>
    </div>
    <section id="catat" className={section}>
      <h2 className="text-sm font-bold">Catat keterangan karyawan</h2>
      <form className="space-y-4" onSubmit={event => {
        event.preventDefault();
        form.post(route("attendance.exceptions.store"), { forceFormData: true });
      }}>
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-xs font-semibold">
          <label>Karyawan<select required value={form.data.id_karyawan} onChange={event => form.setData("id_karyawan", event.target.value)} className={inputStyle}>
            <option value="">Pilih karyawan</option>{karyawan.map(person => <option key={person.id} value={person.id}>{person.nama}</option>)}
          </select></label>
          <label>Jenis keterangan<select value={form.data.jenis} onChange={event => form.setData({ ...form.data, jenis: event.target.value, bukti: null })} className={inputStyle}>
            {Object.entries(typeLabel).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
          </select></label>
          <label>Tanggal mulai<input required type="date" max={lastDate} value={form.data.mulai} onChange={event => {
            const date = event.target.value;
            form.setData({ ...form.data, mulai: date, selesai: form.data.selesai < date ? date : form.data.selesai });
          }} className={inputStyle} /></label>
          <label>Tanggal selesai<input required type="date" min={form.data.mulai} max={lastDate} value={form.data.selesai}
            onChange={event => form.setData("selesai", event.target.value)} className={inputStyle} /></label>
        </div>
        <div className="grid gap-3 sm:grid-cols-2 text-xs font-semibold">
          <label>{form.data.jenis === "izin" ? "Alasan izin" : "Catatan (opsional)"}
            <textarea rows={2} required={form.data.jenis === "izin"} maxLength={500} value={form.data.alasan}
              placeholder={sick ? "Hindari menulis diagnosis medis." : "Tulis keterangan singkat"}
              onChange={event => form.setData("alasan", event.target.value)} className={inputStyle} />
          </label>
          {sick && <label>Surat keterangan (opsional saat mencatat)
            <input type="file" accept="image/jpeg,image/png,application/pdf" className="mt-2 block max-w-full text-xs font-normal"
              onChange={event => form.setData("bukti", event.target.files?.[0] ?? null)} />
            <span className="mt-2 block font-normal text-slate-500">JPG, PNG, atau PDF hingga 5 MB. Hanya HR yang dapat mengunduh.</span>
          </label>}
        </div>
        {Object.entries(form.errors).map(([key, error]) => <p key={key} className="text-xs text-rose-700">{error}</p>)}
        {direct && <p className="text-xs text-slate-600">Simpan setelah HR memastikan karyawan tidak hadir dan belum memberikan keterangan.</p>}
        <button disabled={form.processing} className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">{direct ? "Catat Tanpa Keterangan" : "Simpan untuk verifikasi"}</button>
      </form>
    </section>
    <section className={section}>
      <div className="flex flex-wrap items-end justify-between gap-3">
        <h2 className="text-sm font-bold">Daftar verifikasi dan rekap bulanan</h2>
        <label className="text-xs font-semibold">Bulan
          <input type="month" value={bulan} className={inputStyle} onChange={event => {
            if (event.target.value) router.get(route("attendance.exceptions.index"), { bulan: event.target.value });
          }} />
        </label>
      </div>
      <div className="overflow-x-auto"><table className="w-full whitespace-nowrap text-left text-xs">
        <thead className="bg-slate-50"><tr>{["Karyawan", "Jenis", "Rentang tanggal", "Status", "Aksi"].map(label => <th className="p-3" key={label}>{label}</th>)}</tr></thead>
        <tbody className="divide-y">{items.data.map(item => <tr key={item.id}>
          <td className="p-3">{item.karyawan.nama}</td><td className="p-3">{typeLabel[item.jenis]}</td>
          <td className="p-3">{item.mulai} s.d. {item.selesai}</td><td className="p-3">{statusLabel[item.status]}</td>
          <td className="p-3"><Link className="font-semibold text-blue-700" href={route("attendance.exceptions.show", item.id)}>
            {item.status === "menunggu" ? "Periksa dan verifikasi" : "Lihat riwayat"}</Link></td>
        </tr>)}
        {!items.data.length && <tr><td colSpan={5} className="p-4 text-slate-500">Belum ada catatan izin, sakit, atau tanpa keterangan.</td></tr>}</tbody>
      </table></div>
      {items.last_page > 1 && <Pagination links={items.links} />}
      <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
        <p className="text-xs text-slate-600">Rekap menghitung hari hadir dan hari ketidakhadiran yang sudah diverifikasi.</p>
        <a className="rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700"
          href={route("reports.attendance.pdf", { bulan })}>Unduh PDF Rekap Absensi</a>
      </div>
      <div className="max-h-80 overflow-auto"><table className="w-full text-left text-xs">
        <thead className="sticky top-0 bg-slate-50"><tr>{["Karyawan", "Hadir", "Izin", "Sakit", "Tanpa Keterangan"].map(label => <th className="p-3" key={label}>{label}</th>)}</tr></thead>
        <tbody className="divide-y">{rekap.map(row => <tr key={row.id}><td className="p-3">{row.nama}</td>
          {[row.hadir, row.izin, row.sakit, row.tanpa_keterangan].map((count, index) => <td className="p-3" key={index}>{count}</td>)}</tr>)}</tbody>
      </table></div>
    </section>
    <details className={section} open={Object.keys(rules.errors).length ? true : undefined}>
      <summary className="cursor-pointer text-sm font-bold">Aturan izin dan sakit</summary>
      <form className="space-y-3" onSubmit={event => { event.preventDefault(); rules.put(route("attendance.exceptions.rules"), { preserveScroll: true }); }}>
        <div className="grid gap-3 sm:grid-cols-3">
          {([
            ["jatah_izin", "Jatah izin pribadi (hari per bulan)"], ["sakit_wajib_bukti", "Bukti sakit setelah (hari kerja berturut-turut)"],
            ["sakit_perlu_tinjau", "Tandai sakit setelah (kejadian per bulan)"],
          ] as const).map(([key, label]) => <label key={key} className="text-xs font-semibold">{label}<input type="number" required min={key === "jatah_izin" ? 0 : 1} max={31}
            className={inputStyle} value={rules.data[key]} onChange={event => rules.setData(key, Number(event.target.value))} /></label>)}
        </div>
        <fieldset><legend className="text-xs font-semibold">Hari kerja yang dihitung</legend><div className="mt-2 flex flex-wrap gap-3">
          {weekdays.map((day, index) => <label className="flex items-center gap-1 text-xs" key={day}>
            <input type="checkbox" checked={rules.data.hari_kerja.includes(index + 1)} onChange={event => {
              const next = index + 1;
              rules.setData("hari_kerja", event.target.checked ? [...rules.data.hari_kerja, next] : rules.data.hari_kerja.filter(value => value !== next));
            }} />{day}</label>)}</div></fieldset>
        <p className="text-xs text-slate-600">Perubahan hari kerja berlaku saat membuat catatan baru. Daftar hari pada catatan yang ada tetap tersimpan.</p>
        {Object.entries(rules.errors).map(([key, error]) => <p key={key} className="text-xs text-rose-700">{error}</p>)}
        <button type="submit" disabled={rules.processing} className="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white">Simpan aturan</button>
      </form>
    </details>
  </SumberPvcLayout>;
}
