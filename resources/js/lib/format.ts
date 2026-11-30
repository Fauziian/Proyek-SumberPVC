// Semua tanggal "hari ini" mengikuti WIB agar sama dengan validasi server (Asia/Jakarta),
// apa pun zona waktu perangkat pengguna.
const WIB = "Asia/Jakarta";

/** Tanggal hari ini (WIB) dalam format YYYY-MM-DD. */
export const todayWib = (): string => new Intl.DateTimeFormat("en-CA", { timeZone: WIB }).format(new Date());

/** Bulan berjalan (WIB) dalam format YYYY-MM. */
export const monthWib = (): string => todayWib().slice(0, 7);

/** Jam sekarang (WIB) dalam format HH:mm. */
export const timeWib = (): string =>
  new Intl.DateTimeFormat("en-GB", { timeZone: WIB, hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date());

/** Label produk tanpa bagian kosong (Outsole tidak punya warna, Boloni tidak punya jenis). */
export const productLabel = (p?: { kategori?: string | null; jenis?: string | null; warna?: string | null } | null): string =>
  p ? [p.kategori, p.jenis, p.warna].filter((part, index, all) => Boolean(part) && all.indexOf(part) === index).join(" — ") : "-";
