# Laporan Kendali Mutu (QA) Dokumentasi Capstone v2.0

Tanggal verifikasi: 2 Desember 2026

| Pemeriksaan | Hasil | Bukti / Catatan Verifikasi |
|---|---|---|
| **1. Kelengkapan & Validitas OOXML/PDF** | **Lulus (4/4)** | `Project_Charter_v2`, `WBS_v2`, `SRS_v2`, dan `SDD_v2` terbuka bersih via `python-docx` serta diekspor ke `.pdf` melalui Microsoft Word COM 16.0 (`Update` TOC, TOF, `SEQ`, dan `PAGEREF`). |
| **2. Konsistensi Angka Lintas Dokumen** | **Lulus** | `47 KF (KF-01..47)`, `9 KNF (KNF-01..09)`, `24 BR (BR-01..24)`, `19 UC (UC-01..19)`, `47 PB / 173 SP`, `53 WP / 670 jam (<= 725)`, `10 Sprint (SP-01..10)` dalam `6 Increment (0–5)`, `5 peran`, `16 tabel domain (29 fisik)`, `13 Model`, `13 Controller`, `8 Service`, `29 Inertia pages`, `React ^18.2.0`, RBAC `CheckRole`. |
| **3. Ketertelusuran Penuh (0 Yatim)** | **Lulus** | Setiap butir revisi `KF-33..47` terhubung ke `PB-33..47`, `UC-01..19`, `WP 4.13..7.4 / TASK-046..053`, komponen SDD (Bab III–VI & Lampiran 1), dan berkas uji PHPUnit (`67 tests, 732 assertions`). |
| **4. Sapuan Istilah & Metodologi Agile** | **Lulus** | 0 sisa `"Kepala Staf Gudang"`, 0 sisa ketergantungan Waterfall/sekuensial/sign-off Fase beku; seluruh teknologi aktual sesuai `composer.json` & `package.json`. |
| **5. Integritas Rujukan Silang SDD** | **Lulus** | Caption `SEQ` terverifikasi (`Gambar = 90`, `Tabel = 96`, `Pseudocode = 7`); maksimum rujukan isi cocok (`Gambar 90`, `Tabel 96`), ditambah matriks cakupan 6 area IEEE 1016-2009 / UML 2.5.1. |
| **6. Keterpaduan Diagram `.drawio` <-> PNG** | **Lulus** | **51 `.drawio`** dan **51 PNG** (`export/`, skala `-s 3 -b 20`) berpasangan penuh dan terdokumentasi di `Capstone - Agile/drawio/INDEX.md`. |
| **7. Pemeriksaan Visual Halaman PDF** | **Lulus** | Sampel halaman Charter, WBS (termasuk total 53 WP / 670 jam), SRS (Bab III/UC), serta SDD (Tabel 4, Gambar 64, Kamus Data, Subbab 5.19, Tabel 95–96) telah dirender via WinRT dan diperiksa visual. |
| **8. Verifikasi Zona Terlarang (`git status`)** | **Lulus** | Direktori `docx/`, `drawio/`, `Diagram Activity/`, `docs-revisi/`, serta berkas sumber `.docx` asli di akar `Capstone - Agile/` tidak mengalami perubahan apa pun. |
| **9. Verifikasi Program & Pengujian** | **Lulus** | Sebelum pembuatan dokumentasi v2.0, `npm run build` dan `php artisan test --testdox` lulus **67 tests (732 assertions)** dalam `73.27s`. |

---

## Butir Terbuka / Perlu Konfirmasi Mitra & Tim (Tercatat Tanpa Mengarang)
1. **Penyimpanan foto bukti/TTD pada Vercel (`[PK-34]`, `RISK-06`):** `api/index.php` mengalihkan `storage` ke `/tmp/storage` (bersifat ephemeral). Perlu keputusan sebelum deployment `SP-09` terkait object storage persisten (S3/R2).
2. **Parameter bawaan `aturan_absensi` (`[PK-35]`):** `jatah_izin = 2`, `sakit_wajib_bukti = 2`, `sakit_perlu_tinjau = 3`, `hari_kerja = [1..6]` menunggu pengesahan HR/mitra di `SP-08`.
3. **Koreksi stok 2-tahap & `BUG-009` (`[PK-36]`):** Perlu konfirmasi mitra pada demo UAT `SP-08/SP-09`, serta penutupan resmi `BUG-001..BUG-009` di sheet `BUG & ISSUES` dijadwalkan untuk verifikasi QA pada `TASK-051` (`SP-08`).
4. **Pemutakhiran berkas bukti `TASK-048..052` di Google Drive:** Tersedia lengkap pada `capstone-docs/hasil-pengerjaan-outsolers/` + `UPLOAD_MANIFEST.csv` serta hasil unggah yang telah diproses di Drive API.
