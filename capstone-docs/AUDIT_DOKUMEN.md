# Audit Dokumen Capstone (Fase A)

Tanggal audit: 2026-12-02  
Cakupan berkas sumber (tidak diubah):
1. `Capstone - Agile/Project_Charter_SumberPVC_Agile.docx`
2. `Capstone - Agile/WBS Sumber PVC Berbasis Sprint.docx`
3. `Capstone - Agile/SRS_SumberPVC.docx`
4. `Capstone - Agile/SDD_SumberPVC.docx`

Pembanding referensi format (hanya baca):
- `Referensi SRS, SDD/Referensi SRS.docx`
- `Referensi SRS, SDD/Referensi SDD.docx`

---

## 1. Inventaris Struktur & Angka Keempat Dokumen

| Atribut | Project Charter | WBS | SRS | SDD |
|---|---|---|---|---|
| **Ukuran & Orientasi** | Portrait A4 (1 section) | Portrait A4 (1 section) | Portrait A4 (3 section) | Portrait A4 (4 section) |
| **Header / Footer** | Kosong / Kosong | Kosong / Kosong | Kosong / nomor halaman Arab (`Sec1–Sec2`) | Kosong / Romawi (`i`, `ii`) + Arab (`Sec3`) |
| **Paragraf / Tabel / Gambar** | 4 paragraf, 1 tabel (`16×2`), 0 gambar | 6 paragraf, 2 tabel (`54×6`, `53×14`), 0 gambar | 308 paragraf, 47 tabel, 7 gambar | 843 paragraf, 83 tabel, 75 gambar |
| **Style Utama** | `Normal`, judul `LAMPIRAN 1` | `Normal`, `Title`, judul `LAMPIRAN 2` | `Heading 1–3`, `Judul Dokumen`, `Judul Bagian Awal`, `Caption Tabel`, `Caption Gambar`, `Table of Figures1` | `Heading 1–3`, `Front Title`, `Caption`, `Normal` |
| **Field OOXML** | Tidak ada | Tidak ada | `TOC`, `TC`, `PAGEREF` | `SEQ` |
| **Versi saat ini** | v1 / Scrum awal | v1 baseline F1–F7 | v0.3 (`5 November 2026`, tertulis juga draf `v1.0` di WBS) | v1.0 |
| **ID Kebutuhan / Paket** | `32 KF`, `7 KNF`, `45 WP`, `584 jam`, kapasitas `725 jam` | `45 WP` (`1.1..7.3`), `SP-01..SP-10`, `584 jam` | `KF-01..KF-32` (32), `KNF-01..KNF-07` (7), `UC-01..UC-13` (13), `BR-01..BR-17` (17), `PF-01..PF-05`, `PB-01..PB-32`, `22 Isu Terbuka` | `UC-01..UC-13`, `BR-01..BR-17`, `AD-01..AD-07`, `BUG-001..009`, `PK-01..PK-33` |
| **Model Sprint & Peran** | **6 Sprint (`Sprint 0–5`)** 2-mingguan; **3 peran** (`Admin, HR, Warehouse`) | **10 Sprint (`SP-01..SP-10`)** mingguan; F1–F7 baseline; **3 peran** | Berbasis Sprint 0–5; `BR-01`: **hanya 3 peran** (`Admin, HR, Warehouse`) | **3 peran**; memadukan `[KP]`, `[SRS]`, `[CH]`, `[WBS]` |
| **Skema DB / ERD** | ERD **9 entitas** | ERD **9 entitas** (`3.1`), migrasi **10 tabel DB** (`4.1`) | ERD **9 entitas** (Isu No. 15 mencatat selisih 10 tabel migration) | **9 entitas / 9 tabel** (98 kolom), selisih 9 vs 10 tercatat di `PK-04` & `Lampiran 3` |

