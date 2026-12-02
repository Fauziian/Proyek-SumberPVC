# Audit Lebar Tabel, Gambar Lebar, dan Konsistensi Font — `SDD_SumberPVC_v2.docx`

Tanggal audit: 2 Desember 2026

## 1. Geometri Halaman SDD (`word/document.xml`)
- **Section 0 & Section 1** (Sampul, Informasi Dokumen, Daftar Isi/Gambar/Tabel): A4 portrait (`11906 dxa`), margin kiri `1417 dxa`, kanan `1417 dxa` -> **lebar teks berguna = `9072 dxa` (`16.00 cm`)**.
- **Section 2 & Section 3** (Batang tubuh BAB I–VI & Lampiran): A4 portrait (`11906 dxa`), margin kiri `2268 dxa` (`4.00 cm`), kanan `1701 dxa` (`3.00 cm`) -> **lebar teks berguna = `7937 dxa` (`14.00 cm`)**.

Seluruh tabel dan gambar di Section 2/3 wajib memiliki lebar `<= 7937 dxa` (`14.00 cm`) dan layout tabel tetap (`w:tblLayout w:type="fixed"`, `w:tblInd="0"`), serta penyisipan titik pisah aman (`\u200b` setelah `_`, `,`, `.`, `/`, `(`) pada token panjang tak terputus.

## 2. Daftar Tabel Melampaui Batas / Berisiko Autofit (`T00`–`T105`)

| Index | Caption / Tabel | Ukuran | Masalah Saat Ini (`dxa`) | Target Lebar & Proporsi (`dxa`) |
|---|---|---|---|---|
| `T00` | Tabel 1 / Informasi Dokumen (Sec 0) | 8x2 | `tblW=9084`, `gsum=9084` (+12 dxa melebihi `9072`) | `9072` (`[1515, 7557]`), `fixed` |
| `T14` | Tabel 12. Tanggung jawab setiap lapisan | 6x4 | `gsum=8481` (> `7937`), `autofit` | `7937` (`[1200, 1950, 1750, 3037]`), `fixed` |
| `T46` | Tabel 37. Keputusan rancangan basis data fisik | 13x3 | `gsum=9806` (> `7937`), `autofit`, token `61` huruf | `7937` (`[1350, 5487, 1100]`), `fixed`, `Courier New` diselaraskan |
| `T48` | **Tabel 39. Kamus data tabel `users`** | 10x6 | **`gsum=10417`** (> `7937`), kolom `Tipe logis=5476` mendesak `Keterangan=1293`, font campur `Courier New` & italic | `7937` (`[436, 1468, 1627, 556, 754, 3096]`), `fixed`, font `Times New Roman` seragam |
| `T49`–`T63` | Tabel 40–54. Kamus data 15 tabel lainnya | 6 cols | `lay=autofit` berisiko melebar pada nama kolom `snake_case`, serta beberapa sel (`T49–T51`) memakai `Courier New` | Diseragamkan ke `7937` (`[436, 1468, 1627, 556, 754, 3096]`), `fixed`, `Times New Roman` seragam |
| `T64` | Tabel 55. Relasi antartabel | 15x6 | **`gsum=14193`** (> `7937`), `autofit` | `7937` (`[420, 1100, 1400, 2350, 1100, 1567]`), `fixed` |
| `T65` | Tabel 56. Batasan data | 17x5 | **`gsum=10301`** (> `7937`), `autofit` | `7937` (`[420, 1400, 2750, 2367, 1000]`), `fixed` |
| `T67` | Tabel 58. Daftar halaman antarmuka | 23x5 | **`gsum=9743`** (> `7937`), `autofit` | `7937` (`[680, 1300, 2900, 2257, 800]`), `fixed` |
| `T90` | Tabel 81. Deskripsi komponen | 9x5 | **`gsum=9755`** (> `7937`), `autofit` | `7937` (`[420, 1400, 2150, 2000, 1967]`), `fixed` |
| `T91` | Tabel 82. Komponen backend | 10x4 | `gsum=8540` (> `7937`), `autofit` | `7937` (`[420, 2500, 3217, 1800]`), `fixed` |
| `T102` | Tabel 93. Daftar Perlu Konfirmasi (PK) | 37x4 | **`gsum=9703`** (> `7937`), `autofit` | `7937` (`[720, 2900, 1550, 2767]`), `fixed` |
| Lainnya (`Sec 2/3`) | Seluruh tabel lain yang `lay=autofit` | variasi | Berpotensi melebar bila ada token panjang | Set `w:tblLayout="fixed"`, `w:tblInd="0"`, `sum(gridCol)==7937`, `w:tblHeader` (header ulang lintas halaman) & `w:cantSplit` (anti potong baris) |

## 3. Ketidakseragaman Font Kamus Data (`T48`–`T63`)
- Tabel `T48` (`users`), `T49` (`karyawan`), `T50` (`absensi`), `T51` (`komponen_gaji`) memiliki campuran run berfont `Courier New` pada kolom Keterangan, sementara `T52`–`T63` tidak memakai `Courier New`.
- Italic pada `T48`–`T63` hanya ditemukan pada istilah asing sah (`Hash`, `remember me`, `legacy`). Penyeragaman mempertahankan italic tersebut dan menghapus override `Courier New` di seluruh `T48`–`T63` agar mengikuti `Times New Roman`.

## 4. Gambar Melebihi Lebar Berguna `14.00 cm` (Section 2/3)
Tercatat **22 gambar** berukuran `14.73 cm` s.d. `15.24 cm` (`P063, P074, P092, P102, P221, P227, P370, P375, P395, P400, P405, P442, P446, P450, P477, P481, P510, P519, P524, P533, P843, P876`), ditambah sejumlah gambar `14.22 cm` (`G16, G17, G20, G21, G24, G35..G38`) yang sedikit melampaui `14.00 cm`. Seluruh gambar dalam Section 2/3 akan diskalakan proporsional ke maksimal `13.80 cm` (`<= 14.00 cm`).
