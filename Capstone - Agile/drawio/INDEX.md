# Indeks Diagram Capstone Sumber-PVC (`Capstone - Agile/drawio/`)

Seluruh berkas sumber `.drawio` pada direktori ini menggunakan standar hitam-putih (Arial, `strokeColor=#000000`, `fillColor=#ffffff`), dan seluruh gambar `.png` pada `export/` diekspor langsung menggunakan `draw.io.exe -x -f png -s 3 -b 20` (skala 3x, margin 20 px). Berkas asli di folder `drawio/` dan `Diagram Activity/` **tidak dimodifikasi**; seluruh diagram di sini merupakan salinan terkurasi, revisi, atau diagram baru khusus proyek Capstone.

Total berkas: **51 `.drawio`** dan **51 `.png`** di `Capstone - Agile/drawio/export/`.

---

## 1. Diagram untuk `SRS_SumberPVC_v2.docx`

| File `.drawio` | PNG (`export/`) | Status | Pemetaan di `SRS_SumberPVC_v2.docx` |
|---|---|---|---|
| `SRS_Context_Diagram.drawio` | `SRS_Context_Diagram.png` | Baru | Bab 2.1 — Gambar 2.1 Diagram Konteks Sistem (5 Entitas Luar) |
| `SRS_UseCase_Overview.drawio` | `SRS_UseCase_Overview.png` | Baru | Bab 3.3 — Gambar 3.1 Ikhtisar Use Case Diagram (19 UC, 5 Aktor) |
| `UseCase_01_Autentikasi.drawio` | `UseCase_01_Autentikasi.png` | Salin | Bab 3.3 — Gambar 3.2 Use Case Autentikasi & Pemulihan Akun (`UC-01..02, UC-18`) |
| `UseCase_02_Admin.drawio` | `UseCase_02_Admin.png` | Salin | Bab 3.3 — Gambar 3.3 Use Case Administrator (`UC-03..06`) |
| `UseCase_03_HR.drawio` | `UseCase_03_HR.png` | Salin | Bab 3.3 — Gambar 3.4 Use Case HR / Keuangan (`UC-07..10, UC-17`) |
| `UseCase_04_Gudang.drawio` | `UseCase_04_Gudang.png` | Salin | Bab 3.3 — Gambar 3.5 Use Case Staf Gudang (`UC-11..13, UC-16`) |
| `UseCase_05_Pimpinan_KepalaGudang.drawio` | `UseCase_05_Pimpinan_KepalaGudang.png` | Salin | Bab 3.3 — Gambar 3.6 Use Case Pimpinan & Kepala Gudang (`UC-14..15, UC-19`) |
| `ERD_Lengkap.drawio` | `ERD_Lengkap.png` | Salin | Bab 4.2 — Gambar 4.1 Entity Relationship Diagram (Notasi Chen, 16 Entitas) |

> Catatan: `UseCase_Master_Lampiran1.drawio` (`UseCase_Master_Lampiran1.png`) juga tersedia sebagai arsip master lengkap gabungan 19 UC / 5 peran.

---

## 2. Diagram & Wireframe untuk `SDD_SumberPVC_v2.docx`

### A. Konteks & Arsitektur Sistem (Bab II & Bab VI)
| File `.drawio` | PNG (`export/`) | Status | Pemetaan di `SDD_SumberPVC_v2.docx` |
|---|---|---|---|
| `SDD_Context_Diagram.drawio` | `SDD_Context_Diagram.png` | Baru | Bab 2.1 — Konteks Sistem Informasi Sumber-PVC (5 Peran) |
| `SDD_Architecture_System.drawio` | `SDD_Architecture_System.png` | Baru | Bab 2.2 — Arsitektur Sistem Aplikasi Web (Laravel 12 + Inertia React 18) |
| `SDD_Layered_Architecture.drawio` | `SDD_Layered_Architecture.png` | Baru | Bab 2.3 — Arsitektur Berlapis (Presentation, Controller, Service, Data) |
| `SDD_ClientServer_Architecture.drawio` | `SDD_ClientServer_Architecture.png` | Baru | Bab 2.4 — Arsitektur Client-Server & Keamanan Middleware (`CheckRole`, `LoginProtection`) |
| `SDD_Component_Diagram.drawio` | `SDD_Component_Diagram.png` | Baru | Bab 6.1 — UML Component Diagram (Frontend React 18, Backend Laravel 12, MySQL, Storage) |
| `SDD_Deployment_Vercel.drawio` | `SDD_Deployment_Vercel.png` | Baru | Bab 6.2 — UML Deployment Diagram (Klien, GitHub CI, Vercel `vercel-php@0.9.0`, MySQL) |

