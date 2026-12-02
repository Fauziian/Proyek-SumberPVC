# Audit Standardisasi Judul & Verifikasi NIM — Dokumen Capstone Sumber-PVC

Tanggal audit: 2 Desember 2026

## 1. Judul Resmi Capstone (Final)
- **Sampul / Kapital Penuh (tanpa akhiran `(SUMBER-PVC)`):**
  `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT`
- **Teks Biasa / Tabel:**
  `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit` (nama pendek di badan teks tetap **Sumber-PVC**).

---

## 2. Daftar Penggantian Judul & Nama Sistem (Kata "Operasional" Dihapus sebagai Nama Sistem)

| Berkas / Aset | Lokasi | Sebelum | Sesudah |
|---|---|---|---|
| `SDD_SumberPVC_v2.docx` | Sampul (`TX2`, `TX3` — Shape & VML fallback) | `SISTEM INFORMASI OPERASIONAL PADA SUMBER PVC OUTSOLE TALI JEPIT (SUMBER-PVC)` | `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT` |
| `SDD_SumberPVC_v2.docx` | Tabel Informasi Dokumen (`T00R1C1`) | `Sumber-PVC: Sistem Informasi Operasional pada Sumber PVC Outsole Tali Jepit` | `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit` |
| `SDD_SumberPVC_v2.docx` | `P019`, `P064` (Gambar 1), `P065` | `Sistem Informasi Operasional Sumber PVC` / `Sumber-PVC` | `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit` |
| `SDD_SumberPVC_v2.docx` | Lampiran 3 (`T103R13` — Judul sistem) | Memakai judul SRS `"Sistem Informasi Operasional..."` | Ditandai **TERSELESAIKAN**: judul resmi diterapkan ke seluruh 4 dokumen & diagram |
| `SDD_SumberPVC_v2.docx` | `T02` (Riwayat Perubahan) & `docProps` | `SDD Sumber-PVC` | Baris `v2.1 (2 Desember 2026)` + metadata `core.xml`/`app.xml` diselaraskan |
| `SRS_SumberPVC_v2.docx` | Sampul (`T00R0C0`) | `SISTEM INFORMASI OPERASIONAL PADA SUMBER PVC OUTSOLE TALI JEPIT (SUMBER-PVC)` | `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT` |
| `SRS_SumberPVC_v2.docx` | Tabel Info Dokumen (`T01R1C1`) | `Sumber-PVC: Sistem Informasi Operasional pada Sumber PVC Outsole Tali Jepit` | `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit` |
| `SRS_SumberPVC_v2.docx` | `P086`, `P292` (Daftar Pustaka), `T03`, `docProps` | `sistem informasi operasional...` / `Sistem Operasional pada Sumber PVC` | `sistem informasi administrasi kepegawaian dan persediaan barang jadi...`, baris riwayat `v2.1` + `core.xml`/`app.xml` |
| `Project_Charter_SumberPVC_Agile_v2.docx` | `T00R0C1` (Nama Proyek) & `T00R8C1` (Objective 1) | `Sistem Informasi Operasional pada Sumber PVC Outsole Tali Jepit` & `sistem informasi operasional berbasis web` | `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit` |
| `Project_Charter_SumberPVC_Agile_v2.docx` | Baris Riwayat Revisi & `docProps` | Belum ada baris v2.1; metadata kosong | Ditambah baris `Riwayat Perubahan Dokumen (v2.1)` + `core.xml`/`app.xml` |
| `WBS Sumber PVC Berbasis Sprint_v2.docx` | `P02` (Subjudul Sampul) & `docProps` | `SUMBER-PVC: SISTEM INFORMASI OPERASIONAL PADA SUMBER PVC OUTSOLE TALI JEPIT` | `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT` + `core.xml`/`app.xml` |
| `SDD_Context_Diagram.drawio` & `.png` | Node pusat diagram | `Sistem Informasi Operasional Sumber PVC` | `Sistem Informasi Administrasi Kepegawaian & Persediaan Barang Jadi (Sumber-PVC)` |
| `ERD_Lengkap.drawio` & `.png` | Judul atas diagram ERD (`SDD` G62 & `SRS` G4.1) | `ERD Sistem Informasi Operasional Sumber PVC (16 Entitas Domain)` | `ERD Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit (16 Entitas Domain)` |
| Google Sheet `Sprint_SumberPVC` | `DASHBOARD!B2` | `Sumber-PVC - Sistem Informasi Manajemen Pabrik Outsole PVC (Produksi, Penggajian & Gudang)` | `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit (Sumber-PVC)` |

