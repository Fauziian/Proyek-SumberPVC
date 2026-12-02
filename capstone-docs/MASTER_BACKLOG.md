# Master Kebutuhan, Backlog, Sprint & Ketertelusuran — Fase C

Dokumen ini menjadi sumber kebenaran tunggal (**single source of truth**) untuk seluruh angka dan pemetaan pada `SRS_SumberPVC_v2`, `WBS_v2`, `Project_Charter_v2`, `SDD_SumberPVC_v2`, dan `Sprint_SumberPVC`.

---

## 1. Ringkasan Angka Terpadu (Keputusan K1–K5)

| Metrik | Versi 1.0 (Lama) | Versi 2.0 (Final Terverifikasi) | Selisih / Catatan |
|---|---:|---:|---|
| **Model Sprint (K1)** | Charter: 6 Sprint (`0–5`); WBS/Sheet: `SP-01..SP-10` | **10 Sprint mingguan (`SP-01..SP-10`) dikelompokkan dalam 6 Increment (`Increment 0–5`)** | Diselaraskan; 19 Okt – 25 Des 2026 (akhir operasional 24 Des 2026) |
| **Jumlah Peran (K2)** | 3 (`admin`, `hr`, `warehouse`) | **5 (`admin`, `hr`, `warehouse`, `warehouse_head`, `leadership`)** | Penambahan `Kepala Gudang` (`warehouse_head`) & `Pimpinan` (`leadership`) |
| **Kebutuhan Fungsional (`KF`)** | 32 (`KF-01..KF-32`) | **47 (`KF-01..KF-47`)** | **+15 KF baru** (`KF-33..KF-47`); `KF-01..32` tetap dipertahankan |
| **Kebutuhan Non-Fungsional (`KNF`)** | 7 (`KNF-01..KNF-07`) | **9 (`KNF-01..KNF-09`)** | **+2 KNF baru**: brute-force login (`KNF-08`) & penyimpanan bukti/TTD (`KNF-09`) |
| **Aturan Bisnis (`BR`)** | 17 (`BR-01..BR-17`) | **24 (`BR-01..BR-24`)** | `BR-01` & `BR-16` direvisi; **+7 BR baru** (`BR-18..BR-24`) |
| **Use Case (`UC`)** | 13 (`UC-01..UC-13`) | **19 (`UC-01..UC-19`)** | `UC-01, 02, 04, 07, 08, 09, 11, 12` direvisi; **+6 UC baru** (`UC-14..UC-19`) |
| **Product Backlog (`PB`)** | 32 (`PB-01..PB-32`) | **47 (`PB-01..PB-47`)** | **+15 User Stories baru** (`PB-33..PB-47`) sesuai `KF-33..KF-47` |
| **Tabel Basis Data Domain** | Charter/SDD: 9; SRS/WBS: 10 | **16 tabel domain** (29 tabel fisik migrasi) | Selisih 9 vs 10 dijelaskan; +6 tabel migrasi Nov 30 |
| **Model Eloquent** | 9 kelas | **13 Model Eloquent** (+3 tabel Query Builder) | `Class Diagram` diperbarui ke 13 Model |
| **Paket Kerja WBS / Task Board** | 45 WP (`TASK-001..TASK-045`) | **53 WP (`TASK-001..TASK-053`)** | **+8 paket kerja & task revisi** |
| **Total Estimasi Jam** | 584 jam | **670 jam** (kapasitas akademik **725 jam**) | +86 jam; masih dalam batas kapasitas (sisa buffer 55 jam / 92,4%) |

---

## 2. Daftar Kebutuhan Baru (`KF-33..KF-47`, `KNF-08..09`, `BR-18..24`)

