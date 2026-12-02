# Audit Activity Diagram (`Gambar 16–38`) — `SDD_SumberPVC_v2.docx`

Tanggal audit: 2 Desember 2026  
Acuan format resmi: **Gambar 28. Activity diagram hapus karyawan** (sumber read-only: `Diagram Activity/Activity_Diagram_Hapus_Karyawan.*`).

Kriteria acuan Gambar 28:
1. Bingkai swimlane vertikal hitam-putih 2 lajur: kiri = aktor, kanan = `Sistem`, header tebal rata tengah, garis pemisah vertikal tipis hitam.
2. Hitam-putih penuh (`fillColor=#ffffff`, `strokeColor=#000000`, `fontColor=#000000`; tanpa biru/kuning/abu-abu).
3. Node awal lingkaran hitam penuh di lajur aktor (atas); node akhir *bullseye* (`shape=endState`) di lajur aktor (bawah).
4. Aksi persegi panjang sudut membulat (`rounded=1`), teks **tebal sans-serif** (Arial), kalimat singkat berawalan kata kerja.
5. Keputusan belah ketupat putih bergaris hitam dengan label cabang **tebal dalam kurung siku** (`[Ya]`, `[Tidak]`, dst.).
6. Panah ortogonal siku-siku hitam tanpa memotong teks/kotak secara membingungkan.

## Hasil Audit Seluruh 23 Activity Diagram

