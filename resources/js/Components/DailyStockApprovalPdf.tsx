import { useState } from "react";

type Props = { type?: "masuk" | "keluar" };

export default function DailyStockApprovalPdf({ type }: Props) {
  const [date, setDate] = useState(() => {
    const parts = new Intl.DateTimeFormat("en-GB", { timeZone: "Asia/Jakarta", year: "numeric", month: "2-digit", day: "2-digit" })
      .formatToParts(new Date());
    return ["year", "month", "day"].map(part => parts.find(item => item.type === part)?.value).join("-");
  });
  const types = type ? [type] : ["masuk", "keluar"];
  const buttonStyle = "rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800";
  return <section className="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <div className="mr-auto"><h2 className="text-sm font-bold text-slate-800">PDF Pengesahan Harian</h2>
      <p className="mt-1 text-xs text-slate-600">Rekap barang berdasarkan tanggal disahkan, dalam WIB.</p></div>
    <label className="text-xs font-semibold text-slate-700">Tanggal pengesahan
      <input type="date" value={date} onChange={event => setDate(event.target.value)}
        className="mt-1 block rounded-lg border-slate-200 text-xs font-normal" />
    </label>
    {types.map(kind => date ?
      <a key={kind} className={buttonStyle} href={route("stock.approvals.daily-pdf", { tanggal: date, jenis: kind })}>
        Unduh PDF Barang {kind === "masuk" ? "Masuk" : "Keluar"}
      </a> : <button key={kind} type="button" disabled className={buttonStyle + " opacity-50"}>
        Unduh PDF Barang {kind === "masuk" ? "Masuk" : "Keluar"}
      </button>)}
  </section>;
}