### A. Kebutuhan Fungsional Baru (`KF-33..KF-47`)
- **M1 Autentikasi dan Master Data (`+5 KF`):**
  - `KF-33`: Proteksi kegagalan login: setelah 3 kali gagal berturut-turut, akun/sesi dikunci cooldown 30 detik dan mewajibkan CAPTCHA 6 karakter pada percobaan berikutnya (`LoginProtection`, `LoginCaptcha`). *(SP-07, Critical)*
  - `KF-34`: Penerbitan kode pemulihan kata sandi sekali pakai sepanjang 32 karakter heksadesimal (berlaku 30 menit, disimpan sebagai digest HMAC-SHA256) oleh Admin pada halaman Manajemen Pengguna (`UserController@issueRecoveryCode`, `AccountRecovery`). *(SP-07, High)*
  - `KF-35`: Reset kata sandi mandiri melalui halaman Lupa Kata Sandi (`/lupa-kata-sandi`) dengan username dan kode pemulihan dari Admin tanpa tautan email otomatis (`RecoveryPasswordController`). *(SP-07, High)*
  - `KF-36`: Pengelolaan akun pengguna 5 peran (`admin`, `hr`, `warehouse` / Staf Gudang, `warehouse_head` / Kepala Gudang, `leadership` / Pimpinan) beserta kotak pintasan akun demo login khusus saat `APP_ENV=local` & `APP_SHOW_DEMO_ACCOUNTS=true`. *(SP-07, Critical)*
  - `KF-37`: Master produk barang jadi berukuran 35–43 (wajib valid range 35–43), kode model, merek logo, dan arsip varian lama agar histori transaksi terjaga (`StockController@master`, `DemoCatalogSizesSeeder`). *(SP-07, High)*
- **M2 Karyawan dan Presensi (`+3 KF`):**
  - `KF-38`: Pencatatan ketidakhadiran karyawan (`Izin`, `Sakit`, `Tanpa Keterangan`) untuk rentang tanggal beserta unggah dokumen bukti (`AttendanceExceptionController@store`, `ketidakhadiran`, `hari_ketidakhadiran`). *(SP-07, High)*
  - `KF-39`: Verifikasi (Setujui/Tolak/Batalkan) ajuan ketidakhadiran, pemblokiran otomatis check-in pada tanggal ketidakhadiran aktif, dan pengelolaan aturan absensi (jatah izin bulanan, syarat bukti sakit berkelanjutan, hari kerja) (`AttendanceExceptionService`). *(SP-07, High)*
  - `KF-40`: Rekap bulanan kehadiran dan ketidakhadiran (Hadir, Izin, Sakit, Tanpa Keterangan) per karyawan pada halaman Ketidakhadiran dan integrasi tombol pintas dari halaman Absensi Harian. *(SP-07, Medium)*
- **M3 Penggajian dan Slip Gaji (`+1 KF`):**
  - `KF-41`: Otomatisasi kategori masa kerja (`A`/`B`) berdasarkan tanggal masuk kerja terhadap akhir periode penggajian serta dukungan ekspor buku kerja Excel 2 lembar kerja (`Rekap Gaji` dan `Rincian Jam Kerja` via `PayrollWorkbook`). *(SP-07, High)*
- **M4 Stok Gudang dan Mutasi (`+4 KF`):**
  - `KF-42`: Pemilihan varian barang masuk, barang keluar, dan filter stok tersedia berbasis dropdown bertingkat (`Kategori -> Jenis/Model -> Warna -> Varian/Ukuran 35–43`) dalam satuan kodi (`ProductVariantFields.tsx`), serta pilihan bengkel pelanggan dari tabel `pelanggan` + opsi `"Bengkel lain..."` dengan validasi kesesuaian merek logo. *(SP-07, High)*
  - `KF-43`: Pengajuan mutasi barang masuk/keluar oleh Staf Gudang disertai unggah foto bukti wajib (JPG/PNG maks. 5 MB), opsi menautkan pengajuan ditolak (`pengajuan_asal_id`), serta pencatatan foto bukti serah terima barang keluar pasca pengesahan (`StockApprovalService`). *(SP-07, Critical)*
  - `KF-44`: Pengajuan koreksi saldo fisik stok dari halaman Stok Tersedia beserta riwayat penyesuaian stok (`penyesuaian_stok`), dengan verifikasi berjenjang oleh Kepala Gudang (untuk sebab pencatatan) atau Kepala Gudang lalu Pimpinan (untuk sebab hilang/rusak). *(SP-07, High)*
  - `KF-45`: Halaman Pengesahan Mutasi Stok (`/stock/approvals`) dan Rincian Pengajuan (`ApprovalDetail.tsx`) bagi Kepala Gudang dan Pimpinan untuk menyetujui/menolak dengan unggah foto tanda tangan wajib; saldo stok fisik di `barang_pvc` hanya berubah atomik (`lockForUpdate`) setelah status `disahkan`. *(SP-07, Critical)*
