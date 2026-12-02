# Fakta Teknis Master Program & Repositori (`sumber-pvc`) — Fase B

Tanggal verifikasi: 2026-12-02  
Sumber kebenaran: Kode program langsung pada repositori `https://github.com/Fauziian/PVC-Outsole.git` (commit `4633df0` + perbaikan label frontend `2026-12-02`) dan hasil eksekusi `php artisan test --testdox`.

---

## 1. Skema Basis Data Aktual (`28` Berkas Migrasi, `29` Tabel Fisik)

### Penjelasan Selisih "9 Entitas ERD vs 10 Tabel Migrasi" pada Dokumen Lama
1. Pada batch migrasi awal (`2026_08_13_*`), dibangun **9 tabel domain aplikasi** (`users`, `karyawan`, `absensi`, `setting_gaji`, `komponen_gaji`, `barang_pvc`, `barang_masuk`, `barang_keluar`, `notifikasi_stok`) ditambah tabel infrastruktur Laravel/Spatie (`cache`, `jobs`, `permission_tables`).
2. Pada batch kedua (`2026_09_04_020000_create_pelanggan_table.php`), ditambahkan tabel ke-10 yaitu **`pelanggan`**. Karena ERD awal pada purwarupa belum memasukkan `pelanggan`, muncul selisih antara "ERD 9 entitas" dan "10 tabel DB" (SRS Lampiran A No. 15, WBS 4.1, SDD PK-04).
3. Pada batch revisi terbaru (`2026_11_30_*`), ditambahkan **6 tabel domain baru** (`penyesuaian_stok`, `pengajuan_stok`, `ketidakhadiran`, `hari_ketidakhadiran`, `aturan_absensi`, `account_recovery_codes`) serta pembaruan kolom pada `users`, `barang_pvc`, `barang_masuk`, dan `barang_keluar`.
4. **Fakta final saat ini:** Terdapat **16 tabel domain operasional** (+ **13 tabel infrastruktur Laravel/Spatie**) = **29 tabel fisik** pada hasil `php artisan migrate`.

