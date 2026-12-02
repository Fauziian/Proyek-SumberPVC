# Status Revisi Dokumentasi Capstone Sumber-PVC (Agile/Scrum)

Terakhir diperbarui: 2026-12-02

## Fase A — Audit (Hanya Baca)
- [x] Ekstrak struktur 4 dokumen Capstone + inventaris angka -> `capstone-docs/AUDIT_DOKUMEN.md`
- [x] Sapuan teks Waterfall / peran lama / tabel lama / rujukan KP pada 4 dokumen
- [x] Analisis kesenjangan SRS vs `Referensi SRS.docx` dan SDD vs `Referensi SDD.docx`
- [x] Audit Google Sheet `Sprint_SumberPVC` (semua tab, dropdown, rumus, ID tertinggi) & folder Drive `HASIL PEKERJAAN OUTSOLERS` -> `capstone-docs/AUDIT_SPRINT.md`
- [x] Cek akses baca-tulis Google Sheet dan Drive (CLI)

## Fase B — Fakta Program
- [x] Verifikasi ulang kode aktual (`migrations`, `Models`, `Controllers`, `Services`, `routes`, Inertia pages, `composer.json`, `package.json`, `api/`, `vercel.json`, `.env.example`, `php artisan test`, `git log`) -> `capstone-docs/MASTER_FACTS.md`

## Fase C — Master Kebutuhan & Model Sprint
- [x] Susun KF-33..47, KNF-08..09, BR-18..24, UC-14..19, PB-33..47 (`173 SP`), rencana Sprint SP-01..SP-10 dalam Increment 0–5 (`K1`), beban `670` jam vs kapasitas `725` jam, & ketertelusuran -> `capstone-docs/MASTER_BACKLOG.md`

## Fase D — SRS (`Capstone - Agile/rev/SRS_SumberPVC_v2.docx` + `.pdf`)
- [x] Salin ke `Capstone - Agile/rev/SRS_SumberPVC_v2.docx` & perbarui Informasi Dokumen, Riwayat Revisi v2.0, Daftar Isi/Gambar/Tabel
- [x] Perbarui BAB I–V & Lampiran A–C (5 peran, KF-33..47, UC-14..19, Scrum, tanpa Waterfall) + ekspor PDF (`SRS_SumberPVC_v2.pdf`)

## Fase E — WBS (`Capstone - Agile/rev/WBS Sumber PVC Berbasis Sprint_v2.docx`)
- [x] Salin ke `Capstone - Agile/rev/WBS Sumber PVC Berbasis Sprint_v2.docx` + `.pdf`
- [x] Perbarui pembuka Agile F1–F7 vs SP-01..SP-10, 8 paket kerja baru (`53 WP`), subtotal fase & total `670` jam

## Fase F — Project Charter (`Capstone - Agile/rev/Project_Charter_SumberPVC_Agile_v2.docx`)
- [x] Salin ke `Capstone - Agile/rev/Project_Charter_SumberPVC_Agile_v2.docx` + `.pdf`
- [x] Terapkan K1 (SP-01..SP-10 dalam Increment 0–5), 5 peran, beban `670` jam, SMART, DoD, bersihkan jejak metode sekuensial

## Fase G — SDD (`Capstone - Agile/rev/SDD_SumberPVC_v2.docx`)
- [x] Salin ke `Capstone - Agile/rev/SDD_SumberPVC_v2.docx` + `.pdf`
- [x] Perbarui BAB I–VI, K5 (`[KODE]`, `[SPR]`), arsitektur 5 peran `CheckRole`, 7 Pseudocode, State Machine, 16 tabel / 177 kolom, UI `5.2–5.23`, komponen/deployment, Lampiran 1–4 & matriks ceklis IEEE 1016-2009 / UML 2.5.1

## Fase H — Diagram & Screenshot (`Capstone - Agile/drawio/`)
- [x] Susun seluruh 51 `.drawio` hitam-putih (Arial, Chen ERD, UML 2.5) & ekspor 51 PNG (`-s 3 -b 20`) + `INDEX.md`

## Fase 7 — Sprint_SumberPVC & Drive (`HASIL PEKERJAAN OUTSOLERS`)
- [x] Buat salinan cadangan `Sprint_SumberPVC — cadangan sebelum revisi 2026-12-02` (`1d-SAZ_H9xdQszI0-1J9yoPWh7kzLGGcvlMRwo_OsBaM`) sebelum perubahan
- [x] Perbarui `Sprint_SumberPVC` (`WBS` 53 WP / `670` jam, `DASHBOARD` fix `B17`, `TASK BOARD` +`TASK-046..053`, `DELIVERABLES`, `FASE & TIMELINE`, `RISK REGISTER`) & siapkan folder/bukti di Drive + `capstone-docs/hasil-pengerjaan-outsolers/` (`UPLOAD_MANIFEST.csv`)

## Fase 8 — QA Mandiri
- [x] Render PDF semua `_v2.docx`, verifikasi visual, konsistensi silang, ketertelusuran, sapuan teks, rujukan, OOXML, dan zona terlarang -> `capstone-docs/QA_CAPSTONE.md` & `capstone-docs/CHANGELOG_CAPSTONE.md`