### B. Flowmap, Activity, Sequence & State Machine (Bab III)
| File `.drawio` | PNG (`export/`) | Status | Pemetaan di `SDD_SumberPVC_v2.docx` |
|---|---|---|---|
| `SDD_Flowmap_PresensiGaji.drawio` | `SDD_Flowmap_PresensiGaji.png` | Baru | Bab 3.1 — Flowmap Proses Presensi, Ketidakhadiran & Penggajian |
| `SDD_Flowmap_Gudang.drawio` | `SDD_Flowmap_Gudang.png` | Baru | Bab 3.1 — Flowmap Mutasi, Koreksi & Pengesahan Stok Gudang |
| `Activity_01_Login.drawio` | `Activity_01_Login.png` | Salin | Bab 3.2 — Activity Diagram Login (+ Cooldown 30s & CAPTCHA) |
| `activity/AD-17-Checkin-Kehadiran.drawio` | `activity/export/AD-17-Checkin-Kehadiran.png` | Revisi v2 | Bab 3.2 — Gambar 17 Activity Diagram Check-in Kehadiran (revisi teks `"Tanpa Ket."` & panah UML penuh) |
| `Activity_04_Ketidakhadiran.drawio` | `Activity_04_Ketidakhadiran.png` | Salin | Bab 3.2 — Activity Diagram Pencatatan Ketidakhadiran (`Izin/Sakit/Tanpa Ket.`) |
| `Activity_06_BarangMasuk.drawio` | `Activity_06_BarangMasuk.png` | Salin | Bab 3.2 — Activity Diagram Pengajuan Barang Masuk |
| `Activity_07_BarangKeluar.drawio` | `Activity_07_BarangKeluar.png` | Salin | Bab 3.2 — Activity Diagram Pengajuan Barang Keluar |
| `Activity_08_KoreksiStok.drawio` | `Activity_08_KoreksiStok.png` | Salin | Bab 3.2 — Activity Diagram Pengajuan Koreksi Stok |
| `Activity_11_ResetPassword.drawio` | `Activity_11_ResetPassword.png` | Salin | Bab 3.2 — Activity Diagram Terbit Kode Pemulihan oleh Admin |
| `activity/AD-29-Finalisasi-Unduh-Slip-Gaji.drawio` | `activity/export/AD-29-Finalisasi-Unduh-Slip-Gaji.png` | Baru (Swimlane UML) | Bab 3.2 — Gambar 29 Activity Diagram Finalisasi & Unduh Slip Gaji (pengganti diagram berwarna) |
| `activity/AD-30-Kelola-Master-Produk.drawio` | `activity/export/AD-30-Kelola-Master-Produk.png` | Baru (Swimlane UML) | Bab 3.2 — Gambar 30 Activity Diagram Pengelolaan Master Produk (`kode_model`, ukuran 35–43, `merek_logo`) |
| `activity/AD-31-Pengaturan-Tarif-Upah.drawio` | `activity/export/AD-31-Pengaturan-Tarif-Upah.png` | Baru (Swimlane UML) | Bab 3.2 — Gambar 31 Activity Diagram Pengaturan Tarif Upah (`setting_gaji`) |
| `activity/AD-32-Dashboard-Pemantauan-Stok.drawio` | `activity/export/AD-32-Dashboard-Pemantauan-Stok.png` | Baru (Swimlane UML) | Bab 3.2 — Gambar 32 Activity Diagram Dashboard & Pemantauan Stok (`Aman`/`Menipis`/`Habis`) |
| `activity/AD-33-Ekspor-Laporan.drawio` | `activity/export/AD-33-Ekspor-Laporan.png` | Baru (Swimlane UML) | Bab 3.2 — Gambar 33 Activity Diagram Ekspor Laporan (DomPDF & PhpSpreadsheet 2-sheet `PayrollWorkbook`) |
| `activity/AD-34-Profil-Kata-Sandi.drawio` | `activity/export/AD-34-Profil-Kata-Sandi.png` | Baru (Swimlane UML) | Bab 3.2 — Gambar 34 Activity Diagram Profil & Kata Sandi Sendiri |
| `activity/AD-37-Pengesahan-Stok.drawio` | `activity/export/AD-37-Pengesahan-Stok.png` | Revisi v2 | Bab 3.2 — Gambar 37 Activity Diagram Pengesahan Stok (penyeragaman tebal, bullseye, panah acuan Gambar 28) |
| `activity/AD-38-Lupa-Kata-Sandi.drawio` | `activity/export/AD-38-Lupa-Kata-Sandi.png` | Revisi v2 | Bab 3.2 — Gambar 38 Activity Diagram Lupa Kata Sandi Kode Pemulihan (penyeragaman tebal, bullseye, garis padat) |
| `Sequence_01_Login.drawio` | `Sequence_01_Login.png` | Salin | Bab 3.3 — Sequence Diagram Autentikasi & `LoginProtection` |
| `Sequence_02_Checkin.drawio` | `Sequence_02_Checkin.png` | Salin | Bab 3.3 — Sequence Diagram Presensi Check-in |
| `Sequence_04_Ketidakhadiran.drawio` | `Sequence_04_Ketidakhadiran.png` | Salin | Bab 3.3 — Sequence Diagram Pencatatan & Rekap Ketidakhadiran |
| `Sequence_07_BarangMasuk.drawio` | `Sequence_07_BarangMasuk.png` | Salin | Bab 3.3 — Sequence Diagram Pengajuan Barang Masuk |
| `Sequence_08_BarangKeluar.drawio` | `Sequence_08_BarangKeluar.png` | Salin | Bab 3.3 — Sequence Diagram Pengajuan Barang Keluar |
| `Sequence_09_PengesahanStok.drawio` | `Sequence_09_PengesahanStok.png` | Salin | Bab 3.3 — Sequence Diagram Pengesahan / Penolakan Stok |
| `Sequence_10_EksporLaporan.drawio` | `Sequence_10_EksporLaporan.png` | Salin | Bab 3.3 — Sequence Diagram Ekspor PDF Pengesahan, Absensi & Excel Penggajian |
| `SDD_Sequence_PemulihanKataSandi.drawio` | `SDD_Sequence_PemulihanKataSandi.png` | Baru | Bab 3.3 — Sequence Diagram Pemulihan Kata Sandi Mandiri |
| `SDD_StateMachine_PengajuanStok.drawio` | `SDD_StateMachine_PengajuanStok.png` | Baru | Bab 3.5 — State Machine Siklus Status `pengajuan_stok` |
| `SDD_StateMachine_LoginCooldown.drawio` | `SDD_StateMachine_LoginCooldown.png` | Baru | Bab 3.5 — State Machine Cooldown Login & Verifikasi CAPTCHA |