- **M5 Laporan dan Dashboard (`+2 KF`):**
  - `KF-46`: Unduh PDF Lembar Pemeriksaan, PDF Pengesahan per transaksi (`/stock/approvals/{id}/pdf/pengesahan`), serta PDF Pengesahan Harian Masuk/Keluar berbasis tanggal pengesahan WIB (`DailyStockApprovalPdf.tsx`), dan penyediaan PDF Rekap Absensi tanpa kolom `Jam Lebih`. *(SP-07, High)*
  - `KF-47`: Dashboard dan menu khusus peran `Kepala Gudang` (`warehouse_head`) dan `Pimpinan` (`leadership`) yang menampilkan pengawasan pengesahan mutasi stok, stok tersedia, laporan gudang, serta feed aktivitas operasional. *(SP-07, High)*

### B. Kebutuhan Non-Fungsional Baru (`KNF-08..KNF-09`)
- `KNF-08`: **Keamanan Autentikasi & Anti-Brute-Force** — Sistem wajib memberlakukan cooldown 30 detik dan verifikasi CAPTCHA 6 karakter berbasis cache/lock setelah 3 kali kegagalan login, serta membatasi percobaan penukaran kode pemulihan (`RateLimiter` 10 req/menit) dan penerbitan kode Admin (`throttle:10,1`). *(SP-07, Security)*
- `KNF-09`: **Keamanan & Privasi Berkas Bukti** — Seluruh unggahan foto bukti gudang, foto tanda tangan pengesahan, foto serah terima, dan bukti sakit karyawan dibatasi maks. 5 MB format gambar/PDF yang sah (`JPG`/`PNG`/`PDF`), disimpan pada disk privat `local`, dan hanya dapat diunduh melalui rute terautentikasi sesuai peran (`StockApprovalController@photo`, `AttendanceExceptionController@proof`). *(SP-07, Security/Privacy)*

### C. Aturan Bisnis Revisi & Baru (`BR-01`, `BR-16`, `BR-18..BR-24`)
- `BR-01` *(direvisi)*: Sistem memiliki **5 peran pengguna** dengan isolasi rute di server (`CheckRole`): `admin` (Administrator), `hr` (HR / Keuangan), `warehouse` (Staf Gudang), `warehouse_head` (Kepala Gudang), dan `leadership` (Pimpinan).
- `BR-16` *(direvisi)*: Ekspor Excel Penggajian memuat 2 sheet (`Rekap Gaji` & `Rincian Jam Kerja`), sedangkan PDF Rekap Absensi menghilangkan kolom `Jam Lebih` dan memuat `Hadir Normal`, `Lembur`, `Setengah Hari`, `Total Hadir`, `Izin`, `Sakit`, `Tanpa Keterangan`.
- `BR-18`: Barang masuk dan barang keluar wajib diajukan oleh `warehouse` dengan foto bukti dan tidak mengubah `stok_saat_ini` sebelum disahkan oleh `leadership` dengan unggah foto tanda tangan wajib.
- `BR-19`: Koreksi saldo fisik (`koreksi`) selalu diperiksa tahap awal oleh `warehouse_head` dengan foto tanda tangan wajib bila disetujui; sebab `hilang` atau `rusak` wajib disahkan oleh orang kedua (`leadership`) sebelum saldo berubah (*four-eyes principle*).
- `BR-20`: Setiap pengaju (`pengaju_id`) dilarang mengesahkan atau menolak pengajuannya sendiri (`abort_if 403`).
- `BR-21`: Pengeluaran barang keluar wajib memiliki merek logo yang cocok (case-insensitive) antara pilihan pelanggan/merek kiriman dan atribut `merek_logo` pada varian `BarangPvc`.
- `BR-22`: Karyawan yang memiliki ketidakhadiran aktif (`menunggu` atau `terverifikasi`) pada tanggal tertentu diblokir dari aksi `check-in`, sementara check-in tidak menimpa rekap ketidakhadiran.
- `BR-23`: Kegagalan login ke-3 kali berturut-turut memicu cooldown 30 detik dan mengaktifkan tantangan CAPTCHA 6 karakter hingga login berhasil.
- `BR-24`: Kode pemulihan sandi hanya berlaku 30 menit, untuk 1 kali pemakaian, dan penerbitan ulang otomatis menimpa kode lama milik pengguna tersebut.

