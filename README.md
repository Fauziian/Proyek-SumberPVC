<div align="center">

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:0F172A,50:1E3A8A,100:0284C7&height=210&section=header&text=SUMBER-PVC&fontSize=64&fontColor=FFFFFF&animation=twinkling&fontAlignY=38&desc=Sistem%20Informasi%20Administrasi%20Kepegawaian%20%26%20Gudang%20Pabrik%20PVC%20Outsole&descAlignY=62&descSize=16" width="100%" alt="Sumber-PVC Animated Banner" />

<a href="https://sumberpvc.vercel.app">
  <img src="https://readme-typing-svg.demolab.com?font=Fira+Code&weight=700&size=19&pause=1100&color=38BDF8&center=true&vCenter=true&width=900&lines=5+Peran+RBAC%3A+Admin+%E2%80%A2+HR+%E2%80%A2+Staf+Gudang+%E2%80%A2+Kepala+Gudang+%E2%80%A2+Pimpinan;Outsole%2C+Tali+Jepit+%26+Boloni+Gunung+(Ukuran+35%E2%80%9343+%E2%80%A2+Satuan+Kodi);Pengesahan+Stok+2+Tingkat+%2B+TTD+Digital+%2B+Backblaze+B2;Vercel+Serverless+%2B+TiDB+Cloud+MySQL+%2B+DomPDF+%2B+PhpSpreadsheet" alt="Sumber-PVC Animated Feature Highlights" />
</a>

<br/>

