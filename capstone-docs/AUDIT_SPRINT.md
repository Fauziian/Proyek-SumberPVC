# Audit Google Sheet (`Sprint_SumberPVC`) & Drive (`HASIL PEKERJAAN OUTSOLERS`) — Fase A

Tanggal audit: 2026-12-02  
Sumber Spreadsheet: `https://docs.google.com/spreadsheets/d/1d7ADLbXHfVq7-L3HX0nswsG-zTF3BMrmHwNBKXcyzVM/edit` (`Sprint_SumberPVC`)  
Sumber Folder Drive yang diberikan: `https://drive.google.com/drive/folders/1t9id7s4hXuvAhrYQMmqAhNY4crZdXdfe` (`Surat-Surat Dokumen`)

---

## 1. Status Akses Baca & Tulis (Penentuan Mode Fase 7)

| Platform | Akun Aktif CLI | Izin Terdeteksi | Status & Keputusan Mode Fase 7 |
|---|---|---|---|
| **Google Sheets (`gsheets`)** | `rifqicrafter@gmail.com` | `anyoneWithLink role=writer`, CLI `gsheets readonly` berhasil penuh | **Akses baca-tulis terverifikasi.** Pada Fase 7 wajib membuat salinan cadangan `Sprint_SumberPVC — cadangan sebelum revisi 2026-12-02` via Drive (`gdrive mutate cp`) terlebih dahulu, lalu memperbarui secara aditif (**Mode Langsung**). Jika penyalinan diblokir/terbatas kuota, fallback aman ke **Mode Siap-Impor** (`Sprint_SumberPVC_DELTA.xlsx`). |
| **Google Drive (`gdrive`)** | `rifqicrafter@gmail.com` | Folder `Surat-Surat Dokumen` (`1t9id7s4hXuvAhrYQMmqAhNY4crZdXdfe`) & `TASK-022` (`13-gj5S7gRjYTQlQeGKx-ncPVDNAcFZBs`) memiliki `canEdit=true`, `canAddChildren=true`, `anyoneWithLink writer` | **Dapat diakses via CLI**, namun perlu diperhatikan dua hal: (1) URL `1t9id7s4hXuvAhrYQMmqAhNY4crZdXdfe` mengarah ke subfolder `Surat-Surat Dokumen`, bukan parent root `HASIL PEKERJAAN OUTSOLERS`, sedangkan folder tugas individual `TASK-001..TASK-045` sudah terhubung via rumus `=HYPERLINK(...)` di `TASK BOARD!R2:R46`; (2) Google Drive API terkena rate-limit sementara bila dipanggil paralel terlalu cepat (`403 rateLimitExceeded`), sehingga panggilan `gdrive` di Fase 7 harus dijalankan sekuensial dengan jeda aman. Folder root `F1..F7` akan dicek dari parent subfolder yang sudah ada atau menggunakan salinan lokal siap-unggah bila ID parent root `F1..F7` tidak dapat diakses langsung. |

---

## 2. Inventaris Struktur 9 Tab `Sprint_SumberPVC`

1. **`WBS`** (`26×1000`, baris aktif 1–59):
   - Header kolom (`baris 4`): `Kode WBS | Nama Paket Kerja / Aktivitas | Estimasi Waktu | PIC / Tim Pelaksana | Dependensi tugas / baseline | Luaran / Deliverable | [kosong] | Estimasi (Jam) | Mulai | Selesai | 19/10..21/12 (10 kolom Gantt) | Sprint ID` (kolom `U`).
   - Total aktif: **45 paket kerja** (`1.1..7.3`), subtotal fase di kolom `H` memakai `=SUM(...)`, baris total `H58` = `584` dengan formula `=SUMPRODUCT((LEN(A5:A56)-LEN(SUBSTITUTE(A5:A56;".";""))=1)*(RIGHT(A5:A56;2)<>".0")*H5:H56)`.
   - **Perhatian rumus:** Rentang `A5:A56` dan `H5:H56` pada `H58` berhenti di baris 56; setiap baris WBS baru yang ditambahkan harus memperbarui batas rentang total dan subtotal fase terkait.

2. **`RISK REGISTER`** (`26×1000`, baris aktif 1–6):
   - Kolom: `Risk ID | Risiko | Kategori | Probabilitas | Dampak | Level | Mitigasi | Owner (Peran) | Owner | Status | Peninjauan risiko`.
   - ID tertinggi: **`RISK-05`** (`RISK-01..04 Open`, `RISK-05 Mitigated`).
   - Rumus kolom `F` (`Level`): otomatis dari `Probabilitas` (`D`) & `Dampak` (`E`) (`Critical` bila keduanya `High`, `High` bila salah satu `High`, `Low` bila keduanya `Low`, selain itu `Medium`).

