# Design Map: Aplikasi Kasir Titip Jual

Peta layar ↔ kebutuhan fungsional (FR) di `docs/PRD.md`. Dipakai untuk menjaga desain tetap sinkron dengan PRD.

| | |
|---|---|
| **Versi PRD acuan** | 1.5 (PRD terbaru 1.6; SCR-05, SCR-13, SCR-15 menunggu revisi) |
| **Terakhir disinkronkan** | 5 November 2026 |
| **Cakupan** | MVP (prioritas M di PRD bagian 12.1) |
| **File desain** | [Kasir Titip Jual Kampus](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) (kanvas Design; nama artboard memuat SCR-ID, FR, dan versi PRD) |

## Aturan sinkron

1. Setiap PRD naik versi, baca baris baru di *Riwayat perubahan* PRD dan catat FR yang berubah.
2. Cari FR tersebut di tabel di bawah. Hanya layar yang memuat FR itu yang perlu direvisi.
3. Setelah layar direvisi, ubah kolom **PRD** layar itu ke versi baru, lalu ubah **Versi PRD acuan** di atas.
4. Layar yang kolom **PRD**-nya lebih lama dari versi PRD terbaru dianggap belum dicek.
5. FR baru yang belum punya layar masuk ke tabel, atau ke daftar *FR tanpa layar* jika hanya berupa proses sistem.

Status layar: `belum` → `draf` → `review` → `final`. Status `perlu revisi <versi>` berarti layar sudah ada tapi memuat FR yang berubah.

## Daftar layar