### Ketidakselarasan Lintas Dokumen Saat Ini
1. **Model Kalender Sprint:** Project Charter memakai **6 Sprint (`Sprint 0–5`, 2-mingguan)**, sedangkan WBS dan `Sprint_SumberPVC` memakai **`SP-01..SP-10` (mingguan, 19 Okt – 25 Des 2026)**. -> Disatukan lewat Keputusan **K1** (`SP-01..SP-10` dikelompokkan ke Increment `0–5`).
2. **Jumlah Tabel Basis Data:** Charter/SDD menyebut **9 entitas/9 tabel**, sedangkan SRS Isu #15 & WBS 4.1 menyebut **10 tabel migration**, dan kode program aktual memiliki **16 tabel domain** (+ tabel infrastruktur Laravel/Sanctum/cache/jobs/sessions) dengan **13 Model Eloquent**.
3. **Mekanisme RBAC:** Charter, WBS, SRS (`T11`), dan SDD (`P116`, `Tabel 15`, `Tabel 67`) menyebut **Spatie Laravel Permission**, padahal kode program aktual memakai kolom enum `users.role` + middleware kustom `CheckRole`.
4. **Jumlah Peran & Lingkup Fitur:** Keempat dokumen masih mencerminkan **3 peran (`admin, hr, warehouse`)** dan **belum memuat** peran `warehouse_head` & `leadership`, alur pengesahan bertingkat + foto tanda tangan + PDF Pengesahan Harian, produk ukuran `35–43` + `Pelanggan`, ketidakhadiran (`Izin/Sakit/Alpha` + `aturan_absensi`), Excel gaji 2 sheet (`PayrollWorkbook`), penghapusan `Jam Lebih` di PDF absensi, serta cooldown 30 detik + CAPTCHA + kode pemulihan akun.

---

## 2. Hasil Sapuan Teks Pola Waterfall, Peran Lama, & Sumber KP

| Pola Pencarian | Project Charter | WBS | SRS | SDD | Lokasi Penting & Catatan Penanganan |
|---|---:|---:|---:|---:|---|
| **Waterfall / Berurutan / Freeze / Sign-off Fase / Laporan KP Final** | 4 | 10 | 0 | 4 | **Charter:** `P3` ("Minggu ke-3"), `T0R5` ("menggantikan pendekatan berurutan"), `T0R11` ("tidak dibekukan"), `T0R14` ("enam Sprint").<br>**WBS:** `3.8`, `4.12`, `5.7`, `6.4` ("penyiapan sign-off Fase F3..F6" di `T0` & `T1`); `7.2` ("finalisasi Laporan Kerja Praktik" di `T0` & `T1`).<br>**SDD:** `P21`, `P33`, `P770` (`[4] Sprint_Waterfall_SumberPVC`), `T81R1` ("Mengikuti Waterfall"). |
| **Peran Lama (`tiga peran`, `Admin, HR, Warehouse`, `Staf Gudang (Warehouse)`)** | 3 | 3 | 13 | 4 | **Charter:** `T0R8`, `T0R12`, `T0R13` (butir 9 Out-of-Scope).<br>**WBS:** `2.2`, `6.3` (`Admin, HR, dan Gudang`).<br>**SRS:** `P65`, `P127`, `P148`, `P185`, `P187`, `P197`, `T4R7`, `T5R1`, `T11R1 (BR-01)`, `T33R5 (PF-05)`, `T46R1`.<br>**SDD:** `P27`, `P84`, `P111`, `P116`. |
| **Entitas / Tabel Lama (`9 entitas`, `10 tabel`, `sembilan tabel`)** | 1 | 4 | 3 | 9 | **Charter:** `T0R12`. **WBS:** `3.1`, `4.1`. **SRS:** `P245`, `P247`, `T43R15`. **SDD:** `P446`, `P450`, `P456`, `P487`, `T12R5`, `T71R1`, `T80R4`, `T81R5`, `T82R6`. |
| **Rujukan `[KP]` / `Laporan KP` / `purwarupa`** | 5 | 3 | 55 | 149 | **SDD:** Penanda `[KP]` diganti `[KODE]` (Keputusan K5); subbab `Diagram aktivitas/sequence dari Laporan KP` diganti rujukan arsitektur/kode Capstone; kolom `Purwarupa [KP]` vs `Target Capstone` diselaraskan ke status realisasi versi final. Laporan KP hanya disebut ringkas 1–2 kalimat sebagai latar belakang asal purwarupa + 1 entri Daftar Pustaka. |
| **Jumlah Sprint Lama (`enam Sprint`, `Sprint 0–5`)** | 3 | 0 | 3 | 0 | **Charter:** `T0R5`, `T0R8`, `T0R14`. **SRS:** `P304`, `T4R3`, `T35R7`. |