3. **`DASHBOARD`** (`26×1000`, baris aktif 1–49):
   - Rumus aktif menggunakan pemisah titik koma (`;`), mengacu ke `TASK BOARD` hingga baris `300`:
     - `Total Task (B9)`: `=COUNTA('TASK BOARD'!A2:A300)` -> `45`
     - `Task Done (B10)`: `=COUNTIF('TASK BOARD'!K2:K300;"Done")` -> `24`
     - `Task In Progress (B11)`: `=COUNTIF('TASK BOARD'!K2:K300;"In Progress")+COUNTIF('TASK BOARD'!K2:K300;"In Review")` -> `0`
     - `Task To Do (B12)`: `=COUNTIF('TASK BOARD'!K2:K300;"To Do")` -> `21`
     - `Task Blocked (B13)`: `=COUNTIF('TASK BOARD'!K2:K300;"Blocked")` -> `0`
     - `Progress Keseluruhan (B14)`: `=IFERROR(AVERAGE('TASK BOARD'!L2:L300);0)` -> `53%`
     - `Deliverable Selesai (B15)`: `=COUNTIF(DELIVERABLES!G2:G100;"Done")&" / "&COUNTA(DELIVERABLES!A2:A100)` -> `1 / 10`
     - `Bug Terbuka (B16)`: `=COUNTIF('BUG & ISSUES'!J2:J200;"Open")+COUNTIF('BUG & ISSUES'!J2:J200;"In Progress")` -> `9`
     - **Temuan Cacat Rumus `Total Estimasi WBS (Jam) (B17)`:** Saat ini berisi `=WBS!H44` (menghasilkan `16`, bukan `584`!). Wajib diperbaiki menjadi referensi ke baris total `WBS` yang benar (mis. `=WBS!H58` atau baris total setelah penambahan WP baru).
     - `Metrik Deskriptif` (`B2`, `C3`, `B112`): masih menyebut "Admin, HR, Gudang".

4. **`TEAM & ROLES`** (`26×1000`, baris aktif 1–13):
   - Dropdown peran utama (`B2:B6`): `Project Manager`, `System Analyst`, `UI/UX Designer`, `Programmer`, `QA / Tester` (dengan tabel tambahan `Tim Programmer` di baris 10–13: Rifqi Lead, Rizky Backend, Haerul Frontend). Tidak ada kolom beban jam di sheet ini (beban jam ada di Charter & WBS).

5. **`DELIVERABLES`** (`26×1000`, baris aktif 1–11):
   - Kolom: `Deliverable ID | Deliverable | Fase ID (baseline) | Nama fase (baseline) | Owner (Peran) | Owner / Kontributor | Status | Tgl Disetujui | Link Hasil | Catatan | Task acuan (usulan) | Sprint ID (acuan)`.
   - ID tertinggi: **`DEL-10`** (`DEL-01 Done`, `DEL-02 In Review`, `DEL-03..DEL-10 To Do`). `DEL-10` masih tertulis *"Berita Acara Serah Terima (BAST) & Laporan Akhir KP"*.

6. **`FASE & TIMELINE`** (`26×1000`):
   - **Tabel Atas (`SP-01..SP-10`, baris 2–12):** Rumus `Jumlah task (E)` = `=COUNTIF('TASK BOARD'!$B$2:$B$1000;A3)` dan `Task Done (F)` = `=COUNTIFS('TASK BOARD'!$B$2:$B$1000;A3;'TASK BOARD'!$K$2:$K$1000;"Done")`. Tanggal Sprint resmi:
     - `SP-01`: 19/10–23/10/2026 (`5/5` Done)
     - `SP-02`: 26/10–30/10/2026 (`5/5` Done)
     - `SP-03`: 02/11–06/11/2026 (`4/5` Done)
     - `SP-04`: 09/11–13/11/2026 (`3/6` Done)
     - `SP-05`: 16/11–20/11/2026 (`2/3` Done)
     - `SP-06`: 23/11–27/11/2026 (`2/3` Done)
     - `SP-07`: 30/11–04/12/2026 (`2/3` Done)
     - `SP-08`: 07/12–11/12/2026 (`1/7` Done)
     - `SP-09`: 14/12–18/12/2026 (`0/5` Done)
     - `SP-10`: 21/12–25/12/2026 (`0/3` Done)
   - **Tabel Bawah (`F1..F7` baseline, baris 13–20):** Rumus progres mengambil `AVERAGEIF('TASK BOARD'!$C$2:$C$300; ...)`. Deskripsi `F3`, `F6`, `F7` masih menyebut "ERD 9 entitas", "Admin, HR, Gudang", dan "Laporan Akhir Kerja Praktik".

7. **`TASK BOARD`** (`26×1000`, baris aktif 1–46):
   - ID tertinggi: **`TASK-045`**.
   - **Perbedaan kondisi Sheet aktual (diperbarui `2026-12-02`) vs ringkasan awal prompt:**
     - `TASK-001` sampai `TASK-024` (**termasuk `TASK-022`, `TASK-023`, `TASK-024`**) seluruhnya sudah berstatus **`Done` (`100%`)** dan memiliki link PR GitHub (`pull/8`, `pull/9`, `pull/10`) serta folder bukti Drive.
     - `TASK-025` sampai `TASK-045` (**21 task**) berstatus **`To Do` (`0%`)**.
   - Nilai valid yang dipakai: `Prioritas` (`Critical`, `High`, `Medium`), `Status` (`Done`, `To Do`, plus `In Progress`, `In Review`, `Blocked` di formula Dashboard), `Peran` (`Project Manager`, `System Analyst`, `UI/UX Designer`, `Programmer`, `QA / Tester`). Kolom `R` memakai rumus `=HYPERLINK(...)` menuju folder Drive per task.

8. **`BUG & ISSUES`** (`26×1000`, baris aktif 1–10):
   - ID tertinggi: **`BUG-009`**. `BUG-001..BUG-004` berstatus `In Progress` (`20–21/10/2026`); `BUG-005..BUG-009` berstatus `Open` (`22/10/2026`). (Catatan: akan diverifikasi terhadap kode/git pada Fase B apakah sebagian sudah terselesaikan oleh commit perbaikan!).

9. **`LOGBOOK`** (`26×1000`, 9 baris aktif untuk `19–21/10/2026` pada `SP-01`). Sesuai aturan keras, **tidak boleh menambah catatan logbook fiktif**.
