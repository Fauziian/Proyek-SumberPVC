import React, { useState } from "react";
import {
  ResponsiveContainer, BarChart, Bar, XAxis, YAxis,
  CartesianGrid, Tooltip, Legend, Cell, LabelList,
} from "recharts";
import { Table2, BarChart3 } from "lucide-react";

/*
 * TASK-024 — Grafik dashboard (Recharts).
 * Warna kategori mengikuti urutan tetap dan sudah divalidasi untuk buta warna
 * (biru, oranye, hijau toska, kuning). Kuning & hijau toska di bawah kontras 3:1,
 * sehingga setiap grafik menyediakan legenda dan tampilan tabel.
 */
export const SERIES = {
  blue: "#2a78d6",
  orange: "#eb6834",
  aqua: "#1baf7a",
  yellow: "#eda100",
};

/* Warna status stok (khusus status, tidak dipakai untuk seri lain) */
const STATUS_COLOR: Record<string, string> = {
  aman: "#0ca30c",
  menipis: "#fab219",
  kritis: "#ec835a",
  kosong: "#d03b3b",
};

const GRID = "#e1e0d9";
const AXIS = "#898781";
const SURFACE = "#ffffff";

const idr = (val: number) =>
  new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", minimumFractionDigits: 0 }).format(val);
// Spasi tak-terputus (\u00a0) agar label "Rp80 jt" tidak terbungkus dua baris.
const idrShort = (val: number) => {
  if (val >= 1_000_000) return `Rp${(val / 1_000_000).toLocaleString("id-ID", { maximumFractionDigits: 1 })}\u00a0jt`;
  if (val >= 1_000) return `Rp${(val / 1_000).toLocaleString("id-ID", { maximumFractionDigits: 0 })}\u00a0rb`;
  return `Rp${val}`;
};
const num = (val: number) => val.toLocaleString("id-ID");

interface Column<T> { key: keyof T & string; label: string; format?: (v: any) => string }