### Akun & akses
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-01 | Login & ganti password pertama | Semua | FR-AUTH-01, 02, 04 | 1.6 | draf | [Main](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) · ganti password pertama belum |
| SCR-02 | Kelola akun (daftar & form) | Admin | FR-AUTH-03, 04 | 1.6 | draf | [AdminPengguna](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminPenggunaForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-03 | Portal "coming soon" | Supplier | FR-AUTH-02 | 1.6 | belum | |

### Master data
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-04 | Supplier (daftar & form) | Admin, Dosen | FR-MD-01, 09 | 1.6 | draf | [AdminSupplier](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminSupplierForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-05 | Produk (daftar & form, pilih showcase) | Admin, Dosen | FR-MD-02, 06, 07, 09, 10 | 1.5 | perlu revisi 1.6 | [AdminProduk](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminProdukForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-06 | Showcase (Rak Umum, Kulkas) | Admin | FR-MD-04 | 1.6 | draf | [AdminLokasi](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminLokasiForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-07 | Penempatan & rincian harga jual | Admin, Dosen | FR-MD-05, 06, 07, 09 | 1.6 | draf | [AdminPenempatanForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminAkhiriPenempatan](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |

### Stok
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-08 | Barang masuk & tanda terima titip (PDF) | Kasir, Admin | FR-STK-01 | 1.6 | belum | |
| SCR-09 | Retur, rusak & kedaluwarsa (+ verifikasi Admin) | Kasir, Admin | FR-STK-03 | 1.6 | belum | |
| SCR-10 | Pindah stok antar-showcase | Kasir, Admin | FR-STK-04 | 1.6 | belum | |
| SCR-11 | Stok per showcase | Admin, Dosen | FR-STK-08 | 1.6 | belum | |
| SCR-12 | Stok opname | Kasir, Admin | FR-STK-06 | 1.6 | belum | |

### Kasir (POS)
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-13 | Keranjang POS (cari item, pilih showcase) | Kasir, Admin | FR-POS-01, 02, 03, FR-STK-05 | 1.5 | perlu revisi 1.6 | [Kasir](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-14 | Pembayaran QRIS & konfirmasi | Kasir, Admin | FR-POS-04, 05, 06, 08 | 1.6 | draf | [Pembayaran](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [NominalBeda](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-15 | Struk di layar | Kasir, Admin | FR-POS-07 | 1.5 | perlu revisi 1.6 | [Lunas](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-16 | Riwayat transaksi, void & ajukan refund | Kasir, Admin | FR-POS-06, FR-RFD-01 | 1.6 | draf | [RiwayatKasir](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [RiwayatRefund](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) · void memakai template modal |
| SCR-17 | Rekap per kasir | Admin, Dosen | FR-KSR-01 | 1.6 | belum | |

### Keuangan
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-18 | Proses refund (transfer & bukti) | Admin | FR-RFD-03, 04, 05 | 1.6 | belum | |
| SCR-19 | Rekonsiliasi harian QRIS | Admin | FR-REK-01, 04, 05, 06, 07, 08 | 1.6 | draf | [AdminRekonsiliasi](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-20 | Pencairan: daftar periode & detail draf | Admin | FR-PCR-01, 03, 04, 06, 07, 12, 13 | 1.6 | draf | [AdminPencairan](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminPencairanDetail](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) · catat transfer & bukti belum |
| SCR-21 | Kotak persetujuan Dosen (refund, pencairan, TANPA_DANA, markup, opname Admin, akun Dosen, rekening) | Dosen | FR-RFD-02, FR-PCR-05, 12, FR-REK-07, FR-SET-01, FR-STK-06, FR-AUTH-03 | 1.6 | belum | |

### Laporan & pengaturan
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-22 | Laporan (pilih, filter, unduh PDF/CSV) | Semua sesuai hak | FR-LAP-01, 02, 03, 04 | 1.6 | belum | |
| SCR-23 | Pengaturan sistem | Admin | FR-SET-01, 02, 03, 04, 05 | 1.6 | draf | [AdminPengaturan](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |

## FR tanpa layar (proses sistem)

| FR | Keterangan | PRD |
|---|---|:-:|
| FR-STK-02 | Stok berkurang/bertambah otomatis saat LUNAS dan refund | 1.6 |
| FR-POS-06 (sebagian) | Transaksi menunggu pembayaran kedaluwarsa otomatis setelah 15 menit | 1.6 |
| FR-PCR-02 | Job Jumat 00.05 membuat draf pencairan | 1.6 |
| FR-AUD-01 | Pencatatan audit log (layar pencarian = FR-AUD-02, opsional) | 1.6 |

## Di luar cakupan peta ini

Fitur opsional (S/C, PRD 12.2) dan tahap showcase berbayar (T, PRD 12.3) belum dipetakan. Tambahkan layarnya ketika fitur itu masuk pengerjaan.

## Artboard di luar peta

| Artboard | Isi | FR | PRD |
|---|---|---|:-:|
| AdminDashboard | Ringkasan hari ini dan rekap kasir | FR-DSB-01 (C), FR-KSR-01 | 1.6 |
| PanduanDesain | Warna, huruf, komponen dasar | - | 1.6 |
| ModalKonfirmasi | Template modal (biasa, bahaya, alasan wajib, peringatan) | - | 1.6 |

## Catatan sinkron 5 November 2026

- Showcase berbayar dikeluarkan dari desain: halaman pemilik showcase dan tagihan TAGIH dihapus, menu "Pemilik & showcase" menjadi "Lokasi" (Rak Umum, Kulkas). Diganti lagi menjadi "Showcase" di PRD 1.5.
- Biaya dingin tampil sebagai dana usaha pengelola, termasuk di draf pencairan. Penerima pencairan hanya supplier.
- Layar pembayaran kembali menampilkan gambar QRIS (FR-POS-04) dan Pengaturan kembali punya unggah gambar QRIS (FR-SET-03).
- Akun operasional satu peran (FR-AUTH-02); tidak ada pemilihan peran setelah login.
- Tombol cetak struk dihapus karena printer opsional (FR-POS-11, C).
- Menu Stok ditambahkan di sidebar Kasir dan Admin; layarnya (SCR-08 sampai 12) belum didesain.

## Catatan sinkron PRD 1.5 (5 November 2026)

- FR-POS-04 dan FR-SET-03 berubah: QRIS memakai QRIS cetak di meja kasir. SCR-14 tidak lagi menampilkan gambar QRIS dan langkah 1–3; kasir menyebutkan nominal ke pembeli. SCR-23 tidak lagi punya unggah gambar QRIS.
- Layar lain sudah dicek terhadap 1.5 dan tidak memuat FR yang berubah, jadi hanya kolom PRD-nya yang dinaikkan.
- Istilah "Lokasi" diganti "Showcase" (glosarium, FR-MD-04, dan istilah di FR-MD-05, 06, FR-STK-06, 08, FR-POS-02, FR-LAP-02). Semua artboard memakai label "Showcase"; SCR-06, SCR-10, dan SCR-11 berganti nama. Nama artboard AdminLokasi dan AdminLokasiForm dibiarkan sesuai kanvas.

## Catatan PRD 1.6 (5 November 2026), belum disinkronkan desain

- FR-MD-10: opsi "Tersedia dingin" dihapus. Form produk (SCR-05) diganti daftar centang showcase aktif, Rak Umum tercentang default; satu penempatan dibuat per showcase.
- FR-POS-02, 03: satu baris keranjang = satu penempatan. Produk dengan satu penempatan langsung masuk keranjang; lebih dari satu → kasir wajib memilih showcase (nama, harga, stok) sebelum masuk keranjang. Nama showcase selalu tampil di baris keranjang; "(dingin)" jadi label tambahan untuk Kulkas (SCR-13).
- FR-POS-07: struk menampilkan nama showcase per item (SCR-15).
- Layar lain sudah dicek: tidak memuat FR yang berubah, jadi kolom PRD-nya dinaikkan ke 1.6. Setelah SCR-05, SCR-13, SCR-15 direvisi, ubah statusnya dan naikkan versi acuan ke 1.6.