### Daftar Lengkap 16 Tabel Domain
1. **`users`** *(diubah)*: `id` (PK), `nama`, `username` (UNIQUE), `password`, `role` (`enum('admin','hr','warehouse','warehouse_head','leadership')`), `is_active` (bool default 1), `last_login_at` (timestamp nullable), `remember_token`, `created_at`, `updated_at`.
2. **`karyawan`**: `id` (PK), `nama`, `jabatan`, `tanggal_masuk` (date), `kategori_masa_kerja` (`A`/`B`, default `'A'`), `is_active` (bool), `id_pengguna` (FK nullable -> `users.id`, `ON DELETE SET NULL`), `created_at`, `updated_at`.
3. **`absensi`**: `id` (PK), `id_karyawan` (FK -> `karyawan.id`, `ON DELETE RESTRICT`), `tanggal` (date), `jam_masuk` (time), `jam_keluar` (time), `durasi_jam` (decimal(5,2)), `status_kehadiran`, `keterangan`, `shift`, `jam_normal` (decimal(5,2)), `jam_lembur` (decimal(5,2)), `sudah_pulang` (bool), `created_at`, `updated_at`. *Unique:* `(id_karyawan, tanggal)`.
4. **`aturan_absensi`** *(BARU)*: `id` (PK), `jatah_izin` (tinyint, default seed `2`), `sakit_wajib_bukti` (tinyint, default `2`), `sakit_perlu_tinjau` (tinyint, default `3`), `hari_kerja` (json, default `[1,2,3,4,5,6]`).
5. **`ketidakhadiran`** *(BARU)*: `id` (PK), `id_karyawan` (FK -> `karyawan.id`, `ON DELETE RESTRICT`), `jenis` (`izin`/`sakit`/`tanpa_keterangan`), `mulai` (date), `selesai` (date), `status` (`menunggu`/`terverifikasi`/`ditolak`/`dibatalkan`), `alasan`, `bukti` (varchar nullable), `dicatat_oleh`, `diputuskan_oleh`, `diputuskan_pada`, `catatan_keputusan`, `dibatalkan_oleh`, `dibatalkan_pada`, `alasan_batal`, `created_at`, `updated_at`. *Index:* `(id_karyawan, status, jenis)`.
6. **`hari_ketidakhadiran`** *(BARU)*: `ketidakhadiran_id` (PK komposit, FK -> `ketidakhadiran.id`, `ON DELETE CASCADE`), `tanggal` (PK komposit, date, INDEX).
7. **`setting_gaji`**: `id` (PK), `gaji_pokok_kategori_a`, `gaji_pokok_kategori_b`, `tarif_per_jam_kategori_a` (default `12000`), `tarif_per_jam_kategori_b` (default `17000`), `insentif_jam_lebih_pct`, `insentif_lembur_pct`, `potongan_setengah_pct`, `is_active`, `keterangan`, `created_at`, `updated_at`.
8. **`komponen_gaji`**: `id` (PK), `id_karyawan` (FK -> `karyawan.id`, `ON DELETE RESTRICT`), `periode` (varchar), `gaji_pokok`, `tunjangan`, `potongan`, `insentif_lembur`, `total_gaji`, `hari_hadir`, `hari_setengah`, `jam_lebih`, `jam_lembur`, `tarif_per_jam`, `total_jam_normal`, `rincian` (json), `status` (`draft`/`final`), `created_at`, `updated_at`. *Unique:* `(id_karyawan, periode)`.
9. **`barang_pvc`** *(diubah)*: `id` (PK), `nama_barang`, `kode_barang` (UNIQUE), `kategori` (`Tali Jepit`/`Outsole`/`Boloni Gunung`), `jenis`, `warna`, `kode_model` (INDEX), `ukuran` (smallint nullable), `ukuran_akhir` (smallint nullable), `merek_logo` (varchar nullable), `diarsipkan` (bool default 0), `satuan` (`kodi`), `stok_minimum`, `stok_saat_ini`, `keterangan`, `created_at`, `updated_at`.
10. **`barang_masuk`** *(diubah)*: `id` (PK), `id_barang` (FK -> `barang_pvc.id`, `ON DELETE CASCADE`), `referensi` (char(36) nullable), `tanggal` (date), `jumlah` (int), `pemasok`, `keterangan`, `created_at`, `updated_at`.
11. **`barang_keluar`** *(diubah)*: `id` (PK), `id_barang` (FK -> `barang_pvc.id`, `ON DELETE CASCADE`), `referensi` (char(36) nullable), `merek` (varchar nullable), `tanggal` (date), `jumlah` (int), `tujuan_penggunaan`, `keterangan`, `created_at`, `updated_at`.
12. **`notifikasi_stok`**: `id` (PK), `id_barang` (FK -> `barang_pvc.id`, `ON DELETE CASCADE`), `pesan`, `tanggal` (date), `is_read` (bool), `created_at`, `updated_at`.
13. **`pelanggan`** *(dibangun di migrasi `2026_09_04`, ditambah `merek` di `2026_11_30`)*: `id` (PK), `nama` (UNIQUE), `telepon`, `alamat`, `merek`, `is_active` (bool default 1), `created_at`, `updated_at`.
14. **`pengajuan_stok`** *(BARU)*: `id` (PK), `referensi` (char(36) UNIQUE), `pengajuan_asal_id` (FK self -> `pengajuan_stok.id`, `ON DELETE RESTRICT`), `pengaju_id` (FK -> `users.id`, `ON DELETE SET NULL`), `pengaju_nama`, `jenis` (`masuk`/`keluar`/`koreksi`), `status` (`menunggu_kepala`/`menunggu_pimpinan`/`disahkan`/`ditolak`, INDEX), `data` (json/text), `foto_bukti`, `foto_kepala`, `kepala_nama`, `kepala_id` (FK -> `users.id`), `diperiksa_kepala`, `foto_pimpinan`, `pimpinan_nama`, `pimpinan_id` (FK -> `users.id`), `diperiksa_pimpinan`, `foto_serah_terima`, `pencatat_serah_terima`, `dicatat_serah_terima`, `alasan_penolakan`, `disahkan_pada`, `created_at`, `updated_at`.
15. **`penyesuaian_stok`** *(BARU)*: `id` (PK), `id_barang` (FK -> `barang_pvc.id`, `ON DELETE RESTRICT`), `user_id` (FK -> `users.id`, `ON DELETE SET NULL`), `referensi` (char(36) nullable), `tanggal` (date), `saldo_sebelum` (int), `saldo_fisik` (int), `jumlah` (signed int), `alasan`, `created_at`, `updated_at`.
16. **`account_recovery_codes`** *(BARU)*: `user_id` (PK, FK -> `users.id`, `ON DELETE CASCADE`), `issued_by` (FK nullable -> `users.id`, `ON DELETE SET NULL`), `digest` (varchar 64), `expires_at` (timestamp nullable).