| Gambar | Judul Caption pada SDD | Sumber Saat Ini | Status | Temuan & Tindak Lanjut |
|---|---|---|---|---|
| Gambar 16 | Activity diagram login | `Activity_01_Login.png` | **SESUAI** | Swimlane `Pengguna \| Sistem` hitam-putih, teks tebal sans-serif, node awal/akhir standar. Dipertahankan. |
| Gambar 17 | Activity diagram check-in kehadiran | `Activity_02_Checkin.png` | **TIDAK SESUAI (Revisi Teks)** | Gaya swimlane sesuai acuan, namun kotak penolakan masih menulis `"Ada Izin-Sakit-Alpha"`. Dibuat ulang menjadi `AD-17-Checkin-Kehadiran.drawio` (`"Izin / Sakit / Tanpa Ket."` + panah `block` penuh). |
| Gambar 18 | Activity diagram check-out kehadiran | `Activity_Diagram_Checkout_Kehadiran.jpg` | **SESUAI** | Swimlane `HR / Keuangan \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| Gambar 19 | Activity diagram kalkulasi gaji periode | `Activity_Diagram_Kalkulasi_Gaji.jpg` | **SESUAI** | Swimlane `HR / Keuangan \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| Gambar 20 | Activity diagram pencatatan barang masuk | `Activity_06_BarangMasuk.png` | **SESUAI** | Swimlane `Staf Gudang \| Sistem` hitam-putih, konsisten dengan acuan. Dipertahankan. |
| Gambar 21 | Activity diagram pencatatan barang keluar | `Activity_07_BarangKeluar.png` | **SESUAI** | Swimlane `Staf Gudang \| Sistem` hitam-putih, konsisten dengan acuan. Dipertahankan. |
| Gambar 22 | Activity diagram manajemen pengguna | `Activity_Diagram_Kelola_Pengguna.jpg` | **SESUAI** | Swimlane `Admin \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| Gambar 23 | Activity diagram ubah pengguna dan status | `Activity_Diagram_Ubah_Pengguna_Status.jpg` | **SESUAI** | Swimlane `Admin \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| Gambar 24 | Activity diagram reset kata sandi pengguna | `Activity_11_ResetPassword.png` | **SESUAI** | Swimlane `Admin \| Sistem` hitam-putih, konsisten dengan acuan. Dipertahankan. |
| Gambar 25 | Activity diagram hapus pengguna | `Activity_Diagram_Hapus_Pengguna.jpg` | **SESUAI** | Swimlane `Admin \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| Gambar 26 | Activity diagram tambah karyawan | `Activity_Diagram_Tambah_Karyawan.jpg` | **SESUAI** | Swimlane `HR / Keuangan \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| Gambar 27 | Activity diagram ubah karyawan dan status | `Activity_Diagram_Ubah_Karyawan_Status.jpg` | **SESUAI** | Swimlane `HR / Keuangan \| Sistem` hitam-putih dari himpunan acuan. Dipertahankan. |
| **Gambar 28** | **Activity diagram hapus karyawan** | `Activity_Diagram_Hapus_Karyawan.jpg` | **SESUAI (ACUAN)** | Acuan gaya resmi seluruh Activity Diagram UML pada SDD. |
| Gambar 29 | Activity diagram finalisasi dan unduh slip gaji | `image29.jpg` (single-column berwarna) | **TIDAK SESUAI** | Menggunakan kotak biru/kuning, belah ketupat abu-abu, font serif, garis lengkung, tanpa swimlane, serta logika validasi slip final diverifikasi ke `PayrollController@finalize`. Digambar ulang -> `AD-29-Finalisasi-Unduh-Slip-Gaji.drawio`. |
| Gambar 30 | Activity diagram pengelolaan master produk | `image30.jpg` (single-column berwarna) | **TIDAK SESUAI** | Berwarna biru/kuning tanpa swimlane serta belum mencantumkan atribut varian kode terbaru (`kode_model`, `ukuran` 35–43, `merek_logo`). Digambar ulang sesuai `StockController@master/storeItem/updateItem/destroyItem` -> `AD-30-Kelola-Master-Produk.drawio`. |
| Gambar 31 | Activity diagram pengaturan tarif upah | `image31.jpg` (single-column berwarna) | **TIDAK SESUAI** | Berwarna biru/kuning, font serif, tanpa swimlane. Digambar ulang sesuai `PayrollController@settings/updateSettings` -> `AD-31-Pengaturan-Tarif-Upah.drawio`. |
| Gambar 32 | Activity diagram dashboard dan pemantauan stok | `image32.jpg` (single-column berwarna) | **TIDAK SESUAI** | Berwarna biru/kuning, font serif, tanpa swimlane, terminologi status disesuaikan ke `Aman`/`Menipis`/`Habis` (`StockController@index`). Digambar ulang -> `AD-32-Dashboard-Pemantauan-Stok.drawio`. |
| Gambar 33 | Activity diagram ekspor laporan | `image33.jpg` (single-column berwarna) | **TIDAK SESUAI** | Berwarna biru/kuning, font serif, tanpa swimlane. Digambar ulang sesuai `ReportController` (`PayrollWorkbook` 2 sheet, PDF Absensi, Excel Stok, otorisasi peran) -> `AD-33-Ekspor-Laporan.drawio`. |
| Gambar 34 | Activity diagram profil dan kata sandi sendiri | `image34.jpg` (single-column berwarna) | **TIDAK SESUAI** | Berwarna biru/kuning, font serif, tanpa swimlane. Digambar ulang sesuai `ProfileController@update` & `PasswordController@update` -> `AD-34-Profil-Kata-Sandi.drawio`. |
| Gambar 35 | Activity diagram pengelolaan ketidakhadiran karyawan (UC-17) | `Activity_04_Ketidakhadiran.png` | **SESUAI** | Swimlane `HR / Keuangan \| Sistem` hitam-putih, teks tebal sans-serif, istilah `Tanpa Ket.` sudah tepat. Dipertahankan. |
| Gambar 36 | Activity diagram pengajuan koreksi saldo fisik stok (UC-15) | `Activity_08_KoreksiStok.png` | **SESUAI** | Swimlane `Staf Gudang \| Sistem` hitam-putih, teks tebal sans-serif, node akhir *bullseye*. Dipertahankan. |
| Gambar 37 | Activity diagram pengesahan mutasi dan koreksi stok berfoto tanda tangan (UC-19) | `SDD_Activity_PengesahanStok.png` | **TIDAK SESUAI (Minor Gaya)** | Swimlane sudah benar, tetapi teks aksi dan label cabang tidak tebal (`fontStyle` hilang), node akhir `doubleEllipse` putih bukan *bullseye* penuh, dan jalur kanan `[Sahkan]` mepet tepi. Dibuat ulang -> `AD-37-Pengesahan-Stok.drawio`. |
| Gambar 38 | Activity diagram lupa kata sandi dengan kode pemulihan Admin (UC-18) | `SDD_Activity_LupaKataSandi.png` | **TIDAK SESUAI (Minor Gaya)** | Swimlane sudah benar, tetapi teks tidak tebal, node akhir `doubleEllipse` putih, dan panah kembali memakai garis putus-putus alih-alih ortogonal padat seperti Gambar 28. Dibuat ulang -> `AD-38-Lupa-Kata-Sandi.drawio`. |

## Ringkasan
- Total Activity Diagram: **23** (`Gambar 16` s.d. `Gambar 38`)
- Sesuai acuan: **14** (`G16, G18, G19, G20, G21, G22, G23, G24, G25, G26, G27, G28, G35, G36`)
- Perlu digambar ulang / diseragamkan ke `Capstone - Agile/drawio/activity/`: **9** (`G17, G29, G30, G31, G32, G33, G34, G37, G38`)
