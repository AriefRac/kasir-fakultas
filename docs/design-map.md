# Design Map: Aplikasi Kasir Titip Jual

Peta layar ↔ kebutuhan fungsional (FR) di `docs/PRD.md`. Dipakai untuk menjaga desain tetap sinkron dengan PRD.

| | |
|---|---|
| **Versi PRD acuan** | 1.4 |
| **Terakhir disinkronkan** | 4 November 2026 |
| **Cakupan** | MVP (prioritas M di PRD bagian 12.1) |

## Aturan sinkron

1. Setiap PRD naik versi, baca baris baru di *Riwayat perubahan* PRD dan catat FR yang berubah.
2. Cari FR tersebut di tabel di bawah. Hanya layar yang memuat FR itu yang perlu direvisi.
3. Setelah layar direvisi, ubah kolom **PRD** layar itu ke versi baru, lalu ubah **Versi PRD acuan** di atas.
4. Layar yang kolom **PRD**-nya lebih lama dari versi PRD terbaru dianggap belum dicek.
5. FR baru yang belum punya layar masuk ke tabel, atau ke daftar *FR tanpa layar* jika hanya berupa proses sistem.

Status layar: `belum` → `draf` → `review` → `final`.

## Daftar layar

### Akun & akses
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-01 | Login & ganti password pertama | Semua | FR-AUTH-01, 02, 04 | 1.4 | belum | |
| SCR-02 | Kelola akun (daftar & form) | Admin | FR-AUTH-03, 04 | 1.4 | belum | |
| SCR-03 | Portal "coming soon" | Supplier | FR-AUTH-02 | 1.4 | belum | |

### Master data
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-04 | Supplier (daftar & form) | Admin, Dosen | FR-MD-01, 09 | 1.4 | belum | |
| SCR-05 | Produk (daftar & form, opsi "Tersedia dingin") | Admin, Dosen | FR-MD-02, 06, 07, 09, 10 | 1.4 | belum | |
| SCR-06 | Lokasi (Rak Umum, Kulkas) | Admin | FR-MD-04 | 1.4 | belum | |
| SCR-07 | Penempatan & rincian harga jual | Admin, Dosen | FR-MD-05, 06, 07, 09 | 1.4 | belum | |

### Stok
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-08 | Barang masuk & tanda terima titip (PDF) | Kasir, Admin | FR-STK-01 | 1.4 | belum | |
| SCR-09 | Retur, rusak & kedaluwarsa (+ verifikasi Admin) | Kasir, Admin | FR-STK-03 | 1.4 | belum | |
| SCR-10 | Pindah stok antar-lokasi | Kasir, Admin | FR-STK-04 | 1.4 | belum | |
| SCR-11 | Stok per lokasi | Admin, Dosen | FR-STK-08 | 1.4 | belum | |
| SCR-12 | Stok opname | Kasir, Admin | FR-STK-06 | 1.4 | belum | |

### Kasir (POS)
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-13 | Keranjang POS (cari item, pilih versi dingin) | Kasir, Admin | FR-POS-01, 02, 03, FR-STK-05 | 1.4 | belum | |
| SCR-14 | Pembayaran QRIS & konfirmasi | Kasir, Admin | FR-POS-04, 05, 06, 08 | 1.4 | belum | |
| SCR-15 | Struk di layar | Kasir, Admin | FR-POS-07 | 1.4 | belum | |
| SCR-16 | Riwayat transaksi, void & ajukan refund | Kasir, Admin | FR-POS-06, FR-RFD-01 | 1.4 | belum | |
| SCR-17 | Rekap per kasir | Admin, Dosen | FR-KSR-01 | 1.4 | belum | |

### Keuangan
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-18 | Proses refund (transfer & bukti) | Admin | FR-RFD-03, 04, 05 | 1.4 | belum | |
| SCR-19 | Rekonsiliasi harian QRIS | Admin | FR-REK-01, 04, 05, 06, 07, 08 | 1.4 | belum | |
| SCR-20 | Pencairan: daftar periode & detail draf | Admin | FR-PCR-01, 03, 04, 06, 07, 12, 13 | 1.4 | belum | |
| SCR-21 | Kotak persetujuan Dosen (refund, pencairan, TANPA_DANA, markup, opname Admin, akun Dosen, rekening) | Dosen | FR-RFD-02, FR-PCR-05, 12, FR-REK-07, FR-SET-01, FR-STK-06, FR-AUTH-03 | 1.4 | belum | |

### Laporan & pengaturan
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-22 | Laporan (pilih, filter, unduh PDF/CSV) | Semua sesuai hak | FR-LAP-01, 02, 03, 04 | 1.4 | belum | |
| SCR-23 | Pengaturan sistem | Admin | FR-SET-01, 02, 03, 04, 05 | 1.4 | belum | |

## FR tanpa layar (proses sistem)

| FR | Keterangan | PRD |
|---|---|:-:|
| FR-STK-02 | Stok berkurang/bertambah otomatis saat LUNAS dan refund | 1.4 |
| FR-POS-06 (sebagian) | Transaksi menunggu pembayaran kedaluwarsa otomatis setelah 15 menit | 1.4 |
| FR-PCR-02 | Job Jumat 00.05 membuat draf pencairan | 1.4 |
| FR-AUD-01 | Pencatatan audit log (layar pencarian = FR-AUD-02, opsional) | 1.4 |

## Di luar cakupan peta ini

Fitur opsional (S/C, PRD 12.2) dan tahap showcase berbayar (T, PRD 12.3) belum dipetakan. Tambahkan layarnya ketika fitur itu masuk pengerjaan.
