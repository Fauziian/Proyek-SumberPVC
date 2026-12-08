import { Head, Link, router, usePage } from "@inertiajs/react";
import DailyStockApprovalPdf from "@/Components/DailyStockApprovalPdf";
import Pagination from "@/Components/Pagination";
import SumberPvcLayout from "@/Layouts/SumberPvcLayout";

export const statusLabels = {
  menunggu_kepala: "Menunggu Kepala Gudang",
  menunggu_pimpinan: "Menunggu Pimpinan",
  disahkan: "Disahkan",
  ditolak: "Ditolak",
};
export const types = { masuk: "Barang masuk", keluar: "Barang keluar", koreksi: "Koreksi stok" };
export type Status = keyof typeof statusLabels;
export type StockRequest = {
  id: number; jenis: keyof typeof types; status: Status; pengaju_nama: string; created_at: string;
};
export function requestNumber(id: number) { return "MS-" + String(id).padStart(6, "0"); }
export function timeLabel(value: string) {
  return new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Jakarta" }).format(new Date(value)) + " WIB";
}

type Props = {
  items: { data: StockRequest[]; links: { url: string | null; label: string; active: boolean }[]; last_page: number };
  status: Status | "";
};

export default function Approvals({ items, status }: Props) {
  const role = usePage().props.auth.user.role;
  const actionLabel = (status: Status) => {
    if (status === "disahkan") return "Lihat bukti";
    if ((role === "warehouse_head" && status === "menunggu_kepala") ||
        (role === "leadership" && status === "menunggu_pimpinan")) return "Periksa pengajuan";
    return "Lihat rincian";
  };
  return <SumberPvcLayout>
    <Head title="Pengesahan Stok" />
    <div className="flex flex-wrap items-end justify-between gap-3">
      <div><h1 className="text-xl font-bold text-slate-800">Pengesahan Mutasi Stok</h1>
        <p className="mt-1 text-xs text-slate-600">Lacak pengajuan barang masuk, barang keluar, dan koreksi stok.</p>
      </div>
      <label className="text-xs font-semibold text-slate-700">Status
        <select className="ml-2 rounded-lg border-slate-200 text-xs" value={status} onChange={event =>
          router.get(route("stock.approvals.index"), { status: event.target.value || undefined }, { preserveScroll: true })}>
          <option value="">Semua status</option>
          {Object.entries(statusLabels).map(([value, text]) => <option value={value} key={value}>{text}</option>)}
        </select>
      </label>
    </div>
    <DailyStockApprovalPdf />
    <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
      <table className="w-full text-left text-xs"><thead className="bg-slate-50 text-slate-600">
        <tr>{["Nomor", "Jenis", "Pengaju", "Diajukan", "Status", "Aksi"].map(label => <th className="p-3" key={label}>{label}</th>)}</tr>
      </thead><tbody className="divide-y">
        {items.data.map(item => <tr key={item.id}>
          <td className="whitespace-nowrap p-3 font-mono">{requestNumber(item.id)}</td>
          <td className="p-3">{types[item.jenis]}</td><td className="p-3">{item.pengaju_nama}</td>
          <td className="whitespace-nowrap p-3">{timeLabel(item.created_at)}</td>
          <td className="p-3 font-semibold">{statusLabels[item.status]}</td>
          <td className="p-3"><Link className="font-semibold text-blue-700" href={route("stock.approvals.show", item.id)}>{actionLabel(item.status)}</Link>
            {item.status === "disahkan" && <a className="ml-3 whitespace-nowrap font-semibold text-blue-700"
              href={route("stock.approvals.pdf", [item.id, "pengesahan"])}>Unduh PDF</a>}</td>
        </tr>)}
        {!items.data.length && <tr><td colSpan={6} className="p-6 text-center text-slate-500">Belum ada pengajuan dengan status ini.</td></tr>}
      </tbody></table>
      {items.last_page > 1 && <div className="flex justify-end border-t p-3"><Pagination links={items.links} /></div>}
    </div>
  </SumberPvcLayout>;
}