/** Kartu grafik dengan tombol beralih ke tampilan tabel (aksesibilitas). */
function ChartCard<T extends Record<string, any>>({
  title, subtitle, data, columns, height = 260, children, empty,
}: {
  title: string; subtitle?: string; data: T[]; columns: Column<T>[];
  height?: number; children: React.ReactElement; empty?: boolean;
}) {
  const [asTable, setAsTable] = useState(false);

  return (
    <div className="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-sm space-y-3 min-w-0">
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <h3 className="text-sm font-bold text-slate-800">{title}</h3>
          {subtitle && <p className="mt-0.5 text-[10px] text-slate-400">{subtitle}</p>}
        </div>
        <button
          type="button"
          onClick={() => setAsTable(!asTable)}
          className="shrink-0 inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-[10px] font-bold text-slate-500 hover:bg-slate-50"
          aria-pressed={asTable}
          title={asTable ? "Tampilkan grafik" : "Tampilkan tabel"}
        >
          {asTable ? <BarChart3 size={12} /> : <Table2 size={12} />}
          {asTable ? "Grafik" : "Tabel"}
        </button>
      </div>

      {asTable ? (
        <div className="overflow-x-auto" style={{ maxHeight: height }}>
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                {columns.map((c, i) => (
                  <th key={c.key} className={`pb-2 ${i > 0 ? "text-right" : ""}`}>{c.label}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-50">
              {data.map((row, idx) => (
                <tr key={idx}>
                  {columns.map((c, i) => (
                    <td key={c.key} className={`py-2 ${i > 0 ? "text-right tabular-nums font-semibold text-slate-700" : "text-slate-600"}`}>
                      {c.format ? c.format(row[c.key]) : row[c.key]}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : empty ? (
        <div className="flex items-center justify-center rounded-xl bg-slate-50 text-xs text-slate-400" style={{ height }}>
          Belum ada data pada periode ini.
        </div>
      ) : (
        <div style={{ height }} className="w-full">
          <ResponsiveContainer width="100%" height="100%">{children}</ResponsiveContainer>
        </div>
      )}
    </div>
  );
}

const axisProps = {
  tick: { fontSize: 10, fill: AXIS },
  tickLine: false,
  axisLine: { stroke: "#c3c2b7" },
};

const tooltipProps = {
  contentStyle: { fontSize: 11, borderRadius: 10, border: "1px solid #e2e8f0", boxShadow: "0 8px 20px rgba(15,23,42,0.08)" },
  labelStyle: { fontWeight: 700, color: "#0f172a", marginBottom: 4 },
  itemStyle: { color: "#334155", padding: 0 },
};

const legendProps = {
  // Urutan legenda mengikuti urutan seri, bukan abjad.
  itemSorter: null,
  iconType: "circle" as const,
  iconSize: 8,
  wrapperStyle: { fontSize: 11, color: "#52514e", paddingTop: 4 },
};

const allZero = (rows: Record<string, any>[], keys: string[]) =>
  rows.every((r) => keys.every((k) => !r[k]));

/* ─── Grafik mutasi stok: barang masuk (hasil cetak) vs barang keluar ─────────── */
export function StockMovementChart({ data, title, subtitle }: {
  data: { label: string; masuk: number; keluar: number }[]; title: string; subtitle?: string;
}) {
  return (
    <ChartCard
      title={title}
      subtitle={subtitle}
      data={data}
      empty={allZero(data, ["masuk", "keluar"])}
      columns={[
        { key: "label", label: "Periode" },
        { key: "masuk", label: "Masuk (kodi)", format: num },
        { key: "keluar", label: "Keluar (kodi)", format: num },
      ]}
    >
      <BarChart data={data} margin={{ top: 8, right: 8, left: -12, bottom: 0 }} barGap={2} barCategoryGap="28%">
        <CartesianGrid vertical={false} stroke={GRID} />
        <XAxis dataKey="label" {...axisProps} interval={0} />
        <YAxis {...axisProps} axisLine={false} allowDecimals={false} width={44} />
        <Tooltip {...tooltipProps} cursor={{ fill: "rgba(148,163,184,0.12)" }} formatter={(v: any, n: any) => [`${num(Number(v))} kodi`, n]} />
        <Legend {...legendProps} />
        <Bar dataKey="masuk" name="Barang Masuk" fill={SERIES.blue} radius={[4, 4, 0, 0]} maxBarSize={22} />
        <Bar dataKey="keluar" name="Barang Keluar" fill={SERIES.orange} radius={[4, 4, 0, 0]} maxBarSize={22} />
      </BarChart>
    </ChartCard>
  );
}

/* ─── Grafik kehadiran harian per status (bertumpuk) ──────────────────────────── */
export function AttendanceChart({ data }: {
  data: { label: string; penuh: number; lembur: number; setengah_hari: number; belum_pulang: number }[];
}) {
  const series = [
    { key: "penuh", name: "Penuh", color: SERIES.blue },
    { key: "lembur", name: "Lembur", color: SERIES.orange },
    { key: "setengah_hari", name: "Setengah Hari", color: SERIES.aqua },
    { key: "belum_pulang", name: "Belum Pulang", color: SERIES.yellow },
  ];

  return (
    <ChartCard
      title="Kehadiran Karyawan 7 Hari Terakhir"
      subtitle="Jumlah karyawan per status kehadiran."
      data={data}
      empty={allZero(data, series.map((s) => s.key))}
      columns={[
        { key: "label", label: "Tanggal" },
        { key: "penuh", label: "Penuh" },
        { key: "lembur", label: "Lembur" },
        { key: "setengah_hari", label: "Setengah Hari" },
        { key: "belum_pulang", label: "Belum Pulang" },
      ]}
    >
      <BarChart data={data} margin={{ top: 8, right: 8, left: -12, bottom: 0 }} barCategoryGap="30%">
        <CartesianGrid vertical={false} stroke={GRID} />
        <XAxis dataKey="label" {...axisProps} interval={0} />
        <YAxis {...axisProps} axisLine={false} allowDecimals={false} width={44} />
        <Tooltip {...tooltipProps} cursor={{ fill: "rgba(148,163,184,0.12)" }} formatter={(v: any, n: any) => [`${v} orang`, n]} />
        <Legend {...legendProps} />
        {series.map((s, i) => (
          <Bar
            key={s.key}
            dataKey={s.key}
            name={s.name}
            stackId="hadir"
            fill={s.color}
            stroke={SURFACE}
            strokeWidth={2}
            maxBarSize={26}
            radius={i === series.length - 1 ? [4, 4, 0, 0] : [0, 0, 0, 0]}
          />
        ))}
      </BarChart>
    </ChartCard>
  );
}

/* ─── Grafik tren total gaji per bulan ────────────────────────────────────────── */
export function PayrollTrendChart({ data }: { data: { label: string; total: number; final: number }[] }) {
  return (
    <ChartCard
      title="Tren Total Gaji 6 Bulan Terakhir"
      subtitle="Akumulasi slip gaji per periode (rupiah)."
      data={data}
      empty={allZero(data, ["total"])}
      columns={[
        { key: "label", label: "Periode" },
        { key: "total", label: "Total Gaji", format: idr },
        { key: "final", label: "Sudah Final", format: idr },
      ]}
    >
      <BarChart data={data} margin={{ top: 18, right: 8, left: 4, bottom: 0 }} barCategoryGap="34%">
        <CartesianGrid vertical={false} stroke={GRID} />
        <XAxis dataKey="label" {...axisProps} />
        <YAxis {...axisProps} axisLine={false} tickFormatter={idrShort} width={64} />
        <Tooltip
          {...tooltipProps}
          cursor={{ fill: "rgba(148,163,184,0.12)" }}
          formatter={(v: any, _n: any, item: any) => [
            `${idr(Number(v))} (final ${idr(Number(item?.payload?.final ?? 0))})`,
            "Total Gaji",
          ]}
        />
        <Bar dataKey="total" name="Total Gaji" fill={SERIES.blue} radius={[4, 4, 0, 0]} maxBarSize={36}>
          <LabelList dataKey="total" position="top" formatter={(v: any) => (Number(v) ? idrShort(Number(v)) : "")} style={{ fontSize: 10, fontWeight: 700, fill: "#52514e" }} />
        </Bar>
      </BarChart>
    </ChartCard>
  );
}

/* ─── Komposisi status stok (warna status + label teks) ──────────────────────── */
export function StockStatusChart({ data }: { data: { status: string; label: string; value: number }[] }) {
  return (
    <ChartCard
      title="Komposisi Status Stok"
      subtitle="Jumlah varian produk per status stok."
      data={data}
      height={220}
      empty={allZero(data, ["value"])}
      columns={[
        { key: "label", label: "Status" },
        { key: "value", label: "Varian Produk" },
      ]}
    >
      <BarChart data={data} layout="vertical" margin={{ top: 4, right: 28, left: 4, bottom: 0 }} barCategoryGap="24%">
        <CartesianGrid horizontal={false} stroke={GRID} />
        <XAxis type="number" {...axisProps} allowDecimals={false} />
        <YAxis type="category" dataKey="label" {...axisProps} width={64} />
        <Tooltip {...tooltipProps} cursor={{ fill: "rgba(148,163,184,0.12)" }} formatter={(v: any) => [`${v} varian`, "Jumlah"]} />
        <Bar dataKey="value" name="Varian" radius={[0, 4, 4, 0]} maxBarSize={22}>
          {data.map((d) => <Cell key={d.status} fill={STATUS_COLOR[d.status] ?? SERIES.blue} />)}
          <LabelList dataKey="value" position="right" style={{ fontSize: 11, fontWeight: 700, fill: "#52514e" }} />
        </Bar>
      </BarChart>
    </ChartCard>
  );
}

/* ─── Total stok per kategori produk ──────────────────────────────────────────── */
export function StockCategoryChart({ data }: { data: { kategori: string; total: number; varian: number }[] }) {
  return (
    <ChartCard
      title="Stok Fisik per Kategori"
      subtitle="Total stok tersedia dalam satuan kodi."
      data={data}
      height={220}
      empty={allZero(data, ["total"])}
      columns={[
        { key: "kategori", label: "Kategori" },
        { key: "varian", label: "Varian" },
        { key: "total", label: "Stok (kodi)", format: num },
      ]}
    >
      <BarChart data={data} margin={{ top: 18, right: 8, left: -12, bottom: 0 }} barCategoryGap="36%">
        <CartesianGrid vertical={false} stroke={GRID} />
        <XAxis dataKey="kategori" {...axisProps} />
        <YAxis {...axisProps} axisLine={false} allowDecimals={false} width={44} />
        <Tooltip {...tooltipProps} cursor={{ fill: "rgba(148,163,184,0.12)" }} formatter={(v: any) => [`${num(Number(v))} kodi`, "Stok"]} />
        <Bar dataKey="total" name="Stok" fill={SERIES.blue} radius={[4, 4, 0, 0]} maxBarSize={40}>
          <LabelList dataKey="total" position="top" formatter={(v: any) => num(Number(v))} style={{ fontSize: 10, fontWeight: 700, fill: "#52514e" }} />
        </Bar>
      </BarChart>
    </ChartCard>
  );
}