---

## 3. Matriks Analisis Kesenjangan Terhadap Referensi Format

### A. `SRS_SumberPVC.docx` vs `Referensi SRS.docx`

| Aspek / Bagian | Status vs Referensi | Alasan & Tindak Lanjut |
|---|---|---|
| Kelengkapan Identitas Awal (Cover/Info Dokumen/Lembar Pengesahan/Riwayat Revisi/Daftar Isi/Gambar/Tabel) | **LEBIH BAIK DI KITA** | `SRS_SumberPVC` memiliki Informasi Dokumen, Lembar Pengesahan, Riwayat Revisi, Daftar Gambar, dan Daftar Tabel terstruktur; Referensi SRS hanya punya Daftar Isi & Daftar Gambar tanpa tabel identitas/riwayat revisi. **Pertahankan struktur kita**, tambahkan baris Riwayat Revisi `v2.0`. |
| BAB I (Purpose, Audience, Scope, Metode Pengumpulan) | **LEBIH BAIK DI KITA** | `SRS_SumberPVC` merinci audiens (Tabel 1.1), cakupan modul (Tabel 1.2), dan kegiatan Sprint 0 (Tabel 1.3). Tinggal perbarui jumlah modul/peran dan hapus rujukan `Sprint 0–5` lama. |
| BAB II (Perspective, Batasan/Asumsi, Product Functions, User Classes) | **OK** | Referensi SRS punya `Organitations` & `Operating Environment`, sedangkan kita memadukannya rapi di `Product Perspective` & `Batasan, Asumsi, Ketergantungan` serta `V.1–V.3`. Pertahankan struktur kita; perbarui ke **5 User Classes** + batasan foto bukti/pengesahan & 16 tabel. |
| BAB III.1 (Aturan Bisnis, KF per Modul, Matriks Hak Akses, Product Backlog) | **LEBIH BAIK DI KITA** | Referensi SRS memakai tabel matriks per fitur tanpa ID KF, BR, atau User Story Agile. Struktur `BR-xx`, `KF-01..KF-32+`, `Tabel 3.7` (Matriks Akses), dan `Tabel 3.8` (`Product Backlog & User Stories`) jauh lebih kuat untuk proyek Scrum. **Pertahankan format**, tambah kolom `Kepala Gudang` & `Pimpinan` di Matriks Akses dan tambah baris `KF-33+`/`PB-33+`. |
| BAB III.2–III.3 (Use Case Diagram & Scenario) | **OK** | Pola diagram per peran + skenario terstruktur sudah setara dan lebih rapi dari Referensi SRS (Referensi memakai section Landscape untuk tabel besar, sedangkan kita memecah per aktor/UC di Portrait). **Pertahankan**, tambah diagram & skenario untuk Pimpinan/Kepala Gudang, Ketidakhadiran, Koreksi, Lupa Sandi. |
| BAB III.4–III.7 (KNF: Performance, Safety, Quality, Legal/Privasi) | **LEBIH BAIK DI KITA** | Sudah memuat `Tabel 3.23–3.26` yang jelas; tambahkan kebutuhan privasi/retensi foto tanda tangan & bukti pendukung serta proteksi cooldown/CAPTCHA. |
| BAB IV & V (Data & Interface) + Lampiran A–C | **LEBIH BAIK DI KITA** | Ada ERD + Kamus Entitas + I/O + Hardware/Software/Comm Interface + Backlog Issues + Ketertelusuran + Glosarium. Pertahankan utuh dan mutakhirkan ke versi final. |