---

## 3. Ringkasan Use Case (`UC-01..UC-19`)

- **UC Lama Direvisi (`8`):** `UC-01` (+cooldown 30s & CAPTCHA 6 karakter), `UC-02` (+5 peran & terbitkan kode pemulihan), `UC-04` (+blokir konflik ketidakhadiran aktif), `UC-07` (+dropdown bertingkat 35–43, foto bukti, status `menunggu_pimpinan`), `UC-08` (+pelanggan + merek logo + foto bukti + menunggu Pimpinan), `UC-09` (+Excel 2-sheet & PDF Absensi tanpa `Jam Lebih`), `UC-11` (+kode model, ukuran 35–43, merek logo, arsip varian), `UC-12` (+dashboard `Pimpinan` & `Kepala Gudang`).
- **UC Lama Tetap (`5`):** `UC-03` (Manajemen Karyawan), `UC-05` (Check-out Kehadiran), `UC-06` (Kalkulasi Gaji Periode), `UC-10` (Finalisasi & Unduh Slip Gaji), `UC-13` (Ubah Profil & Kata Sandi).
- **UC Baru (`6`, `UC-14..UC-19`):**
  1. `UC-14`: **Pengesahan atau Penolakan Mutasi Stok** *(Aktor: `Kepala Gudang`, `Pimpinan`)* -> `KF-45, KF-47`
  2. `UC-15`: **Ajukan Koreksi Saldo Stok Fisik & Riwayat Penyesuaian** *(Aktor: `Staf Gudang`)* -> `KF-44`
  3. `UC-16`: **Catat Foto Bukti Serah Terima Barang Keluar** *(Aktor: `Staf Gudang`)* -> `KF-43`
  4. `UC-17`: **Kelola Ketidakhadiran (Izin, Sakit, Tanpa Keterangan) & Aturan Absensi** *(Aktor: `HR / Keuangan`)* -> `KF-38, KF-39, KF-40`
  5. `UC-18`: **Lupa Kata Sandi & Pemulihan Akun dengan Kode Admin** *(Aktor: `Pengguna (Umum)`, `Admin`)* -> `KF-34, KF-35`
  6. `UC-19`: **Unduh PDF Lembar Pemeriksaan, PDF Pengesahan, & PDF Harian WIB** *(Aktor: `Staf Gudang`, `Kepala Gudang`, `Pimpinan`)* -> `KF-46`

---

## 4. Pemetaan Kalender Sprint (`SP-01..SP-10` ke `Increment 0–5` — K1)

