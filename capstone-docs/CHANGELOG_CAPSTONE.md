# Log Perubahan Revisi Capstone Sumber-PVC (`v2.0`)

Tanggal: 2 Desember 2026  
Pelaksana: Tim OUTSOLERS (Kelompok 17) — penyelarasan terhadap kode program aktual pasca-revisi SP-07 (`commit 4633df0` + perbaikan label `Staf Gudang` lokal 2 Desember 2026).

---

## 1. Keputusan Terpadu (`K1–K5`) & Selisih Data yang Diselaraskan

| Butir | Sumber Lama (`v1.0` / Draft) | Fakta Kode Aktual / Keputusan Final (`v2.0`) | Status |
|---|---|---|---|
| **K1 — Kalender Sprint** | Charter memakai `6 Sprint (0–5)`; WBS & Sheet memakai `SP-01..SP-10` | **10 Sprint mingguan (`SP-01..SP-10`) dalam 6 Increment (`Increment 0–5`)**, rentang 19 Okt – 25 Des 2026 (tutup operasional 24 Des 2026) | Diselaraskan di 4 dokumen & Sheet |
| **K2 — Jumlah & Nama Peran** | 3 peran (`admin`, `hr`, `warehouse`), inkonsistensi `"Kepala Staf Gudang"` | **5 peran aktual**: `admin` (Administrator), `hr` (HR / Keuangan), `warehouse` (**Staf Gudang**), `warehouse_head` (**Kepala Gudang**), `leadership` (**Pimpinan**) | Diperbarui di kode UI + semua dokumen |
| **K3 — Penomoran ID** | `32 KF, 7 KNF, 17 BR, 13 UC, 32 PB, 45 WP` | **ID lama dipertahankan**; item revisi melanjutkan urutan menjadi **`47 KF`, `9 KNF`, `24 BR`, `19 UC`, `47 PB` (`173 SP`), `53 WP` (`TASK-001..053`)** | Terpetakan 1-ke-1 tanpa duplikasi |
| **K4 — Kapasitas & Beban Jam** | 45 WP = `584 jam` (SRS SP sum disebut `114 SP`, hitungan tabel lama sebenarnya `112 SP`) | **53 WP = `670 jam`** (dari kapasitas akademik **725 jam**: Rifqi `170`, Rizky `230`, Haerul `142`, Faiz `128`). Total Backlog = **`173 SP`** (`112 + 61 SP`) | Terhitung ulang & sinkron di Charter, WBS, SRS, Sheet |
| **K5 — Penanda Sumber SDD** | SDD v0.1 menandai implementasi dengan `[KP]` & merujuk `Sprint_Waterfall_SumberPVC` | `[KP]` diganti **`[KODE]`** (kode repositori), ditambah **`[SPR]`** (`Sprint_SumberPVC`). Rujukan Laporan KP dibatasi 1 butir latar belakang historis | Diselaraskan penuh Agile/Scrum (0 sisa Waterfall) |
| **Tabel & Model Aktual** | Charter/SDD: 9 entitas; SRS/WBS: 10 tabel; Spatie RBAC; React 19 | **16 tabel domain** (`29` tabel fisik dari `28` migrasi), **13 Model Eloquent**, **13 Controller aktif**, **8 Service**, **29 halaman Inertia**; **`react: ^18.2.0`**; RBAC lewat `users.role` enum + middleware **`CheckRole`** & `EnsureUserIsActive` (Spatie pasif) | Selisih 9 vs 10 dijelaskan & diperbaiki |

---

## 2. Daftar Berkas & Artefak yang Dihasilkan

