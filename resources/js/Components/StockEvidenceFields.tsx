import { usePage } from "@inertiajs/react";

export function usePreviousStockRequest() {
  const query = usePage().url.split("?")[1] ?? "";
  const id = new URLSearchParams(query).get("ulang") ?? "";
  return /^\d+$/.test(id) ? id : "";
}

interface Props {
  previous: string;
  onPrevious: (value: string) => void;
  onPhoto: (file: File | null) => void;
}

export default function StockEvidenceFields({ previous, onPrevious, onPhoto }: Props) {
  return <div className="grid gap-3 sm:grid-cols-2">
    <label className="block text-xs font-semibold text-slate-700">Foto bukti pendukung
      <input required type="file" accept="image/jpeg,image/png" onChange={event => onPhoto(event.target.files?.[0] ?? null)}
        className="mt-1 block w-full rounded-lg border border-slate-200 p-2 text-xs font-normal" />
      <span className="mt-1 block font-normal text-slate-500">JPG atau PNG, maksimum 5 MB.</span>
    </label>
    <label className="block text-xs font-semibold text-slate-700">Nomor pengajuan asal (opsional)
      <input value={previous} onChange={event => onPrevious(event.target.value)} type="number" min={1} placeholder="Angka setelah MS-"
        className="mt-1 block w-full rounded-lg border-slate-200 text-xs font-normal" />
      <span className="mt-1 block font-normal text-slate-500">Isi jika memperbaiki pengajuan yang ditolak.</span>
    </label>
  </div>;
}