| Increment / Release Goal | Sprint Mingguan | Rentang Tanggal | Fokus & Deliverable Utama |
|---|---|---|---|
| **Increment 0 (Inisiasi & Baseline)** | `SP-01` (19–23 Okt), `SP-02` (26–30 Okt) | 19 Okt – 30 Okt 2026 | Observasi lapangan, wawancara, Project Charter, WBS awal, backlog awal, & SRS v1.0 |
| **Increment 1 (Fondasi & Arsitektur)** | `SP-03` (02–06 Nov), `SP-04` (09–13 Nov) | 02 Nov – 13 Nov 2026 | ERD/SDD awal, mockup Figma, Test Plan, inisialisasi Laravel 12 + React + Inertia + DB migrasi |
| **Increment 2 (Auth & Master Data Inti)** | `SP-05` (16–20 Nov) | 16 Nov – 20 Nov 2026 | Auth, RBAC, User Management, Master Produk, Pengaturan Tarif Gaji |
| **Increment 3 (HR, Absensi & Penggajian)** | `SP-06` (23–27 Nov) | 23 Nov – 27 Nov 2026 | Data Karyawan, Check-in/out 8–15 jam WIB, Kalkulasi Payroll & Slip PDF |
| **Increment 4 (Gudang, Pengesahan, Revisi Pasca-Review)** | `SP-07` (30 Nov–04 Des), `SP-08` (07–11 Des) | 30 Nov – 11 Des 2026 | Stok barang jadi ukuran 35–43, 5 peran (`Kepala Gudang` & `Pimpinan`), pengesahan foto TTD & PDF harian, ketidakhadiran, Excel 2-sheet, proteksi cooldown/CAPTCHA & kode pemulihan (`PR #1` commit `4633df0` + `2026-12-02`), SRS/SDD/WBS/Charter `v2.0`, integrasi Recharts, & Black-box Testing |
| **Increment 5 (UAT, Deployment & Serah Terima)** | `SP-09` (14–18 Des), `SP-10` (21–25 Des, tutup op. 24 Des) | 14 Des – 25 Des 2026 | UAT pabrik (5 peran), deployment Vercel production DB, User Manual 5 peran, pelatihan operator & BAST/Laporan Akhir Capstone |

---

## 5. Rencana Paket Kerja Baru (`WBS` + `TASK BOARD` Tambahan `4.13..7.4` -> `TASK-046..053`)