### C. Desain Basis Data & Kelas (Bab IV)
| File `.drawio` | PNG (`export/`) | Status | Pemetaan di `SDD_SumberPVC_v2.docx` |
|---|---|---|---|
| `ERD_Lengkap.drawio` | `ERD_Lengkap.png` | Salin | Bab 4.1 — Conceptual ERD (Notasi Chen, 16 Entitas Domain) |
| `ClassDiagram_Domain.drawio` | `ClassDiagram_Domain.png` | Salin | Bab 4.2 — Domain Class Diagram (13 Model Eloquent + 5 Peran Enum) |
| `ClassDiagram_MVC.drawio` | `ClassDiagram_MVC.png` | Salin | Bab 4.2 — Arsitektur MVC & Service Layer |
| `SDD_Logical_Database.drawio` | `SDD_Logical_Database.png` | Baru | Bab 4.3 — Logical Database Schema (16 Tabel Domain + FK/UK) |

### D. Wireframe Antarmuka Pengguna (Bab V)
| File `.drawio` | PNG (`export/`) | Status | Pemetaan di `SDD_SumberPVC_v2.docx` |
|---|---|---|---|
| `Wireframe_01_Login.drawio` | `Wireframe_01_Login.png` | Revisi | Bab 5.2 — Antarmuka Login (peran Demo diperbaiki ke *Staf Gudang* & cooldown/CAPTCHA) |
| `Wireframe_02_LupaSandi.drawio` | `Wireframe_02_LupaSandi.png` | Salin | Bab 5.23 — Antarmuka Lupa Kata Sandi (`RecoveryPasswordController`) |
| `Wireframe_06_DashboardPimpinan.drawio` | `Wireframe_06_DashboardPimpinan.png` | Salin | Bab 5.19 — Antarmuka Dashboard Pimpinan |
| `Wireframe_07_ManajemenPengguna.drawio` | `Wireframe_07_ManajemenPengguna.png` | Salin | Bab 5.4 — Antarmuka Manajemen Akun Pengguna (5 Peran + Kode Pemulihan) |
| `Wireframe_09_Kehadiran.drawio` | `Wireframe_09_Kehadiran.png` | Salin | Bab 5.8 — Antarmuka Absensi Harian |
| `Wireframe_10_Ketidakhadiran.drawio` | `Wireframe_10_Ketidakhadiran.png` | Salin | Bab 5.22 — Antarmuka Ketidakhadiran & Aturan Absensi (`Exceptions.tsx`) |
| `Wireframe_14_StokTersedia.drawio` | `Wireframe_14_StokTersedia.png` | Salin | Bab 5.12 — Antarmuka Stok Tersedia & Ajukan Koreksi |
| `Wireframe_15_PengesahanStok.drawio` | `Wireframe_15_PengesahanStok.png` | Salin | Bab 5.20 — Antarmuka Antrean Pengesahan Stok & PDF Harian |
| `Wireframe_16_DetailPengesahan.drawio` | `Wireframe_16_DetailPengesahan.png` | Salin | Bab 5.21 — Antarmuka Detail Pengesahan Stok (TTD Wajib & PDF Per Transaksi) |
| `Wireframe_17_BarangMasuk.drawio` | `Wireframe_17_BarangMasuk.png` | Salin | Bab 5.13 — Antarmuka Pengajuan Barang Masuk (Pemilihan Bertingkat + Foto Bukti) |
| `Wireframe_18_BarangKeluar.drawio` | `Wireframe_18_BarangKeluar.png` | Salin | Bab 5.14 — Antarmuka Pengajuan Barang Keluar (Pelanggan + Merek + Foto Bukti) |
| `Wireframe_20_MasterProduk.drawio` | `Wireframe_20_MasterProduk.png` | Salin | Bab 5.15 — Antarmuka Master Produk (`kode_model`, Ukuran 35–43, Merek Logo, Arsip) |
