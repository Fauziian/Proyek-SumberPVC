# Laporan QA Mandiri Perapian SDD & Standardisasi Judul (`v2.1`)

Tanggal verifikasi: 2 Desember 2026  
Cakupan berkas final (`Capstone - Agile/rev/`):
- `SDD_SumberPVC_v2.docx` & `SDD_SumberPVC_v2.pdf` (`216` halaman)
- `SRS_SumberPVC_v2.docx` & `SRS_SumberPVC_v2.pdf` (`80` halaman)
- `Project_Charter_SumberPVC_Agile_v2.docx` & `Project_Charter_SumberPVC_Agile_v2.pdf` (`7` halaman)
- `WBS Sumber PVC Berbasis Sprint_v2.docx` & `WBS Sumber PVC Berbasis Sprint_v2.pdf` (`9` halaman)

---

## 1. Pemeriksaan Visual Halaman PDF & Geometri Margin (Word COM + WinRT)

| Dokumen | Halaman | Tabel | Gambar Inline | Pelanggaran Margin (`check_word_margins.ps1`) | Catatan Pemeriksaan Visual (`render_pdf_pages.ps1`) |
|---|---:|---:|---:|---:|---|
| `Project_Charter_SumberPVC_Agile_v2` | 7 | 1 | 0 | **0** | Halaman 1 & 7 diperiksa: judul baru, baris Riwayat Perubahan `v2.1`, dan blok tanda tangan utuh rapi. |
| `WBS Sumber PVC Berbasis Sprint_v2` | 9 | 2 | 0 | **0** | Halaman 1 diperiksa: subjudul sampul baru pas tanpa *overflow*, seluruh kolom tabel WBS sejajar margin. |
| `SRS_SumberPVC_v2` | 80 | 53 | 8 | **0** | Halaman 1–3 diperiksa: sampul 1 halaman (`SISTEM INFORMASI ADMINISTRASI...` 4 baris rapi), Informasi Dokumen & Riwayat Revisi `v2.1` konsisten. |
| `SDD_SumberPVC_v2` | 216 | 106 | 90 | **0** | Halaman 1–4, 5, 7–12, 26, 70, 84–88, 92–93, 113, 126, 138 diperiksa: kotak sampul sudah diperluas (`height=153.5pt`, 4 baris tidak terpotong), seluruh tabel (`<= 7937 dxa` di Sec 2/3; `<= 9072 dxa` di Sec 0/1) dan gambar (`<= 13.80 cm`) pas di margin. |

> Verifikasi OOXML Python (`run_qa_phase3.py`): `SDD tables > usable or non-fixed = 0`, `SDD DD cells w/ font override = 0`, `SDD Sec2/3 images > 14.00cm = 0`, validasi ZIP/XML ke-4 berkas `.docx` = **100% valid (`0` galat)**.

---

## 2. Daftar Periksa Activity Diagram (`Gambar 16–38`)

Seluruh **23** Activity Diagram pada Bab 3.6 SDD kini mengikuti format **Gambar 28 (Acuan)** (swimlane vertikal hitam-putih `[Aktor | Sistem]`, teks tebal sans-serif Arial, node awal penuh, node akhir *bullseye*, label keputusan `[...]` tebal, panah ortogonal):
- **Dipertahankan sesuai acuan (`14`):** `G16, G18, G19, G20, G21, G22, G23, G24, G25, G26, G27, G28 (Acuan), G35, G36`.
- **Digambar ulang / diseragamkan ke `Capstone - Agile/drawio/activity/` (`9`):**
  1. `G17` -> `AD-17-Checkin-Kehadiran.drawio` (revisi teks `"Alpha"` -> `"Tanpa Ket."` & panah UML penuh)
  2. `G29` -> `AD-29-Finalisasi-Unduh-Slip-Gaji.drawio` (swimlane B&W, verifikasi kode `PayrollController@finalize/downloadPdf`)
  3. `G30` -> `AD-30-Kelola-Master-Produk.drawio` (swimlane B&W, mencantumkan `kode_model`, `ukuran` 35–43, `merek_logo`)
  4. `G31` -> `AD-31-Pengaturan-Tarif-Upah.drawio` (swimlane B&W, `setting_gaji`)
  5. `G32` -> `AD-32-Dashboard-Pemantauan-Stok.drawio` (swimlane B&W, status `Aman`/`Menipis`/`Habis`)
  6. `G33` -> `AD-33-Ekspor-Laporan.drawio` (swimlane B&W, `CheckRole`, DomPDF & PhpSpreadsheet 2-sheet)
  7. `G34` -> `AD-34-Profil-Kata-Sandi.drawio` (swimlane B&W, hash Bcrypt)
  8. `G37` -> `AD-37-Pengesahan-Stok.drawio` (penyeragaman bold Arial, label cabang bold, *bullseye*, ruang kanan longgar)
  9. `G38` -> `AD-38-Lupa-Kata-Sandi.drawio` (penyeragaman bold Arial, *bullseye*, panah kembali garis padat)