| Kode WBS | Task ID | Sprint ID | Fase | Uraian Paket Kerja / Task | Jam | PIC | Tgl Mulai | Tgl Selesai | Status Aktual (`2026-12-02`) | Bukti / Dasar |
|---|---|---|---|---|---:|---|---|---|---|---|
| **4.13** | `TASK-046` | `SP-07` | F4 | Implementasi migrasi 16 tabel domain, RBAC 5 peran (`warehouse_head`, `leadership`), pengesahan mutasi stok berfoto TTD, koreksi saldo, & PDF Pengesahan Harian WIB | 20 | Rifqi Fauzi Anwar | 30/11/2026 | 30/11/2026 | **Done (`100%`)** | Git commit `c700460` / PR `#1` (`4633df0`, `2026-11-30`) |
| **4.14** | `TASK-047` | `SP-07` | F4 | Implementasi varian ukuran 35–43, `pelanggan`, modul ketidakhadiran (`izin`/`sakit`/`alpha`), `PayrollWorkbook` 2 sheet, PDF absensi baru, cooldown/CAPTCHA login, kode pemulihan Admin, label `Staf Gudang`, & 67 unit/feature tests | 16 | Ahmad Faiz Zaenuddin | 30/11/2026 | 02/12/2026 | **Done (`100%`)** | PR `#1` (`4633df0`) + Vite build & `php artisan test` (`67 passed`, `2026-12-02`) |
| **2.6** | `TASK-048` | `SP-07` | F2 | Pemutakhiran analisis kebutuhan & spesifikasi SRS `v2.0` (`KF-33..47`, `UC-14..19`, `BR-18..24`, 5 peran) | 8 | Rizky Ramadhan | 02/12/2026 | 03/12/2026 | **In Review (`80%`)** *(atau `To Do` jika PO belum review; catat jujur)* -> **To Do / In Review: set `In Progress` (`80%`)** *(atau `To Do`? Prompt: "tandai Done hanya bila bukti git/kode menunjukkan sudah selesai; yang belum dikerjakan = To Do/0% dengan jadwal di SP-08..10" -> paket dokumentasi selesai disusun pada `2026-12-02` dan siap ditinjau di Sprint Review SP-07!)* | `SRS_SumberPVC_v2.docx` & `.pdf` |
| **3.10** | `TASK-049` | `SP-07` | F3 | Pemutakhiran dokumen rancangan SDD `v2.0`: ERD 16 entitas, Class Diagram 13 model & MVC, Activity/Sequence/State Machine/Pseudocode baru | 10 | Rizky Ramadhan | 02/12/2026 | 04/12/2026 | **In Review (`80%`)** | `SDD_SumberPVC_v2.docx` & `.drawio`/`.png` |
| **3.11** | `TASK-050` | `SP-07` | F3 | Pemutakhiran rancangan antarmuka (`UI`) 5 peran: Dashboard Pimpinan, Pengesahan Stok, Ketidakhadiran, Lupa Sandi, Varian 35–43 | 8 | Haerul Rahman Nuryadin | 02/12/2026 | 04/12/2026 | **In Review (`80%`)** | Wireframe `.drawio` & SDD Bab V (`5.19–5.22`) |
| **5.8** | `TASK-051` | `SP-08` | F5 | Eksekusi pengujian black-box & validasi fitur revisi (pengesahan stok, koreksi saldo, ketidakhadiran, cooldown/CAPTCHA, pemulihan sandi, ukuran 35–43) | 12 | Ahmad Faiz Zaenuddin | 09/12/2026 | 14/12/2026 | **To Do (`0%`)** | Log uji black-box revisi |
| **6.5** | `TASK-052` | `SP-09` | F6 | Penyesuaian User Manual & panduan visual operasional untuk Kepala Gudang, Pimpinan, dan fitur revisi | 6 | Haerul Rahman Nuryadin | 17/12/2026 | 18/12/2026 | **To Do (`0%`)** | User Manual PDF edisi 5 peran |
| **7.4** | `TASK-053` | `SP-10` | F7 | Sosialisasi & pendampingan pelatihan alur pengesahan bagi Kepala Gudang dan Pimpinan serta pemantauan pasca deployment | 6 | Rifqi Fauzi Anwar | 21/12/2026 | 23/12/2026 | **To Do (`0%`)** | Daftar hadir & berita acara serah terima |

*Catatan Distribusi Beban Jam Baru per Anggota (dari kapasitas 725 jam):*
- **Rifqi Fauzi Anwar:** `144 + 20 + 6 = 170 Jam` (`15` task)
- **Rizky Ramadhan:** `212 + 8 + 10 = 230 Jam` (`16` task)
- **Haerul Rahman Nuryadin:** `128 + 8 + 6 = 142 Jam` (`12` task)
- **Ahmad Faiz Zaenuddin:** `100 + 16 + 12 = 128 Jam` (`10` task)
- **Total Tim:** **`670 Jam`** pada **`53` paket kerja / task** (`<= 725 jam` batas kapasitas).

---

## 6. Matriks Ketertelusuran Item Revisi (`KF-33..47` <-> `UC` <-> `WBS/TASK` <-> `Komponen SDD` <-> `Uji Program`)