*13 Tabel Infrastruktur:* `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions`, plus 5 tabel Spatie (`permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` — tetap bermigrasi namun **tidak dipakai** oleh RBAC aktif).

---

## 2. Model, Controller, Service, Middleware & FormRequest

### 13 Model Eloquent (`app/Models/`)
`User`, `Karyawan`, `Absensi`, `Ketidakhadiran` *(baru)*, `SettingGaji`, `KomponenGaji`, `BarangPvc`, `BarangMasuk`, `BarangKeluar`, `NotifikasiStok`, `Pelanggan` *(baru)*, `PengajuanStok` *(baru)*, `PenyesuaianStok` *(baru)*.  
*(3 tabel lain — `aturan_absensi`, `hari_ketidakhadiran`, `account_recovery_codes` — diakses via Query Builder `DB::table` di Service).*

### Mekanisme RBAC Sebenarnya (Penting)
- Meskipun `spatie/laravel-permission: ^6.25` ada di `composer.json` dan tabel migrasi Spatie ada, **`User` TIDAK memakai trait `HasRoles`**.
- RBAC nyata ditegakkan lewat **enum `users.role`** (`admin | hr | warehouse | warehouse_head | leadership`), helper `User::hasRole()` / `hasAnyRole()`, dan middleware alias `'role' => CheckRole::class` serta `'active' => EnsureUserIsActive::class` pada `bootstrap/app.php`.

### Controller Aktif (`13` Controller Ter-route: `10` Domain + `3` Auth) & Method Publik Utama
1. `Auth\AuthenticatedSessionController`: `create(Request, LoginProtection)`, `store(LoginRequest, LoginProtection)`, `destroy(Request)`.
2. `Auth\PasswordController`: `update(Request)`.
3. `Auth\RecoveryPasswordController` *(baru)*: `create(Request)`, `store(Request, AccountRecovery)`. *(Plus 7 scaffold Breeze yang tidak dirutekan di `routes/auth.php`).*
4. `DashboardController`: `index(Request)`.
5. `UserController`: `index(Request)`, `store(Request)`, `update(Request, User)`, `resetPassword(Request, User)`, `issueRecoveryCode(Request, User, AccountRecovery)` *(baru)*, `destroy(Request, User)`.
6. `KaryawanController`: `index()`, `store()`, `update()`, `destroy()`.
7. `AbsensiController`: `index(Request, AttendanceExceptionService)`, `checkIn(Request, AttendanceExceptionService)`, `checkOut()`, `destroy()`.
8. `AttendanceExceptionController` *(baru)*: `index()`, `store()`, `show()`, `review()`, `updateRules()`, `proof()`.
9. `PayrollController`: `index()`, `calculatePeriod()`, `show()`, `finalize()`, `downloadPdf()`, `settings()`, `updateSettings()`.
10. `StockController`: `master()`, `index()`, `storeItem()`, `updateItem()`, `destroyItem()`, `adjust()` *(baru)*, `incoming()`, `storeIncoming()`, `outgoing()`, `storeOutgoing()`, `weeklyReport()`, `exportStockReportExcel()`, `exportStockReportPdf()`, `notifications()`, `markAsRead()`, `readAllNotifications()`.
11. `StockApprovalController` *(baru)*: `index()`, `dailyPdf()`, `show()`, `decide()`, `handover()`, `photo()`, `pdf()`.
12. `ReportController`: `index()`, `exportPayrollExcel(Request, PayrollWorkbook)`, `exportStockExcel()`, `downloadAttendancePdf(Request, AttendanceExceptionService)`.
13. `ProfileController`: `edit()`, `update()`, `destroy()`.

### 8 Service & Layanan Pendukung (`app/Services/`)
1. `PayrollCalculationService`: `calculate()`, `generate()` (menggunakan `kategoriPadaTanggal($periodEnd)` otomatis).
2. `PayrollWorkbook` *(baru)*: `build()` — menghasilkan 2 sheet Excel (`Rekap Gaji` dan `Rincian Jam Kerja`).
3. `StockService`: `recordIncomingBatch()`, `recordOutgoingBatch()`, `recordIncoming()`, `recordOutgoing()`, `adjustStock()` *(baru)*, `checkAndNotifyStock()`.
4. `StockApprovalService` *(baru)*: `submit()`, `decide()`, `recordHandover()`.
5. `AttendanceExceptionService` *(baru)*: `rules()`, `saveRules()`, `forDate()`, `approvedMonthly()`, `submit()`, `review()`, `days()`, `metrics()`.
6. `LoginProtection` *(baru)*: `MAX_FAILURES = 3`, `COOLDOWN = 30`, `scope()`, `state()`, `fail()`, `clear()`, `view()`, `verifyCaptcha()`.
7. `LoginCaptcha` *(baru)*: `issue()`, `verify()`, `createCode()` (6 karakter alfanumerik aman).
8. `AccountRecovery` *(baru)*: `issue()`, `reset()` (kode 32-hex berlaku 30 menit, digest HMAC-SHA256 sekali pakai).

