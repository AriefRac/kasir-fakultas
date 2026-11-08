# Design Map: Aplikasi Kasir Titip Jual

Peta layar ↔ kebutuhan fungsional (FR) di `docs/PRD.md`. Dipakai untuk menjaga desain tetap sinkron dengan PRD.

| | |
|---|---|
| **Versi PRD acuan** | 1.9 |
| **Terakhir disinkronkan** | 8 November 2026 (PRD 1.9) |
| **Cakupan** | MVP (prioritas M di PRD bagian 12.1) |
| **File desain** | [Kasir Titip Jual Kampus](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) (kanvas Design; nama artboard memuat SCR-ID, FR, dan versi PRD) |
| **Acuan visual** | `docs/design.md` (tema B: token warna, huruf, komponen) dan artboard Panduan desain |
| **Halaman kanvas** | Panduan desain · Masuk · Kasir · Admin · Dashboard & operasional · Admin · Keuangan · Admin · Master data · Admin · Sistem · Arsip & eksplorasi (pembagian per peran, lalu per grup sidebar; detail di `docs/design.md` bagian 8) |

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
| SCR-01 | Login & ganti password pertama | Semua | FR-AUTH-01, 02, 04 | 1.9 | draf | [Main](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) · ganti password pertama belum |
| SCR-02 | Kelola akun (daftar & form) | Admin | FR-AUTH-03, 04 | 1.9 | draf | [AdminPengguna](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminPenggunaForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-03 | Portal "coming soon" | Supplier | FR-AUTH-02 | 1.9 | belum | |

### Master data
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-04 | Supplier (daftar & form) | Admin, Dosen | FR-MD-01, 09 | 1.9 | draf | [AdminSupplier](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminSupplierForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-05 | Produk (daftar, tambah dengan pilih showcase, ubah) | Admin, Dosen | FR-MD-02, 06, 07, 09, 10 | 1.9 | draf | [AdminProduk](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminProdukBaru](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminProdukForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-06 | Showcase (Rak Umum, Kulkas) | Admin | FR-MD-04 | 1.9 | draf | [AdminLokasi](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminLokasiForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-07 | Penempatan & rincian harga jual | Admin, Dosen | FR-MD-05, 06, 07, 09 | 1.9 | draf | [AdminPenempatanForm](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminAkhiriPenempatan](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |

### Stok
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-08 | Barang masuk & tanda terima titip (PDF) | Kasir, Admin | FR-STK-01 | 1.9 | belum | |
| SCR-09 | Retur, rusak & kedaluwarsa (+ verifikasi Admin) | Kasir, Admin | FR-STK-03 | 1.9 | belum | |
| SCR-10 | Pindah stok antar-showcase | Kasir, Admin | FR-STK-04 | 1.9 | belum | |
| SCR-11 | Stok per showcase | Admin, Dosen | FR-STK-08 | 1.9 | belum | |
| SCR-12 | Stok opname | Kasir, Admin | FR-STK-06 | 1.9 | belum | |

### Kasir (POS)
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-13 | Keranjang POS (cari item, pilih showcase, peringatan keluar) | Kasir, Admin | FR-POS-01, 02, 03, 06, FR-STK-05 | 1.9 | draf | [Kasir](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [KasirPilihShowcase](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-14 | Pembayaran QRIS, konfirmasi & batalkan | Kasir, Admin | FR-POS-04, 05, 06, 08 | 1.9 | draf | [Pembayaran](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [NominalBeda](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-15 | Struk di layar | Kasir, Admin | FR-POS-07 | 1.9 | draf | [Lunas](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-16 | Riwayat transaksi & ajukan refund | Kasir, Admin | FR-RFD-01, LAP-01 | 1.9 | draf | [RiwayatKasir](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [RiwayatRefund](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) · batalkan memakai modal alasan wajib di SCR-14 |
| SCR-17 | Rekap per kasir | Admin, Dosen | FR-KSR-01 | 1.9 | belum | |

### Keuangan
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-18 | Proses refund (transfer & bukti) | Admin | FR-RFD-03, 04, 05 | 1.9 | belum | |
| SCR-19 | Rekonsiliasi harian QRIS | Admin | FR-REK-01, 04, 05, 06, 07, 08 | 1.9 | draf | [AdminRekonsiliasi](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |
| SCR-20 | Pencairan: daftar periode & detail draf | Admin | FR-PCR-01, 03, 04, 06, 07, 12, 13 | 1.9 | draf | [AdminPencairan](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs), [AdminPencairanDetail](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) · catat transfer & bukti belum |
| SCR-21 | Kotak persetujuan Dosen (refund, pencairan, TANPA_DANA, markup, opname Admin, akun Dosen, rekening) | Dosen | FR-RFD-02, FR-PCR-05, 12, FR-REK-07, FR-SET-01, FR-STK-06, FR-AUTH-03 | 1.9 | belum | |

### Laporan & pengaturan
| ID | Layar | Role | FR | PRD | Status | Link desain |
|---|---|---|---|:-:|---|---|
| SCR-22 | Laporan (pilih, filter, unduh PDF/CSV) | Semua sesuai hak | FR-LAP-01, 02, 03, 04 | 1.9 | belum | |
| SCR-23 | Pengaturan sistem | Admin | FR-SET-01, 02, 03, 04, 05 | 1.9 | draf | [AdminPengaturan](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) |

## FR tanpa layar (proses sistem)

| FR | Keterangan | PRD |
|---|---|:-:|
| FR-STK-02 | Stok berkurang/bertambah otomatis saat LUNAS dan refund | 1.9 |
| FR-PCR-02 | Job Jumat 00.05 membuat draf pencairan | 1.9 |
| FR-AUD-01 | Pencatatan audit log (layar pencarian = FR-AUD-02, opsional) | 1.9 |

## Di luar cakupan peta ini

Fitur opsional (S/C, PRD 12.2) dan tahap showcase berbayar (T, PRD 12.3) belum dipetakan. Tambahkan layarnya ketika fitur itu masuk pengerjaan.

## Artboard di luar peta

| Artboard | Isi | FR | PRD |
|---|---|---|:-:|
| AdminDashboard | Ringkasan hari ini dan rekap kasir | FR-DSB-01 (C), FR-KSR-01 | 1.9 |
| PanduanDesain | Warna, huruf, komponen dasar | - | 1.9 |
| ModalKonfirmasi | Template modal (biasa, bahaya, alasan wajib, peringatan) | - | 1.9 |
| EksplorasiWarna | Tiga arah warna (A, B, C); B dipilih | - | - |
| AdminDashboardTemaB | Arsip uji coba tema B, sama dengan AdminDashboard; boleh dihapus | - | 1.9 |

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

## Catatan sinkron PRD 1.6 (5 November 2026)

- FR-MD-10: opsi "Tersedia dingin" dihapus dari desain. Artboard baru **AdminProdukBaru** (Tambah produk) berisi daftar centang showcase aktif; Rak Umum tercentang default, tiap baris menampilkan harga jual showcase itu, dan catatan di bawah tombol menyebut jumlah penempatan yang akan dibuat. Di Ubah produk (AdminProdukForm), centang diganti tombol "Tambah ke showcase lain" (nonaktif jika produk sudah ada di semua showcase aktif). Tombol "Tambah produk" di daftar produk mengarah ke AdminProdukBaru.
- FR-POS-02: produk dengan lebih dari satu penempatan tampil sebagai satu kartu ("2 showcase", rentang harga). Mengetuk kartu membuka dialog pemilihan showcase (nama, harga jual, stok); artboard baru **KasirPilihShowcase**. Produk dengan satu penempatan tetap langsung masuk keranjang. Scan barcode penempatan melewati dialog (dicatat di Ubah produk).
- FR-POS-03: baris keranjang sudah menampilkan nama showcase; label "Dingin" tetap sebagai tanda tambahan.
- FR-POS-07: struk menampilkan "Nama · Showcase", dan "(dingin)" untuk Kulkas, sesuai contoh 5.3.
- Ikut dirapikan agar konsisten: ringkasan item di Riwayat, Rekonsiliasi, dan Dashboard memakai "Nama · Showcase"; teks yang masih menyebut "Tersedia dingin" di Tambah supplier, Ubah showcase, dan Akhiri penempatan diganti; panduan desain menyebut nama showcase selalu tampil.
- Semua judul artboard dan panduan desain sekarang menyebut PRD 1.6.

## Catatan tema B (5 November 2026)

- Tema B diterapkan ke semua artboard: sidebar plum #2A1E47 dengan wordmark Unbounded tanpa ikon logo (nama kini Inkubasi FST), latar halaman #F7F6F3, kartu dan tabel putih bergaris #E6E2DA, teal #0F766E untuk grafik, progres pencairan, dan ikon uang. Login memakai kartu putih dengan wordmark.
- Warna peran Dosen disamakan dengan teal tema (#0F766E di #E1F3F1).
- Panduan desain diperbarui (permukaan dan sidebar, aksen teal, wordmark, contoh sidebar dan kartu data, aturan boleh/jangan). Versi teksnya `docs/design.md`.
- Bukan perubahan PRD: tidak ada FR yang berubah, jadi versi PRD acuan tetap 1.6.

## Catatan PRD 1.7 (7 November 2026), belum disinkronkan desain

- FR-POS-06: transaksi baru disimpan saat LUNAS; status Menunggu, Dibatalkan, dan Kedaluwarsa dihapus. Satu kasir hanya punya satu transaksi berjalan.
- SCR-14: modal pembayaran tidak bisa ditutup tanpa konfirmasi atau Batalkan. Batalkan setelah Bayar membuka modal alasan wajib (template ModalKonfirmasi jenis 3). Pindah menu saat transaksi berjalan juga meminta konfirmasi yang sama.
- SCR-16: hapus baris "Dibatalkan" (contoh TRX-0049), chip "1 dibatalkan", dan filter status Dibatalkan dan Kedaluwarsa. Riwayat hanya berisi transaksi LUNAS, DIREFUND_SEBAGIAN, DIREFUND, dan TANPA_DANA. Pembatalan dilihat lewat audit log, bukan riwayat.
- SCR-19: mutasi tanpa transaksi tidak lagi dipulihkan ke transaksi Kedaluwarsa; Admin melihat log pembatalan dengan nominal dan waktu yang sama (FR-REK-08).
- SCR-23: hapus pengaturan "batas waktu pembayaran" (FR-SET-04).
- FR-POS-06 (kedaluwarsa otomatis) dihapus dari daftar FR tanpa layar.

## Catatan nama aplikasi (7 November 2026)

- Nama aplikasi di desain: "Inkubasi FST". Sudah diterapkan 8 November 2026 (lihat catatan di bawah).

## Catatan PRD 1.8 (8 November 2026)

- Hanya mitigasi risiko (bagian 11) dan alur 9.3 langkah 9: kasir memeriksa riwayat setelah laptop mati dan membuat ulang transaksi dengan nomor referensi yang sama. Tidak ada FR yang berubah, jadi tidak ada layar yang perlu direvisi.

## Catatan sinkron PRD 1.7 dan 1.8 (8 November 2026)

- SCR-13/14 (Kasir, Pilih showcase, Pembayaran, Nominal beda): nomor TRX tidak lagi tampil sebelum lunas; keranjang berlabel "Transaksi berjalan · disimpan setelah pembayaran diterima". Tombol "Batalkan transaksi" membuka modal alasan wajib (prop `modalBatal`). Tombol tutup modal pembayaran kembali ke keranjang tanpa membatalkan transaksi; keluar dari POS atau pindah menu memakai modal peringatan "Keluar dari kasir?" (ModalKonfirmasi jenis 4, belum disambungkan ke tautan sidebar).
- SCR-16 (Riwayat & Ajukan refund): baris TRX-0049 "Dibatalkan", chip "1 dibatalkan" dan "0 menunggu", serta filter Menunggu, Dibatalkan, dan Kedaluwarsa dihapus.
- SCR-19 (Rekonsiliasi): teks mutasi tanpa transaksi merujuk log pembatalan, bukan pemulihan transaksi Kedaluwarsa.
- SCR-20 (Draf pencairan): butir cek "Tidak ada transaksi menunggu pembayaran" dihapus.
- SCR-23 (Pengaturan): kolom "Batas waktu pembayaran" dihapus.
- ModalKonfirmasi: jenis 3 menjadi "Batalkan transaksi Rp16.600?", jenis 4 menjadi "Keluar dari kasir?".
- Wordmark diganti menjadi **Inkubasi FST** di semua sidebar, Login, dan Panduan desain; `docs/design.md` ikut diperbarui. Chip status "Dibatalkan" di Panduan dihapus.
- Semua judul artboard sekarang menyebut PRD 1.8. Arsip EksplorasiWarna tidak diubah.

## Catatan sinkron lanjutan PRD 1.7–1.8 (8 November 2026)

- SCR-14: tombol tutup ("Kembali ke keranjang") di modal pembayaran dihapus dari Kasir, Pilih showcase, Pembayaran, dan Nominal beda. FR-POS-06 meminta alasan wajib untuk keluar dari layar pembayaran, jadi jalan keluarnya hanya "Pembayaran diterima" atau "Batalkan transaksi". Ini mengoreksi catatan sebelumnya yang membolehkan kembali ke keranjang tanpa alasan.
- SCR-13: modal "Keluar dari kasir?" (template jenis 4) sekarang tersambung. Di artboard Kasir dan Pilih showcase, klik menu Riwayat transaksi, Stok, atau Keluar saat keranjang berisi membuka modal ini (prop `modalKeluar`). "Kosongkan dan keluar" lalu menuju halaman tujuan.
- SCR-16: filter status ditambah "Direfund sebagian" dan "Tanpa dana" sesuai diagram status 6.4. Ringkasan barang di semua baris memakai "Nama · Showcase". Ditambah petunjuk pemulihan setelah laptop mati (PRD 1.8, alur 9.3 langkah 9): cari no. referensi; jika tidak ada, ulangi transaksi dengan no. referensi yang sama.
- `docs/design.md` v1.2: acuan PRD 1.8, aturan transaksi berjalan, dan catatan implementasi Laravel Blade.

## Catatan sinkron PRD 1.9 (8 November 2026)

- PRD 1.9 hanya menetapkan teknologi frontend (Tailwind CSS, Alpine.js, ikon Lucide). Tidak ada FR yang berubah, jadi isi layar tetap; kolom PRD semua layar dan judul artboard dinaikkan ke 1.9.
- Semua ikon di 28 artboard (647 ikon) diganti ke bentuk persis Lucide (`lucide-static` 1.70.0). Panduan desain menyebut Lucide sebagai satu-satunya set ikon.
- `docs/design.md` v1.3: pemetaan token ke tema Tailwind (`@theme`), pola Alpine.js untuk layar kasir, cara memakai Lucide lewat paket Blade, dan daftar nama ikon per pemakaian.