---

## 3. Kata `"operasional"` yang Dipertahankan (Kata Sifat Sah, Bukan Nama Sistem)

Seluruh kemunculan di bawah ini diverifikasi merujuk pada kata sifat aktivitas/lingkungan pabrik (bukan judul atau nama sistem) sehingga sengaja dipertahankan:
- **`SDD_SumberPVC_v2.docx`:**
  - `P054` (*alur operasional*), `P087` (*catatan operasional Vercel*), `P111` & `P607` (*lima peran operasional*), `P252` & `P368` (*proses operasional inti*), `P546`, `T12R5C1`, `T47R17C2`, `T90R8C2` (*tabel domain operasional*), `P581` (*parameter operasional kehadiran*), `P789` (*pengawasan operasional*), `T07R4C1` (*penjadwalan operasional*), `T13R6C1` (*Zona waktu WIB untuk operasional*), `T17R12C3` (*Antarmuka operasional pabrik*), `T90R3C2` (*ringkasan operasional*), `T102R35C2` (*pengesahan operasional HR & mitra*).
- **`SRS_SumberPVC_v2.docx`:**
  - `P116` (*Empat fungsi operasional terlibat*), `P130` (*lima kelas pengguna operasional*), `P202` (*5 peran operasional*), `P231` (*16 tabel domain operasional*), `T08R4C1` & `T08R7C1` (*tutup operasional 24 Desember 2026*), `T10R6C2` (*bukan akun operasional harian*), `T46R3C1` (*Semua peran operasional*).
- **`Project_Charter_SumberPVC_Agile_v2.docx`:**
  - `T00R7C1` (*tata kelola operasionalnya*), `T00R14C1` (*Lingkungan Operasional* sebagai subbutir kendala teknis).
- **`WBS Sumber PVC Berbasis Sprint_v2.docx`:**
  - `T00R55C1` & `T01R55C1` (*panduan visual operasional*), `T00R57C1` & `T01R57C1` (*monitoring operasional pasca deployment*).
- **Google Sheet `Sprint_SumberPVC`:**
  - `RISK REGISTER` baris `RISK-04` (*jam operasional pengiriman pabrik*), `TASK BOARD` `TASK-052` (*panduan visual operasional*).

---

## 4. Audit NIM Anggota Tim (Ketidakcocokan Lintas Dokumen)

| Anggota Tim | `Laporan_KP_Sumber-PVC_Final.docx` (Resmi Bertanda Tangan) | Google Sheet `TEAM & ROLES`, Sampul `SRS`, Sampul & Pengesahan `SDD` | Catatan Historis Lampiran 3 `SDD` (`PK-33` — Merujuk Charter Awal) | Status & Penanganan |
|---|---|---|---|---|
| **Rifqi Fauzi Anwar** | **`2350081079`** *(juga tercantum pada gambar tanda tangan `Charter` hal. 7)* | `250081079` | `2350081079` | **Bukti kuat KP & Charter**: `2350081079` (angkatan 2023). Selisih dicatat di `PK-33` / Lampiran 3 SDD. |
| **Rizky Ramadhan** | *(tidak tercantum di KP)* | `250081080` | `2350081080` | Belum ada bukti terpisah di repositori untuk konfirmasi 9 vs 10 digit -> `[PERLU DIISI: konfirmasi NIM]` |
| **Haerul Rahman Nuryadin** | *(tidak tercantum di KP)* | `250081089` | `2350081089` | Belum ada bukti terpisah di repositori untuk konfirmasi 9 vs 10 digit -> `[PERLU DIISI: konfirmasi NIM]` |
| **Ahmad Faiz Zaenuddin** | **`2350081085`** | `235008185` | `2350081085` | **Bukti kuat KP**: `2350081085` (angka `0` sebelum `85` terpotong pada Sheet/SRS/SDD). |

> **Rekomendasi tindakan sebelum cetak final:** Konfirmasi keempat NIM 10 digit (`2350081079`, `2350081080`, `2350081089`, `2350081085` — sesuai pola angkatan 2023 pada email `@if.unjani.ac.id` dan bukti resmi KP) lalu selaraskan sampul `SRS`, sampul & pengesahan `SDD`, serta tab `TEAM & ROLES` Google Sheet `Sprint_SumberPVC`. Pencatatan resmi ketidakcocokan telah dimasukkan pada `SDD_SumberPVC_v2.docx` Lampiran 3 baris 15 dengan penanda `[PERLU DIISI: konfirmasi NIM]`.