---

## 3. Matriks Hak Akses 5 Peran (`routes/web.php` & `SumberPvcLayout.tsx`)

| Fitur / Rute | `admin` | `hr` | `warehouse` | `warehouse_head` | `leadership` |
|---|:---:|:---:|:---:|:---:|:---:|
| Login / Logout / Lupa Sandi / Profil (`/dashboard`, `/profile`) | Ya | Ya | Ya | Ya | Ya |
| Manajemen Pengguna & Terbitkan Kode Pemulihan (`/users*`) | Ya | - | - | - | - |
| Master Produk & Pengaturan Tarif Gaji (`/admin/master-produk*`, `/payroll/settings`) | Ya | - | - | - | - |
| Data Karyawan (`/employees*`, `/admin/employees`) | Baca saja | CRUD penuh | - | - | - |
| Absensi Check-in/out & Izin/Sakit/Alpha (`/attendance*`) | - | Ya | - | - | - |
| Penggajian & Slip Gaji PDF (`/payroll*`) | - | Ya | - | - | - |
| Laporan Keseluruhan / HR PDF & Excel (`/admin/reports*`, `/reports*`) | Ya | Ya (+ Excel Stok) | Excel Stok | - | - |
| Stok Tersedia & Laporan Gudang (`/stock/available`, `/stock/weekly-report`, `/stock/report/*`) | - | - | Ya | Ya | Ya |
| Ajukan Barang Masuk, Barang Keluar, Koreksi, Notifikasi Kritis, Serah Terima | - | - | Ya | - | - |
| Pengesahan Masuk & Keluar (`/stock/approvals*`) | - | - | Milik sendiri + unduh PDF | Lihat saja | **Putuskan + Wajib Foto** |
| Pengesahan Koreksi Stok (`pencatatan`) | - | - | Milik sendiri | **Putuskan + Wajib Foto** | - |
| Pengesahan Koreksi Stok (`hilang` / `rusak`) | - | - | Milik sendiri | **Tahap 1 + Wajib Foto** | **Tahap 2 Akhir + Wajib Foto** |
| Unduh PDF Pengesahan Transaksi & PDF Pengesahan Harian | - | - | Milik sendiri | Semua | Semua |

---

## 4. Halaman Inertia (`29` Berkas `.tsx` di `resources/js/Pages/`) & Label Peran

- **Label peran UI (`SumberPvcLayout.tsx`, `Login.tsx`, `Users/Index.tsx` — diverifikasi pasca-edit `2026-12-02`):** `admin` -> `Administrator`, `hr` -> `HR / Keuangan`, `warehouse` -> **`Staf Gudang`**, `warehouse_head` -> **`Kepala Gudang`**, `leadership` -> **`Pimpinan`**.
- **Halaman Baru / Berubah Signifikan:** `Auth/Login.tsx`, `Auth/ForgotPassword.tsx`, `Attendance/Index.tsx`, `Attendance/Exceptions.tsx`, `Attendance/ExceptionDetail.tsx`, `Users/Index.tsx`, `Stock/Available.tsx`, `Stock/Incoming.tsx`, `Stock/Outgoing.tsx`, `Stock/Master.tsx`, `Stock/Approvals.tsx`, `Stock/ApprovalDetail.tsx`, dan komponen `ProductVariantFields.tsx`, `StockEvidenceFields.tsx`, `DailyStockApprovalPdf.tsx`.
- **PDF Rekap Absensi (`attendance-report.blade.php`):** Kolom **`Jam Lebih` sudah dihapus**; 10 kolom aktif: `No, Nama Karyawan, Jabatan, Hadir Normal, Lembur, Setengah Hari, Total Hadir, Izin, Sakit, Tanpa Keterangan`.

---

## 5. Teknologi & Konfigurasi Deployment Sebenarnya