### B. `SDD_SumberPVC.docx` vs `Referensi SDD.docx`

| Aspek / Bagian | Status vs Referensi | Alasan & Tindak Lanjut |
|---|---|---|
| Judul & Bagian Awal + Konvensi Penandaan | **LEBIH BAIK DI KITA** | Punya konvensi penanda (`[KODE]`, `[SRS]`, `[CH]`, `[WBS]`, `[SPR]`), pembaca, modul, dan struktur IEEE 1016 jauh lebih rapi. Perbaiki `Tabel 1` (tambah `v2.0`) dan `Tabel 5–6` (K5). |
| BAB I–II (Arsitektur: Overview, Context, Layered, Client-Server, RBAC, Tech Stack) | **LEBIH BAIK DI KITA** | Referensi SDD hanya punya `System Overview` singkat dan langsung lompat ke Use Case; `SDD_SumberPVC` sudah lengkap (Monolith Laravel+React, 5 Layer, Client-Server, RBAC, Stack). **Pertahankan**, mutakhirkan ke **5 peran**, **CheckRole** (bukan Spatie), & versi aktual `composer.json`/`package.json`. |
| BAB III (Functional, Use Case, Flowmap, Flowchart, Activity, Sequence, State Machine, Pseudocode) | **OK** | Sangat lengkap dibanding Referensi (Referensi tidak memiliki Flowmap, Flowchart, maupun Pseudocode!). **Perbaiki** penamaan subbab yang menyebut `Laporan KP`, tambah Activity/Sequence/State Machine/Pseudocode untuk fitur baru. |
| BAB IV (ERD, Class Diagram, Logical & Physical Design, Schema, Data Dictionary, Relations/Constraints) | **OK** | Lebih lengkap dari Referensi SDD. **Selesaikan** inkonsistensi `9 entitas vs 10 tabel` ke **16 tabel migration & 13 Model Eloquent aktual**, perbarui ERD Chen + Class Diagram + Kamus Data seluruh tabel baru. |
| BAB V (User Interface `5.1–5.18`) | **OK (KURANG SUBBAB BARU)** | Format sudah seragam (`gambar -> sumber -> tabel deskripsi 9 baris -> narasi`) — jauh lebih sistematis daripada Referensi SDD yang hanya menaruh screenshot berderet. **Tambahkan `5.19–5.22`** di akhir BAB V agar nomor `5.2–5.18` tidak bergeser! |
| BAB VI (Component Diagram, Backend/Frontend/DB Components, Libraries, Deployment, HW/SW/Comm) | **LEBIH BAIK DI KITA** | Referensi SDD hanya punya Deployment Diagram tanpa Component Diagram maupun rincian modul. **Pertahankan**, mutakhirkan daftar Controller/Service/Pages, Library, dan Deployment (Vercel + lokal). |
| Lampiran `1–4` & Matriks Cakupan Kuliah IEEE 1016 / UML 2.5 | **KURANG DI KITA (Matriks IEEE 1016)** | SDD sudah punya Lampiran `1–4` yang baik, namun belum memiliki **matriks pemetaan 6 area fokus kuliah** (Desain Abstrak, Arsitektur, Proses & Algoritma, Data, UI, Komponen & Deploy) ke bab SDD serta rincian spesifikasi method/parameter/return untuk Unit/Integration Test. **Tambahkan matriks 6 area fokus ini di Lampiran 4 atau Lampiran baru** sesuai instruksi! |