### A. Dokumen Capstone Revisi (`Capstone - Agile/rev/`)
1. [`SRS_SumberPVC_v2.docx`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/SRS_SumberPVC_v2.docx) & [`SRS_SumberPVC_v2.pdf`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/SRS_SumberPVC_v2.pdf)
2. [`SDD_SumberPVC_v2.docx`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/SDD_SumberPVC_v2.docx) & [`SDD_SumberPVC_v2.pdf`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/SDD_SumberPVC_v2.pdf)
3. [`WBS Sumber PVC Berbasis Sprint_v2.docx`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/WBS%20Sumber%20PVC%20Berbasis%20Sprint_v2.docx) & [`WBS Sumber PVC Berbasis Sprint_v2.pdf`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/WBS%20Sumber%20PVC%20Berbasis%20Sprint_v2.pdf)
4. [`Project_Charter_SumberPVC_Agile_v2.docx`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/Project_Charter_SumberPVC_Agile_v2.docx) & [`Project_Charter_SumberPVC_Agile_v2.pdf`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/rev/Project_Charter_SumberPVC_Agile_v2.pdf)

### B. Diagram `.drawio` & Ekspor PNG (`Capstone - Agile/drawio/`)
- Indeks lengkap: [`INDEX.md`](file:///c:/xampp/htdocs/sumber-pvc/Capstone%20-%20Agile/drawio/INDEX.md)
- Total: **51 `.drawio`** hitam-putih (Arial, Chen ERD, UML 2.5) dan **51 PNG** (`draw.io.exe -x -f png -s 3 -b 20`) pada `export/`.

### C. Pembaruan `Sprint_SumberPVC` & Google Drive `HASIL PEKERJAAN OUTSOLERS`
- **Cadangan Sheet (Dibuat sebelum penyuntingan):** `Sprint_SumberPVC — cadangan sebelum revisi 2026-12-02`
  - ID: `1d-SAZ_H9xdQszI0-1J9yoPWh7kzLGGcvlMRwo_OsBaM`
  - URL: https://docs.google.com/spreadsheets/d/1d-SAZ_H9xdQszI0-1J9yoPWh7kzLGGcvlMRwo_OsBaM/edit
- **Sheet Live (`Sprint_SumberPVC`, `1d7ADLbXHfVq7-L3HX0nswsG-zTF3BMrmHwNBKXcyzVM`):**
  - `WBS`: Ditambahkan 8 baris paket kerja (`2.6`, `3.10`, `3.11`, `4.13`, `4.14`, `5.8`, `6.5`, `7.4`) lengkap dengan rumus lookup ke `TASK BOARD`, subtotal per fase diperbaiki, dan total `H66 = 670` Jam.
  - `DASHBOARD`: Memperbaiki rumus cacat `B17` (`=WBS!H44` -> `=WBS!H66` = `670`), memperbarui deskripsi lingkup 5 peran, total task = `53` (`26 Done`, `3 In Review`, `24 To Do`).
  - `TASK BOARD`: Menjaga riwayat `Done` lama (`TASK-001..024`), memperbarui uraian task belum selesai (`To Do`), dan menambah `TASK-046..TASK-053` (`TASK-046/047` Done terverifikasi PR `#1` & PHPUnit; `TASK-048..050` In Review; `TASK-051..053` To Do).
  - `DELIVERABLES` & `FASE & TIMELINE`: Diselaraskan ke 5 peran, ERD 16 tabel, dan BAST/Laporan Akhir Capstone.
  - `RISK REGISTER`: Ditambahkan `RISK-06` (`/tmp` ephemeral Vercel), `RISK-07` (alur pengesahan 2 tingkat / anti-self-approval), dan `RISK-08` (cooldown login & kode pemulihan 30 menit).
- **Bukti Lokal & Manifest Unggah:** [`UPLOAD_MANIFEST.csv`](file:///c:/xampp/htdocs/sumber-pvc/capstone-docs/hasil-pengerjaan-outsolers/UPLOAD_MANIFEST.csv) beserta folder/berkas bukti di `capstone-docs/hasil-pengerjaan-outsolers/`.

---

## 3. Zona Terlarang yang Terjaga Utuh (Tidak Diubah)
- `docx/`, `drawio/`, `Diagram Activity/`, `docs-revisi/`, serta keempat berkas `.docx` asli pada akar `Capstone - Agile/`.
- Kode program & basis data lokal (`sumber-pvc`) tetap aman (hanya mempertahankan perbaikan label `Staf Gudang` pada 3 berkas React TSX yang diminta pengguna sebelumnya + `npm run build`).

---

## 4. Pembaruan Fase 1–3 Perapian SDD & Standardisasi Judul (`v2.1` — 2 Desember 2026)

1. **Fase 1A (Activity Diagram SDD):** Mengaudit seluruh 23 Activity Diagram (`Gambar 16–38`) terhadap acuan **Gambar 28** ([`ACTIVITY_DIAGRAM_AUDIT.md`](file:///c:/xampp/htdocs/sumber-pvc/capstone-docs/ACTIVITY_DIAGRAM_AUDIT.md)) dan menggambar ulang 9 diagram non-standar menjadi UML swimlane hitam-putih di `Capstone - Agile/drawio/activity/` (`AD-17, AD-29..AD-34, AD-37, AD-38`).
2. **Fase 1B–1D (Tabel, Font, Daftar Otomatis & Sapuan SDD):**
   - Menetapkan `tblLayout="fixed"`, `tblInd="0"`, pengulangan baris judul (`tblHeader`), anti-pecah baris (`cantSplit`), dan titik pisah aman (`\u200b`) pada 106 tabel SDD agar tidak melebihi batas halaman ([`TABLE_OVERFLOW_AUDIT.md`](file:///c:/xampp/htdocs/sumber-pvc/capstone-docs/TABLE_OVERFLOW_AUDIT.md)); memperluas lebar gambar Section 2/3 ke `<= 13.80 cm`; menyeragamkan font `Times New Roman` pada 16 tabel Kamus Data (`Tabel 39–54`).
   - Memperbaiki urutan pembaruan field pada `word_update_pdf.ps1` (`Fields.Update()` sebelum `TablesOfContents`/`TablesOfFigures`) sehingga seluruh nomor `Gambar 1..90` & `Tabel 1..96` tersinkron tanpa galat.
   - Membersihkan sisa sebutan `"Laporan KP"`, `"[KP]"`, `"Alpha"` (-> `"Tanpa Keterangan"`), dan `"tiga peran"`/`"sembilan"`.
3. **Fase 2 (Standardisasi Judul Resmi & Aset Terkait):**
   - Menyeragamkan judul pada keempat dokumen `Capstone - Agile/rev/*_v2.docx` (termasuk kotak judul sampul SDD yang diperluas tingginya, tabel Informasi Dokumen, Riwayat Perubahan `v2.1`, Lampiran 3 SDD, dan `docProps/core.xml` + `app.xml`) ke **"Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit"** tanpa kata `"Operasional"` sebagai nama sistem ([`JUDUL_AUDIT.md`](file:///c:/xampp/htdocs/sumber-pvc/capstone-docs/JUDUL_AUDIT.md)).
   - Memperbarui `SDD_Context_Diagram.drawio`, `SRS_Context_Diagram.drawio`, dan `ERD_Lengkap.drawio` beserta PNG ekspor, serta memperbarui sel `DASHBOARD!B2` Google Sheet `Sprint_SumberPVC` (setelah membuat cadangan `Sprint_SumberPVC_Backup_PreTitle_20261202`, ID `1UmPp1PQ6h1o7WXlqse8UH5Ob-VbTzf9BRWCezPpgCKo`).
   - Mengaudit ketidaksesuaian NIM tim dan menandai `[PERLU DIISI: konfirmasi NIM]` pada Lampiran 3 SDD baris 15.
4. **Fase 3 (QA Mandiri & Ekspor PDF):** Memvalidasi kevalidan OOXML, nol pelanggaran margin (`check_word_margins.ps1`), inspeksi visual PNG hasil render, dan menerbitkan ulang keempat berkas `.pdf` di `Capstone - Agile/rev/` ([`QA_PERAPIAN.md`](file:///c:/xampp/htdocs/sumber-pvc/capstone-docs/QA_PERAPIAN.md)).