| Komponen | Versi Sebenarnya (`composer.json` / `package.json`) | Catatan Penting |
|---|---|---|
| PHP / Laravel Framework | PHP `^8.2` (`8.2.12` lokal) / `laravel/framework: ^12.0` | Entrypoint produksi serverless `api/index.php` |
| Frontend & UI | `react: ^18.2.0` *(bukan React 19!)*, `typescript: ^5.0.2`, `@inertiajs/react: ^2.0.0`, `tailwindcss: ^3.2.1` + `@tailwindcss/vite: ^4.0.0`, `vite: ^7.0.7` | Dibundle ke `public/build/` sebelum deploy |
| Charts, Icons, Toast | `recharts: ^3.10.1`, `lucide-react: ^1.31.0`, `sonner: ^2.0.8` | - |
| Auth, PDF, Excel | `laravel/breeze: ^2.4`, `laravel/sanctum: ^4.0`, `tightenco/ziggy: ^2.0`, `barryvdh/laravel-dompdf: ^3.1`, `phpoffice/phpspreadsheet: ^5.9` | `spatie/laravel-permission: ^6.25` terpasang tetapi **RBAC memakai `CheckRole`** |
| Vercel Deployment (`vercel.json`) | Runtime `vercel-php@0.9.0`, `buildCommand: "echo skip"`, `outputDirectory: "public"`, `api/index.php` | Mengalihkan `storage` -> `/tmp/storage` & cache -> `/tmp/bootstrap/cache`; foto bukti & tanda tangan tersimpan di `Storage::disk('local')` (risiko ephemeral pada Vercel serverless tanpa object storage eksternal) |

---

## 6. Hasil `php artisan test --testdox` & Riwayat Git Terbaru

- **Eksekusi Uji (`2026-12-02`):** **`OK (67 tests, 732 assertions)`** dalam `73.27s` (`ReferenceChapterFourTest` 34 kasus `KU-01..KU-34`, `WarehouseStockTest` 7, `AuthenticationTest` 6, `ProfileTest` 5, `AccountRecoveryTest` 3, `AttendanceAndPayrollTest` 3, `StockApprovalTest` 3, `AttendanceExceptionTest` 2, `PasswordUpdateTest` 2, `Feature/ExampleTest` 1, `Unit/ExampleTest` 1).
- **Verifikasi Status `BUG-001..BUG-009`:** `BUG-005` (kategori masa kerja otomatis) sudah terselesaikan di `PayrollCalculationService::calculate()` via `kategoriPadaTanggal($periodEnd)`; `BUG-007` (filter `menipis` & status `kritis`) sudah diperbaiki di `StockController::index()` & `BarangPvc`; `BUG-008` (stok awal pada `storeItem`) sudah diwajibkan bernilai `0` di `StockController::storeItem()`. Sementara `BUG-009` (`DashboardController` masih fallback ke bulan lalu jika bulan berjalan 0) masih ada. Karena penutupan bug di `BUG & ISSUES` Sheet belum ditandai `Done` oleh QA, statusnya tetap jujur di Sheet sampai diverifikasi QA di SP-08.
- **Riwayat Git Fitur Revisi Terbaru:**
  - `9c18cf5` (`2026-10-19`, `Fauzii.an_` / Rifqi Fauzi Anwar) — *fix: resolve all 32 audit findings across payroll, attendance, stock and security*
  - `eb7e9d9` (`2026-10-22`, `Fauzii.an_` / Rifqi Fauzi Anwar) — *first commit* (repo Capstone `PVC-Outsole`)
  - `f35f3da` (`2026-11-11`, `Fauzii.an_` / Rifqi Fauzi Anwar) — *fix: resolve historical payroll rate INS-03, complete 34/34 tests, and fix PDF address and layout*
  - `54dcf85` (`2026-11-23`, `Fauzii.an_` / Rifqi Fauzi Anwar) — *feat: standardise pagination arrows and fix profile logout handler*
  - `c700460` (`2026-11-30`, `username_gitub_faizzainuddin` / Ahmad Faiz Zaenuddin) — *Implement revisi program KP* (115 perubahan berkas fitur revisi penuh)
  - `4633df0` (`2026-11-30`, `Ahmad Faiz Zaenudin`) — *Merge pull request #1 from Fauziian/revisi-program-KP*
  - Perbaikan lokal UI `Staf Gudang` (`2026-12-02`) — belum di-commit ke Git (perbaikan label di `SumberPvcLayout.tsx`, `Login.tsx`, `Users/Index.tsx` + `npm run build`).
