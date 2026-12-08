import { useState } from "react";

export interface StockProduct {
  id: number;
  nama_barang: string;
  kode_barang: string;
  kategori: string;
  jenis: string | null;
  warna: string | null;
  ukuran: number | null;
  ukuran_akhir: number | null;
  merek_logo: string | null;
  stok_saat_ini?: number;
}

export function variantSize(product: Pick<StockProduct, "ukuran" | "ukuran_akhir">) {
  if (product.ukuran === null) return null;
  return product.ukuran_akhir ? product.ukuran + "–" + product.ukuran_akhir : String(product.ukuran);
}

export function variantDetail(product: StockProduct) {
  const size = variantSize(product);
  return [
    product.warna,
    size ? "Uk. " + size : product.kategori === "Boloni Gunung" ? null : "Ukuran belum dicatat",
    product.merek_logo ? "Logo " + product.merek_logo : null,
  ].filter(Boolean).join(" · ");
}

interface Props {
  products: StockProduct[];
  value: number | string;
  onChange: (id: number | string) => void;
  showStock?: boolean;
}

const selectClass = "mt-1 block w-full min-w-0 rounded-lg border-slate-200 text-xs font-normal disabled:bg-slate-100";

function modelLabel(product: StockProduct) {
  return product.jenis || product.kategori;
}

function sortedOptions(values: string[]) {
  return [...new Set(values)].sort((left, right) => left.localeCompare(right, "id"));
}

export default function ProductVariantFields({ products, value, onChange, showStock = false }: Props) {
  const selected = products.find(product => product.id === Number(value));
  const [category, setCategory] = useState(selected?.kategori ?? "");
  const [model, setModel] = useState(selected ? modelLabel(selected) : "");
  const [color, setColor] = useState(selected?.warna ?? "");
  const categoryProducts = products.filter(product => product.kategori === category);
  const models = sortedOptions(categoryProducts.map(modelLabel));
  const modelProducts = categoryProducts.filter(product => modelLabel(product) === model);
  const colors = sortedOptions(modelProducts.flatMap(product => product.warna ? [product.warna] : []));
  const choices = color ? modelProducts.filter(product => product.warna === color) : modelProducts;

  return <div className="grid min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <label className="min-w-0 text-xs font-semibold text-slate-600">Kategori barang
      <select aria-label="Kategori barang" value={category} onChange={event => {
        const next = event.target.value;
        const nextModels = sortedOptions(products.filter(product => product.kategori === next).map(modelLabel));
        setCategory(next);
        setModel(nextModels.length === 1 ? nextModels[0] : "");
        setColor("");
        onChange("");
      }} className={selectClass}>
        <option value="">Pilih kategori</option>
        {sortedOptions(products.map(product => product.kategori)).map(option => <option key={option}>{option}</option>)}
      </select>
    </label>
    <label className="min-w-0 text-xs font-semibold text-slate-600">Jenis / model
      <select aria-label="Jenis / model" disabled={!category} value={model} onChange={event => {
        setModel(event.target.value);
        setColor("");
        onChange("");
      }} className={selectClass}>
        <option value="">Pilih jenis / model</option>
        {models.map(option => <option key={option}>{option}</option>)}
      </select>
    </label>
    <label className="min-w-0 text-xs font-semibold text-slate-600">Warna
      <select aria-label="Warna" disabled={!model || !colors.length} value={color} onChange={event => {
        setColor(event.target.value);
        onChange("");
      }} className={selectClass}>
        <option value="">Semua warna</option>
        {colors.map(option => <option key={option}>{option}</option>)}
      </select>
    </label>
    <label className="min-w-0 text-xs font-semibold text-slate-600">Varian barang
      <select aria-label="Varian barang" required value={value} onChange={event => onChange(event.target.value)} className={selectClass}>
        <option value="">{model ? "Pilih ukuran / varian" : "Pilih jenis barang dulu"}</option>
        {choices.map(product => <option key={product.id} value={product.id}>
          {variantDetail(product)} · {product.kode_barang}
          {showStock ? " · " + (product.stok_saat_ini ?? 0) + " kodi" : ""}
        </option>)}
      </select>
    </label>
  </div>;
}