[![Live Production](https://img.shields.io/badge/Live_Production-sumberpvc.vercel.app-10B981?style=for-the-badge&logo=vercel&logoColor=white)](https://sumberpvc.vercel.app)
[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![React 18 + TS](https://img.shields.io/badge/React_18-TypeScript-3178C6?style=for-the-badge&logo=react&logoColor=white)](https://react.dev)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-2.0-9553E9?style=for-the-badge&logo=inertia&logoColor=white)](https://inertiajs.com)
[![TiDB Cloud](https://img.shields.io/badge/Database-TiDB_Cloud_MySQL-F59E0B?style=for-the-badge&logo=mysql&logoColor=white)](https://www.pingcap.com/tidb-cloud/)
[![Backblaze B2](https://img.shields.io/badge/Storage-Backblaze_B2_Private-E21F26?style=for-the-badge&logo=backblaze&logoColor=white)](https://www.backblaze.com/cloud-storage)
[![RBAC 5 Peran](https://img.shields.io/badge/Access_Control-5_Peran_RBAC-0284C7?style=for-the-badge&logo=shield&logoColor=white)](#-matriks-hak-akses-5-peran-rbac)

<br/>

<img src="https://skillicons.dev/icons?i=laravel,php,react,ts,tailwind,mysql,vercel,git" alt="Tech Stack Icons" />

<br/><br/>

<p>
  <kbd>5 Peran Terisolasi</kbd> • <kbd>13 Model Eloquent</kbd> • <kbd>16 Tabel Domain</kbd> • <kbd>Ukuran 35–43 (Kodi)</kbd> • <kbd>TiDB + Backblaze B2</kbd>
</p>

<p>
  <a href="#-mengapa-sumber-pvc">Gambaran Pabrik</a> •
  <a href="#-arsitektur-berlapis--stack-teknologi">Arsitektur Sistem</a> •
  <a href="#-matriks-hak-akses-5-peran-rbac">5 Peran RBAC</a> •
  <a href="#-alur-kerja--logika-bisnis-inti">Alur Bisnis</a> •
  <a href="#-panduan-instalasi--deployment">Instalasi</a> •
  <a href="#-tim-pengembang-tim-outsolers">Tim Outsolers</a>
</p>

</div>

---

## 🏭 Mengapa Sumber-PVC?

Pabrik manufaktur sandal **PVC Outsole ("Sumber-PVC")** memproduksi dan mendistribusikan barang jadi berupa **Outsole**, **Tali Jepit**, dan **Boloni Gunung** dalam rentang ukuran **35–43** dengan satuan **kodi (`1 kodi = 20 pasang`)**. Sebelum digitalisasi, pencatatan absensi pabrik, pengajuan izin/sakit, penentuan tarif lembur masa kerja, serta kontrol keluar-masuk barang jadi sangat rentan terhadap selisih stok dan kesalahan rekap manual.

| Tantangan Operasional Pabrik | Solusi Terintegrasi Sumber-PVC |
| :--- | :--- |
| Rekap absensi kertas & salah hitung tarif masa kerja `< 5 thn` vs `≥ 5 thn` | Presensi WIB (**8–15 jam**), pengelolaan **Ketidakhadiran (Izin/Sakit/Alpha)**, serta `PayrollCalculationService` otomatis berbasis tanggal akhir periode (`kategoriPadaTanggal`) + blokir finalisasi slip jika masih ada absensi berstatus *Masuk*. |
| Selisih stok barang jadi & sulit melacak varian ukuran | Inventori berbasis **kodi** dan varian ukuran **35–43**, stok awal master `0` kodi (terpisah dari produksi), serta transaksi aman `DB::transaction` + `lockForUpdate` dengan 4 status (**Normal / Menipis / Kritis / Habis**). |
| Mutasi gudang tanpa otorisasi & bukti foto mudah hilang | **Pengesahan Berjenjang 2 Tingkat** (*Staf Gudang → Kepala Gudang → Pimpinan*) dilengkapi **tanda tangan digital kanvas** serta foto bukti persisten di bucket privat **Backblaze B2** (`evidence_disk`). |
| Keamanan akses lintas bagian & rekap laporan lambat | Isolasi **5 Peran RBAC** (`CheckRole` & `EnsureUserIsActive`), **Cooldown 30 detik + CAPTCHA**, kode pemulihan sandi, serta ekspor instan **Slip PDF**, **PDF Absensi**, **Laporan Harian WIB**, dan **Excel `PayrollWorkbook` 2-Sheet**. |

---

## 🧊 Arsitektur Berlapis & Stack Teknologi

```mermaid
flowchart TB
    subgraph L1["🖥️ LAYER 1 — PRESENTATION & 5-ROLE UI (React 18 + TypeScript + Inertia.js 2.0 + Recharts)"]
        direction LR
        R1["🛡️ Admin"]
        R2["💼 HR / Keuangan"]
        R3["📦 Staf Gudang"]
        R4["✍️ Kepala Gudang"]
        R5["👔 Pimpinan"]
    end

    subgraph L2["⚙️ LAYER 2 — LARAVEL 12 SERVERLESS ENGINE (Vercel sin1 • api/index.php)"]
        direction LR
        SEC["🔒 CheckRole • EnsureUserIsActive<br/>LoginProtection (30s Cooldown + CAPTCHA)"]
        DOM["📊 PayrollCalculationService • StockApprovalService<br/>AttendanceExceptionService • StockService"]
        EXP["📄 DomPDF (Slip/Absensi/BA PDF)<br/>PhpSpreadsheet (PayrollWorkbook 2-Sheet)"]
    end

    subgraph L3["☁️ LAYER 3 — CLOUD DATABASE & PRIVATE PERSISTENT STORAGE"]
        direction LR
        DB[("🗄️ TiDB Cloud MySQL (Singapore TLS)<br/>16 Tabel Domain • 28 Migrasi • 13 Model")]
        B2[("🪣 Backblaze B2 Private Bucket (disk: b2)<br/>Foto Bukti Gudang, Surat Sakit & TTD Digital")]
    end

    L1 ==> L2
    L2 ==> L3
```

| Lapisan | Teknologi & Versi | Peran Utama |
| :--- | :--- | :--- |
| **Backend Core** | **Laravel 12** (`^12.0`), **PHP 8.2+** | Routing terproteksi `CheckRole` 5 peran, 13 Model Eloquent, 28 file migrasi (16 tabel domain) |
| **Frontend UI** | **React 18**, **TypeScript**, **Inertia.js 2.0**, **Tailwind CSS** | SPA tanpa reload penuh, kanvas tanda tangan digital, form dinamis, ikon `lucide-react`, notifikasi `sonner` |
| **Visualisasi Data** | **Recharts** (`^3.10.1`) | Grafik analitik operasional & keuangan khusus dashboard peran manajemen |
| **Ekspor Dokumen** | **DomPDF** (`^3.1`), **PhpSpreadsheet** (`^5.9`) | Slip gaji PDF, rekap absensi PDF, berita acara pemeriksaan/pengesahan PDF, & Excel 2-sheet |
| **Cloud & Hosting** | **Vercel Serverless** (`sin1` Singapore), **TiDB Cloud MySQL** | Runtime `vercel-php@0.9.0` via `api/index.php` dengan koneksi database TLS sertifikat CA (`isrg-root-x1.pem`) |
| **Private Storage** | **Backblaze B2** (`league/flysystem-aws-s3-v3`) | Penyimpanan privat foto bukti gudang, surat sakit, tanda tangan digital, & foto serah terima |

---

## 👥 Matriks Hak Akses 5 Peran (RBAC)

Isolasi akses ditegakkan langsung di level server menggunakan middleware `auth`, `active` (`EnsureUserIsActive`), dan `role:...` (`CheckRole`), sehingga tidak dapat dilewati dari sisi frontend:

| Peran (`role` key) | Fokus Utama | Hak Akses & Modul Operasional |
| :--- | :--- | :--- |
| **Administrator** (`admin`) | Tata kelola sistem, akun & master data | Manajemen pengguna 5 peran, penerbitan kode pemulihan & reset kata sandi (`CR-05`), pengaturan tarif gaji pabrik, Master Produk (`35–43`) & Pelanggan (`CR-01`), serta pusat laporan PDF/Excel. |
| **HR / Keuangan** (`hr`) | SDM, presensi, ketidakhadiran & payroll | Data karyawan, absensi Masuk/Pulang WIB (**8–15 jam**), pengajuan & verifikasi ketidakhadiran (**Izin / Sakit + bukti / Alpha** + aturan kuota) (`CR-03`), kalkulasi & finalisasi slip gaji, serta ekspor PDF & Excel 2-sheet (`CR-04`). |
| **Staf Gudang** (`warehouse`) | Eksekusi & pengajuan mutasi stok | Pengajuan Barang Masuk (hasil cetak) & Barang Keluar (pengiriman pelanggan) ukuran **35–43**, unggah foto bukti, proses serah terima, penyesuaian stok, pemantauan alert stok Menipis/Kritis/Habis, & laporan mutasi. |
| **Kepala Gudang** (`warehouse_head`) | Pemeriksaan lapangan & verifikasi tahap 1 | Verifikasi kesesuaian fisik & foto bukti pengajuan mutasi stok, keputusan setujui ke Pimpinan / tolak dengan alasan disertai **Tanda Tangan Digital Tahap 1** (`CR-02`), berita acara pemeriksaan PDF, & laporan harian WIB. |
| **Pimpinan** (`leadership`) | Pengawasan eksekutif & pengesahan akhir | Dashboard analitik & grafik tren, pemeriksaan ulang foto bukti di penyimpanan privat, **Pengesahan Akhir Tahap 2 bertanda tangan digital** yang memperbarui saldo stok gudang secara transaksional, & laporan mingguan/bulanan. |

---

## ⚙️ Alur Kerja & Logika Bisnis Inti

### 1. Alur Pengesahan Berjenjang Mutasi Stok & Storage Privat (`CR-02` & `RISK-06`)

```mermaid
flowchart LR
    A["👷 Staf Gudang<br/>Input Masuk/Keluar + Foto Bukti"] --> B[("☁️ Backblaze B2 / Local<br/>(evidence_disk privat)")]
    A --> C{"🧑‍🔧 Kepala Gudang<br/>Periksa & TTD Tahap 1"}
    C -- "Ditolak + Alasan" --> D["❌ Ditolak<br/>Stok Tidak Berubah"]
    C -- "Disetujui (Menunggu Pimpinan)" --> E{"👔 Pimpinan<br/>Pengesahan Akhir + TTD Tahap 2"}
    E -- "Ditolak" --> D
    E -- "Disetujui" --> F[("🗄️ DB::transaction + lockForUpdate<br/>Update Saldo Stok & Berita Acara PDF")]
```

### 2. Alur Absensi WIB, Ketidakhadiran & Penggajian (`CR-03` & `CR-04`)

```mermaid
sequenceDiagram
    actor HR as HR / Keuangan
    participant Abs as Modul Absensi & Ketidakhadiran
    participant Pay as PayrollCalculationService
    participant Out as DomPDF & PayrollWorkbook

    HR->>Abs: Catat Masuk/Pulang WIB (8–15 jam) atau Izin/Sakit(+bukti)/Alpha
    HR->>Pay: Jalankan kalkulasi periode (Y-m)
    Note over Pay: Hitung kategori masa kerja per akhir periode<br/>Kat A (<5 thn): Rp12.000/jam | Kat B (≥5 thn): Rp17.000/jam<br/>Reguler: 8–13 jam | Lembur: jam ke-14 s.d. 15
    Pay-->>HR: Blokir finalisasi bila masih ada absensi berstatus "Masuk"
    HR->>Out: Finalisasi slip & Ekspor Slip PDF / PDF Absensi / Excel 2-Sheet
```

### 3. Perlindungan Keamanan Autentikasi (`CR-05`)
- **Login Cooldown & CAPTCHA:** Kegagalan login beruntun memicu jeda tunggu (**cooldown 30 detik**) serta tantangan **CAPTCHA** dinamis sebelum autentikasi diproses ulang.
- **Pemulihan Akun Terkendali:** Admin dapat menerbitkan kode pemulihan kata sandi (`throttle:10,1`) untuk membantu pemulihan akun operator tanpa membuka celah reset publik sembarangan.
- **Privasi Media Bukti:** Seluruh rute pratinjau foto bukti gudang, tanda tangan, dan lampiran surat sakit disajikan lewat controller terautentikasi (akses anonim otomatis diarahkan ke `/login`).

---

## 🚀 Panduan Instalasi & Deployment

### A. Menjalankan Secara Lokal (XAMPP / Laravel Serve)

1. **Clone Repositori & Masuk ke Direktori**:
   ```bash
   git clone https://github.com/Fauziian/Proyek-SumberPVC.git sumber-pvc
   cd sumber-pvc
   ```

2. **Instal Dependensi Backend & Frontend**:
   ```bash
   composer install
   npm install
   ```

3. **Salin & Konfigurasi `.env`**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database lokal (MySQL XAMPP atau SQLite) dan pastikan disk bukti lokal aktif:
   ```env
   APP_NAME="Sumber PVC"
   APP_ENV=local
   APP_DEBUG=true
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sumber_pvc
   DB_USERNAME=root
   DB_PASSWORD=

   EVIDENCE_FILESYSTEM_DISK=local
   ```

4. **Migrasi Database & Seeding Akun**:
   - Untuk **5 peran lengkap** (isi `SEED_*_PASSWORD` min. 12 karakter di `.env` terlebih dahulu):
     ```bash
     php artisan migrate
     php artisan db:seed --class=ProductionAccountSeeder
     php artisan db:seed --class=ProductionDemoSeeder
     ```
   - Atau menggunakan seeder bawaan lokal (`DatabaseSeeder` — akun demo `admin`, `hr`, `warehouse` dengan kata sandi bawaan `password`):
     ```bash
     php artisan migrate --seed
     ```

5. **Build Frontend & Jalankan Server**:
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi di `http://127.0.0.1:8000`.

<details>
<summary><strong>☁️ Konfigurasi Deployment Produksi (Vercel Serverless + TiDB Cloud + Backblaze B2)</strong></summary>

1. **Vercel Serverless (`vercel.json` & `api/index.php`):**
   - Runtime `vercel-php@0.9.0`, region `sin1` (Singapore), build aset via Vite (`npm run build`).
2. **TiDB Cloud MySQL:**
   - Sertakan sertifikat CA di `database/certs/isrg-root-x1.pem` untuk koneksi SSL/TLS.
   - Jalankan migrasi & pembuatan 5 akun produksi secara aman:
     ```bash
     php artisan migrate --force --env=production
     php artisan db:seed --class=ProductionAccountSeeder --force --env=production
     ```
3. **Backblaze B2 (`EVIDENCE_FILESYSTEM_DISK=b2`):**
   - Lengkapi variabel environment di Vercel: `B2_KEY_ID`, `B2_APPLICATION_KEY`, `B2_REGION`, `B2_BUCKET`, dan `B2_ENDPOINT` (`https://s3.<region>.backblazeb2.com`).

</details>

---

## 🧪 Pengujian Otomatis

Konfigurasi `phpunit.xml` secara otomatis menggunakan **SQLite `:memory:`** (`APP_ENV=testing`) sehingga aman dijalankan kapan saja tanpa menyentuh database lokal maupun produksi:

```bash
php artisan test --testdox
# Atau via PHPUnit langsung:
php vendor/phpunit/phpunit/phpunit
```

Cakupan suite pengujian meliputi autentikasi & cooldown/CAPTCHA (`AuthenticationTest`, `AccountRecoveryTest`), isolasi 5 peran `CheckRole`, absensi & ketidakhadiran (`AttendanceExceptionTest`), perhitungan & finalisasi payroll (`AttendanceAndPayrollTest`), mutasi stok ukuran 35–43 dan pengesahan berjenjang (`WarehouseStockTest`, `StockApprovalTest`), serta regresi & kesiapan produksi (`BugFixesRegressionTest`, `ProductionReadinessTest`).

---

## 👨‍💻 Tim Pengembang (*Tim Outsolers*)

| Peran dalam Scrum / Proyek | Nama | NIM |
| :--- | :--- | :--- |
| **Project Manager & Scrum Master** | Rifqi Fauzi Anwar | `250081079` |
| **System Analyst & Programmer** | Rizky Ramadhan | `250081080` |
| **UI/UX & Lead Programmer** | Haerul Rahman Nuryadin | `250081089` |
| **QA / Tester & Programmer** | Ahmad Faiz Zaenuddin | `235008185` |

<div align="center">

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:0F172A,50:1E3A8A,100:0284C7&height=110&section=footer" width="100%" alt="Sumber-PVC Footer" />

<sub>© 2026 Tim Outsolers — Capstone Project Sistem Informasi Pabrik PVC Outsole "Sumber-PVC" • Live di <a href="https://sumberpvc.vercel.app">sumberpvc.vercel.app</a></sub>

</div>