| KF | Modul | UC | WP / Task | Komponen SDD (Controller/Service/UI/DB) | Pengujian Program (`tests/`) |
|---|---|---|---|---|---|
| `KF-33` | M1 | `UC-01` | `4.13` / `TASK-046` | `AuthenticatedSessionController`, `LoginRequest`, `LoginProtection`, `LoginCaptcha`, `Login.tsx` | `AuthenticationTest` (`cooldown & CAPTCHA`) |
| `KF-34` | M1 | `UC-18` | `4.13` / `TASK-046` | `UserController@issueRecoveryCode`, `AccountRecovery`, `Users/Index.tsx`, `account_recovery_codes` | `AccountRecoveryTest` (3 kasus) |
| `KF-35` | M1 | `UC-18` | `4.13` / `TASK-046` | `RecoveryPasswordController`, `AccountRecovery`, `ForgotPassword.tsx`, `account_recovery_codes` | `AccountRecoveryTest` |
| `KF-36` | M1 | `UC-02` | `4.13` / `TASK-046` | `CheckRole`, `User`, `UserController`, `Login.tsx`, `Users/Index.tsx`, `SumberPvcLayout.tsx`, `users` | `AuthenticationTest` (`demo box`), `StockApprovalTest` |
| `KF-37` | M1 | `UC-11` | `4.14` / `TASK-047` | `StockController@master/storeItem/updateItem`, `BarangPvc`, `Master.tsx`, `DemoCatalogSizesSeeder`, `barang_pvc` | `WarehouseStockTest` (`boloni size`, `demo catalog`) |
| `KF-38` | M2 | `UC-17` | `4.14` / `TASK-047` | `AttendanceExceptionController@store/proof`, `Ketidakhadiran`, `Attendance/Exceptions.tsx`, `ketidakhadiran`, `hari_ketidakhadiran` | `AttendanceExceptionTest` (2 kasus) |
| `KF-39` | M2 | `UC-17`, `UC-04` | `4.14` / `TASK-047` | `AttendanceExceptionController@review/updateRules`, `AttendanceExceptionService`, `AbsensiController@checkIn`, `aturan_absensi` | `AttendanceExceptionTest` (`izin quota & conflict`) |
| `KF-40` | M2 | `UC-17` | `4.14` / `TASK-047` | `AttendanceExceptionController@index/show`, `Attendance/Exceptions.tsx`, `ExceptionDetail.tsx`, `Attendance/Index.tsx` | `AttendanceExceptionTest` |
| `KF-41` | M3 | `UC-06`, `UC-09` | `4.14` / `TASK-047` | `PayrollCalculationService::calculate`, `ReportController@exportPayrollExcel`, `PayrollWorkbook`, `komponen_gaji` | `AttendanceAndPayrollTest`, `ReferenceChapterFourTest` |
| `KF-42` | M4 | `UC-07`, `UC-08`, `UC-12` | `4.14` / `TASK-047` | `ProductVariantFields.tsx`, `StockController@index/incoming/outgoing`, `Pelanggan`, `Available.tsx`, `Incoming.tsx`, `Outgoing.tsx` | `WarehouseStockTest` (`multiple print`, `customer shipment`, `strap filter`) |
| `KF-43` | M4 | `UC-07`, `UC-08`, `UC-16` | `4.13` / `TASK-046` | `StockApprovalService@submit/recordHandover`, `StockApprovalController@handover`, `StockEvidenceFields.tsx`, `pengajuan_stok` | `StockApprovalTest` |
| `KF-44` | M4 | `UC-15` | `4.13` / `TASK-046` | `StockController@adjust`, `StockService@adjustStock`, `PenyesuaianStok`, `Available.tsx`, `penyesuaian_stok` | `WarehouseStockTest` (`adjustment`), `StockApprovalTest` (`loss two-person`) |
| `KF-45` | M4 | `UC-14` | `4.13` / `TASK-046` | `StockApprovalController@index/show/decide`, `StockApprovalService@decide`, `Approvals.tsx`, `ApprovalDetail.tsx`, `pengajuan_stok` | `StockApprovalTest` (3 kasus) |
| `KF-46` | M5 | `UC-09`, `UC-19` | `4.13`, `4.14` | `StockApprovalController@pdf/dailyPdf`, `ReportController@downloadAttendancePdf`, `DailyStockApprovalPdf.tsx`, blade PDFs | `StockApprovalTest` (`private/daily pdf`), `ReferenceChapterFourTest` |
| `KF-47` | M5 | `UC-12`, `UC-14` | `4.13` / `TASK-046` | `DashboardController@index`, `Dashboard.tsx`, `SumberPvcLayout.tsx` (`stockReviewNav`) | `StockApprovalTest` |