---

## 3. Verifikasi Daftar Isi, Daftar Gambar, Daftar Tabel & Referensi Silang (`SDD`)
- **Urutan pembaruan Word COM (`word_update_pdf.ps1`):** `Fields.Update()` -> `Repaginate()` -> `TablesOfContents/TablesOfFigures.Update()` -> `Repaginate()` -> `UpdatePageNumbers()` -> `Fields.Update()`.
- **Hasil visual (`p5, p7, p8, p9, p10, p11, p12`):** **0** galat `"Gambar 1."` / `"Tabel 1."`; nomor `Gambar 1..90` dan `Tabel 1..96` urut tanpa loncatan atau duplikasi.
- **Pemeriksaan otomatis (`run_qa_phase3.py`):**
  - `Gambar SEQ`: **90** (`contiguous_1_to_N = True`)
  - `Tabel SEQ`: **96** (`contiguous_1_to_N = True`)
  - Referensi silang tubuh teks di luar rentang: **0**.

---

## 4. Sapuan Judul Sistem Lintas Dokumen (Target: 0 Sisa Judul Lama)

| Dokumen | Sampul / Subjudul Utama | Tabel Info / Nama Proyek | Temuan Judul Lama (`Operasional` / `SIO`) | Kata Sifat `"operasional"` yang Dipertahankan |
|---|---|---|---|---:|
| `Project_Charter_SumberPVC_Agile_v2` | `Sistem Informasi Administrasi Kepegawaian dan Persediaan Barang Jadi pada Sumber PVC Outsole Tali Jepit` | `Nama singkat sistem: Sumber-PVC` | **0** | 7 |
| `WBS Sumber PVC Berbasis Sprint_v2` | `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT` | *(tabel WBS)* | **0** | 5 |
| `SRS_SumberPVC_v2` | `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT` | Sama (Title Case) | **0** | 18 |
| `SDD_SumberPVC_v2` | `SISTEM INFORMASI ADMINISTRASI KEPEGAWAIAN DAN PERSEDIAAN BARANG JADI PADA SUMBER PVC OUTSOLE TALI JEPIT` | Sama (Title Case) | **0** sebagai nama aktif *(1 kutipan historis Sisi A di Lampiran 3 `T103R13C2` untuk mencatat perubahan yang telah diselesaikan)* | 22 |
| Diagram (`SDD_Context_Diagram`, `ERD_Lengkap`) | Pusat konteks & judul ERD | Konsisten | **0** | — |
| Google Sheet (`Sprint_SumberPVC`) | `DASHBOARD!B2` | Sama (Title Case + `(Sumber-PVC)`) | **0** | 2 (`RISK-04`, `TASK-052`) |

### Sapuan Istilah SDD 1D (`Laporan KP`, `[KP]`, `Alpha`, `tiga peran`, `sembilan`)
- `Alpha` / `alpha`: **0** kemunculan di seluruh SDD (seluruhnya diubah ke `Tanpa Keterangan` / `tanpa keterangan`, termasuk di `AD-17`).
- `tiga peran`: **0** kemunculan.
- `[KP]`: hanya tersisa **1** di catatan historis `Tabel 1` baris `v2.0` (penjelasan konvensi K5 bahwa `[KODE] & [SPR]` menggantikan `[KP]`).
- `Laporan KP` / `sembilan`: **0** di seluruh narasi BAB I–VI; hanya tersisa **3 baris** rekaman historis audit perbedaan dokumen lama pada Tabel PK (`Lampiran 2` `PK-04, PK-14, PK-32`).

---

## 5. Keutuhan Zona Terlarang & Item Memerlukan Konfirmasi User
- **Zona Terlarang (`git status --short docx drawio "Diagram Activity" docs-revisi`):** seluruhnya utuh (`0` berkas termodifikasi atau tertimpa).
- **Item `[PERLU DIISI]`:** Konfirmasi NIM final anggota tim (`2350081079 / 2350081080 / 2350081089 / 2350081085` vs `250081079 / 250081080 / 250081089 / 235008185`), tercatat lengkap di [`JUDUL_AUDIT.md`](file:///c:/xampp/htdocs/sumber-pvc/capstone-docs/JUDUL_AUDIT.md) dan `SDD_SumberPVC_v2.docx` Lampiran 3 baris 15.
