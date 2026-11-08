# PRD: Aplikasi Kasir Titip Jual & Showcase Kampus

| | |
|---|---|
| **Versi** | 1.9 (Draf) |
| **Tanggal** | 8 November 2026 |
| **Penyusun** | Arief |
| **Status** | Draf untuk ditinjau |

### Riwayat perubahan
| Versi | Perubahan |
|---|---|
| 1.0 | Draf awal. |
| 1.1 | 15% diubah dari pajak tempat menjadi **markup dari harga beli** (tanpa pembulatan). Ditambah **biaya dingin** untuk barang di kulkas (contoh Rp500/pcs, masuk ke pemilik kulkas). Pemilik showcase sekarang bisa berupa **organisasi** (fakultas, prodi, UKM), tidak hanya perorangan. |
| 1.2 | Hasil diskusi role dan MVP. Akun dipisah menjadi **akun operasional** dan **akun portal**. Admin boleh bertransaksi, tetapi persetujuan tetap di Dosen Pengawas (satu orang). **Shift dihapus**. Refund, kurang/lebih bayar, stok opname, dan LAP-08 masuk MVP. Fitur MVP diurutkan menjadi wajib dan opsional. |
| 1.3 | Hasil diskusi rekonsiliasi dan pencairan. Ditambah alur rekonsiliasi harian, status TANPA_DANA (kerugian ditanggung pengelola), dana belum teridentifikasi, batas masuknya refund, pengawasan perubahan rekening, dan biaya transfer yang ditanggung pengelola untuk sementara. Pertanyaan terbuka disusun per role. |
| 1.4 | **Showcase berbayar ditunda** sampai perjanjian disepakati: lemari pihak lain, biaya showcase, mode POTONG/TAGIH, LAP-05, dan LAP-06 keluar dari MVP. Barang dingin dicatat lewat lokasi (Rak Umum atau Kulkas) dengan satu produk dan stok per lokasi. **Biaya dingin masuk dana usaha** bersama markup, tanpa transfer terpisah. Perangkat MVP hanya laptop, sehingga struk tampil di layar dan cetak menjadi opsional. |
| 1.5 | Pembayaran memakai **QRIS cetak di meja kasir**. Layar pembayaran hanya untuk kasir, tidak ditunjukkan ke pembeli, dan tidak menampilkan gambar QRIS; kasir menyebutkan nominal ke pembeli. FR yang berubah: FR-POS-04, FR-SET-03; ikut disesuaikan: alur 9.3 dan risiko salah ketik nominal (bagian 11). Istilah **"Lokasi" diganti "Showcase"** di seluruh PRD dan layar; Rak Umum dan Kulkas adalah showcase milik pengelola, sedangkan lemari pihak lain disebut showcase berbayar (tetap ditunda). FR yang berubah: FR-MD-04 dan glosarium; ikut disesuaikan istilahnya: FR-MD-05, 06, FR-STK-06, 08, FR-POS-02, FR-LAP-02, LAP-01, 04, 07, matriks 4.2, alur 9.1–9.5, dan bagian 12.1. Model data tidak berubah. |
| 1.6 | Pilihan **"Tersedia dingin" dihapus**: "dingin" bukan sifat produk, melainkan akibat penempatan di showcase berjenis Kulkas. Saat mendaftarkan produk, Admin memilih satu atau lebih showcase, dan sistem membuat satu penempatan per showcase. Di POS dan struk, **nama showcase selalu tampil** di setiap baris; label "(dingin)" menjadi tanda tambahan untuk Kulkas. Satu baris keranjang = satu penempatan. Ditambah pertanyaan terbuka soal mengenali asal showcase barang yang identik secara fisik. FR yang berubah: FR-MD-10, FR-POS-02, FR-POS-03, FR-POS-07; ikut disesuaikan: contoh struk 5.3, kriteria penerimaan 6.4, alur 9.2 dan 9.3, risiko di bagian 11, pertanyaan 13.8, dan Lampiran A. |
| 1.7 | **Transaksi baru disimpan saat LUNAS.** Status MENUNGGU_PEMBAYARAN, DIBATALKAN, dan KEDALUWARSA dihapus. Setiap kasir hanya punya **satu transaksi berjalan**; keranjang dan pembayaran yang belum dikonfirmasi hanya ada di layar POS dan **direset** jika kasir membatalkan, keluar dari POS, atau pindah menu. Pembatalan setelah kasir menekan Bayar meminta konfirmasi dengan alasan wajib dan dicatat di audit log beserta isi keranjang dan total. Nomor transaksi dibuat saat LUNAS sehingga tidak ada nomor yang terlewat. **Tech stack ditetapkan**: Laravel monolit (Blade), MySQL, DomPDF, Laravel Scheduler. FR yang berubah: FR-POS-05, FR-POS-06, FR-POS-08, FR-SET-04, FR-REK-08, FR-AUD-01; ikut disesuaikan: ruang lingkup 2.1, matriks 4.2, diagram status dan kriteria penerimaan 6.4, catatan model data `payments`, alur 9.3 dan 9.6, bagian 10 (keputusan teknis), risiko di bagian 11, prioritas 12.1, dan pertanyaan 13.2. |
| 1.8 | Mitigasi laptop mati setelah pembeli membayar: kasir memeriksa riwayat setelah login dan membuat ulang transaksi dengan nomor referensi yang sama. Tidak ada FR yang berubah; yang disesuaikan: risiko di bagian 11 dan alur 9.3. |
| 1.9 | Keputusan teknis frontend: **Tailwind CSS** dengan token warna dari `docs/design.md`, **Alpine.js** untuk interaksi di sisi browser (terutama layar kasir), dan ikon **Lucide**. Tidak memakai React/Inertia atau pustaka komponen seperti Ant Design. Tidak ada FR yang berubah; yang disesuaikan: bagian 10 (Keputusan teknis). |

---

## 1. Ringkasan & Latar Belakang

### 1.1 Latar belakang
Di lingkungan kampus banyak barang dijual dengan sistem **titip jual (reseller)**. Supplier (UMKM, mahasiswa, atau civitas lain) menitipkan barang dengan **harga beli** tertentu, lalu pengelola kasir menjualnya dengan **markup 15%**. Kasirnya biasanya mahasiswa. Penjualan berlangsung di **satu tempat** sebagai dana usaha fakultas. Barang disimpan di rak atau **kulkas fakultas**, dan barang di kulkas dijual **lebih mahal Rp500** untuk menutup biaya listrik. Lemari showcase milik pihak lain masih direncanakan dan belum memiliki perjanjian.

Saat ini perhitungan dilakukan manual (catatan/spreadsheet), sehingga:
- sulit melacak barang supplier mana yang ada di rak dan di kulkas;
- harga jual dihitung manual dari harga beli dan sering tidak konsisten;
- pembagian uang ke supplier dan pengelola rawan salah hitung;
- pembayaran QRIS statis tidak tercatat otomatis, sehingga sulit dicocokkan dengan uang yang masuk;
- laporan pencairan mingguan dibuat ulang setiap Jumat.

### 1.2 Tujuan produk
1. Menghitung **harga jual otomatis** = harga beli + markup 15% + biaya dingin (jika barang ada di kulkas).
2. Menghubungkan **supplier ↔ produk ↔ showcase (rak/kulkas)** sehingga stok dan biaya dingin per unit terjual dihitung otomatis.
3. Menyiapkan struktur data untuk **showcase berbayar**, supaya dapat ditambahkan tanpa merombak sistem setelah perjanjiannya disepakati.
4. Menerima pembayaran **hanya melalui QRIS statis**, dengan konfirmasi kasir dan rekonsiliasi.
5. Menghasilkan **pencairan setiap hari Jumat** yang disetujui Dosen Pengawas, lengkap dengan laporan.
6. Menyediakan **laporan PDF dan CSV** untuk setiap pihak sesuai haknya.

### 1.3 Metrik keberhasilan
| Metrik | Target |
|---|---|
| Transaksi LUNAS yang memiliki nomor referensi QRIS | 100% |
| Selisih rekonsiliasi QRIS mingguan (sistem vs mutasi merchant) | Rp0 |
| Pencairan dibayar paling lambat Jumat pukul 16.00 WIB | ≥ 95% minggu |
| Waktu transaksi kasir (keranjang → LUNAS), median | < 60 detik |
| Harga jual yang dihitung atau diubah manual | 0 |
| Perhitungan pencairan yang dikerjakan manual di spreadsheet | 0 |

---

## 2. Ruang Lingkup

### 2.1 Termasuk (in scope)
- Manajemen akun operasional (Admin Pengelola, Dosen Pengawas, Kasir) dan akun portal (Supplier, Pemilik Showcase).
- Master data supplier, produk (harga beli), showcase (Rak Umum dan Kulkas), dan penempatan produk.
- Perhitungan harga jual otomatis dari harga beli + markup + biaya dingin.
- Stok barang titipan per showcase (masuk, pindah, terjual, retur, rusak/kedaluwarsa, opname).
- Kasir (POS) dengan pembayaran QRIS statis.
- Pembatalan transaksi dan refund.
- Rekonsiliasi pembayaran QRIS.
- Pencairan mingguan setiap Jumat ke supplier dengan alur persetujuan.
- Laporan PDF dan CSV.
- Audit log.

### 2.2 Tidak termasuk (out of scope)
- Pembayaran tunai, kartu debit/kredit, QRIS dinamis, atau payment gateway.
- Pembelian putus (pengelola membeli stok di muka).
- Diskon, promo, voucher, member/poin.
- Pemesanan online atau pengantaran.
- Akuntansi penuh dan pelaporan pajak negara.
- Banyak outlet/cabang.
- Shift kasir (buka/tutup sesi jaga).
- Pada MVP: lemari milik pihak lain, biaya showcase, mode POTONG/TAGIH, pencairan ke pemilik showcase, dan login portal (lihat 12.3).
- Transfer otomatis lewat API bank (pencairan tetap ditransfer manual oleh admin).

### 2.3 Asumsi & batasan
1. Barang dititipkan secara **konsinyasi**: supplier dibayar **harga beli hanya untuk barang yang terjual**, dan barang yang tidak laku diretur.
2. **Markup 15%** dihitung dari harga beli dan menjadi pendapatan pengelola. Harga jual **tidak dibulatkan** ke ratusan (contoh: harga beli Rp2.500 → harga jual Rp2.875).
3. **Biaya dingin** adalah tambahan harga per unit untuk barang di kulkas (default Rp500), dibayar pembeli untuk menutup biaya listrik, dan **masuk ke dana usaha yang sama dengan markup**, tanpa transfer terpisah. Biaya dingin tidak dikenai markup.
4. Ada **satu QRIS statis** (satu NMID) yang dananya masuk ke **rekening merchant milik pengelola**.
5. QRIS statis tidak membawa nominal dan tidak mengirim notifikasi ke sistem. Pembeli mengetik nominal sendiri, dan **kasir wajib memeriksa** pembayaran sebelum menekan konfirmasi (lihat FR-POS-05). Nomor referensi yang diketik kasir hanya menjadi catatan dan bahan rekonsiliasi, bukan bukti bahwa dana sudah masuk.
6. Semua nominal uang disimpan sebagai **bilangan bulat rupiah**. Persentase disimpan dalam **basis poin** (15% = 1500).
7. Zona waktu sistem adalah **WIB (Asia/Jakarta)**.
8. Akun dibagi dua jenis: **akun operasional** (satu role: Admin, Dosen, atau Kasir) dan **akun portal** (Supplier dan/atau Pemilik Showcase). Orang yang memegang keduanya memiliki dua akun terpisah.
9. **Dosen Pengawas hanya satu orang** untuk saat ini. Dosen yang berperan sebagai admin adalah orang lain dan memakai akun Admin.
10. **Sementara, sampai mekanisme pencairan dibahas (13.3)**: pencairan dilakukan tiap Jumat lewat transfer manual, biaya transfer ditanggung pengelola, dan tidak ada batas minimum pencairan.
11. Penjualan berlangsung di **satu tempat**, sebagai dana usaha fakultas.
12. Perangkat yang tersedia saat ini hanya **laptop**. Printer thermal, scanner barcode, dan soundbox belum ada dan bersifat opsional.

---

## 3. Glosarium

| Istilah | Definisi |
|---|---|
| **Pengelola** | Unit yang menjalankan kasir sebagai dana usaha fakultas, memiliki rekening merchant QRIS, serta menerima markup dan biaya dingin. |
| **Akun Operasional** | Akun untuk menjalankan aplikasi. Hanya berisi satu role: Admin, Dosen, atau Kasir. |
| **Akun Portal** | Akun untuk memantau data milik sendiri sebagai Supplier dan/atau Pemilik Showcase. |
| **Supplier** | Pihak yang menitipkan barang untuk dijual. Bisa civitas atau pihak eksternal. |
| **Harga Beli** | Harga per unit yang disepakati dengan supplier dan dibayarkan ke supplier untuk tiap unit yang terjual. |
| **Markup** | Tambahan 15% dari harga beli; pendapatan pengelola. |
| **Biaya Dingin** | Tambahan harga per unit (default Rp500) untuk barang yang dijual dari kulkas, untuk menutup biaya listrik; masuk dana usaha. |
| **Harga Jual** | Harga yang dibayar pembeli = harga beli + markup + biaya dingin (jika ada). |
| **Showcase** | Tempat barang disimpan; istilah ini juga dipakai di layar. Di MVP: **Rak Umum** dan **Kulkas**, keduanya milik pengelola dan tanpa biaya showcase. Jenis **Lemari** milik pihak lain (**showcase berbayar**) ditunda. |
| **Pemilik Showcase** | (Ditunda) Pemilik lemari: perorangan (mahasiswa, dosen, tendik) atau organisasi (prodi, UKM, ormawa). Menerima biaya showcase. |
| **Rak Umum** | Showcase bawaan milik pengelola tanpa biaya tambahan, untuk barang yang tidak disimpan di kulkas. |
| **Penempatan** | Hubungan satu produk dengan satu showcase; menyimpan stok di showcase itu dan menentukan biaya dingin serta harga jual akhirnya. |
| **Biaya Showcase** | (Ditunda) Tarif Rp per unit terjual yang **ditanggung supplier**, menjadi hak pemilik showcase. |
| **Mode POTONG** | (Ditunda) Biaya showcase dipotong dari pencairan supplier, lalu dibayarkan pengelola ke pemilik showcase. |
| **Mode TAGIH** | (Ditunda) Supplier menerima harga beli penuh, lalu sistem membuat tagihan biaya showcase yang dibayar supplier langsung ke pemilik showcase. |
| **Periode Pencairan** | Rentang waktu transaksi yang dibayarkan pada Jumat tertentu (default Jumat 00.00 sampai Kamis 23.59.59 WIB). |
| **Saldo Terbawa** | Saldo negatif supplier (akibat refund) yang dipotongkan ke periode berikutnya. |
| **No. Referensi** | Nomor referensi pembayaran QRIS (RRN atau 6 digit terakhir ID pembayaran; jumlah digit dapat diatur). |

---

## 4. Role & Hak Akses

### 4.1 Daftar role
| Role | Siapa | Tanggung jawab utama |
|---|---|---|
| **Admin Pengelola** | Staf pengelola atau dosen yang ditunjuk sebagai admin (bukan Dosen Pengawas) | Bisa memakai semua fitur operasional: master data, harga beli, tarif, akun, stok, transaksi POS, rekonsiliasi, membuat dan membayar pencairan. Tidak bisa menyetujui pencairan, refund, dan perubahan markup. |
| **Dosen Pengawas** | Satu dosen penanggung jawab | Menyetujui pencairan Jumat, refund, dan perubahan markup; mendaftarkan supplier, produk, dan penempatan baru jika Admin tidak ada; mengawasi kasir; melihat semua laporan dan audit log. |
| **Kasir** | Mahasiswa | Melayani transaksi, mengonfirmasi pembayaran QRIS, mencatat barang masuk, retur, pindah stok, dan barang rusak/kedaluwarsa; menginput stok opname. |
| **Supplier** | Penitip barang | Setelah portal aktif: melihat stok, penjualan, dan slip pencairan miliknya (baca saja). Di MVP slip dikirim Admin. |
| **Pemilik Showcase** | (Ditunda bersama showcase berbayar) Perorangan civitas, atau perwakilan organisasi | Melihat showcase miliknya, supplier yang memakai, pendapatan biaya showcase; menandai lunas tagihan mode TAGIH. |

Ketentuan khusus akun:
- **Kasir (mahasiswa)** wajib memiliki NIM dan **masa aktif** (misalnya sampai akhir semester). Akun otomatis nonaktif setelah masa aktif habis.
- **Dosen Pengawas** wajib memiliki NIDN/NIP.
- **Akun operasional** hanya berisi satu role. Setiap kasir wajib login dengan akunnya sendiri; satu akun tidak boleh dipakai bergantian.
- **Akun portal** dipakai untuk Supplier dan Pemilik Showcase. Orang yang menjadi keduanya cukup memiliki satu akun portal, dan menunya menyesuaikan data yang terhubung. Di MVP portal tampil sebagai coming soon, sehingga slip dikirim oleh Admin.
- Admin, Dosen, atau Kasir yang juga menjadi supplier atau pemilik showcase memiliki **dua akun terpisah**. Nomor identitas (NIM/NIDN/NIP) dicatat juga di data supplier dan pemilik agar sistem tahu keduanya orang yang sama.
- **Pemilik Showcase** (ditunda) didaftarkan sebagai data pemilik (perorangan atau organisasi) dengan rekening tujuan pencairan. Pemilik organisasi diwakili satu atau lebih akun penanggung jawab.

### 4.2 Matriks hak akses
Keterangan: ✔ = boleh, 👁 = lihat saja, - = tidak ada akses. Kolom Supplier berlaku setelah portal aktif. Kolom Pemilik Showcase dan baris tagihan berlaku pada tahap showcase berbayar (12.3).

| Fitur | Admin | Dosen | Kasir | Supplier | Pemilik Showcase |
|---|:-:|:-:|:-:|:-:|:-:|
| Kelola akun | ✔ | ✔ setujui akun Dosen baru | - | - | - |
| Kelola supplier & produk | ✔ | ✔ buat baru | 👁 nama & harga jual | 👁 miliknya | - |
| Lihat harga beli & markup | ✔ | 👁 | - | 👁 harga beli miliknya | - |
| Kelola showcase (dan pemiliknya saat showcase berbayar aktif) | ✔ | 👁 | 👁 nama showcase | 👁 miliknya | 👁 miliknya |
| Kelola penempatan (biaya dingin; tarif & mode saat showcase berbayar aktif) | ✔ | ✔ buat baru | 👁 nama showcase & harga jual | 👁 miliknya | 👁 miliknya |
| Catat barang masuk, retur & pindah stok | ✔ | 👁 | ✔ | 👁 miliknya | 👁 showcasenya |
| Catat barang rusak/kedaluwarsa | ✔ verifikasi | 👁 | ✔ input | 👁 miliknya | 👁 showcasenya |
| Stok opname | ✔ input & setujui input Kasir | ✔ setujui input Admin | ✔ input | - | - |
| Transaksi POS | ✔ | - | ✔ | - | - |
| Konfirmasi pembayaran QRIS | ✔ | - | ✔ | - | - |
| Batalkan transaksi yang sedang berjalan | ✔ miliknya | - | ✔ miliknya | - | - |
| Ajukan refund | ✔ | - | ✔ | - | - |
| Setujui refund | - | ✔ | - | - | - |
| Rekonsiliasi QRIS | ✔ | 👁 | - | - | - |
| Tetapkan status TANPA_DANA | ✔ usulkan | ✔ setujui | - | - | - |
| Buat & tinjau draf pencairan | ✔ | 👁 | - | - | - |
| Setujui pencairan | - | ✔ | - | - | - |
| Catat transfer & bukti pencairan | ✔ | 👁 | - | 👁 miliknya | 👁 miliknya |
| Perbaiki rekening setelah pencairan disetujui | ✔ ajukan | ✔ setujui | - | - | - |
| Tandai lunas tagihan mode TAGIH | ✔ | 👁 | - | 👁 miliknya | ✔ miliknya |
| Pengaturan sistem | ✔ | ✔ setujui perubahan markup | - | - | - |
| Laporan | Semua | Semua | LAP-01 miliknya | LAP-04, 06, 07 miliknya | LAP-05, 06, 07 miliknya |
| Audit log | ✔ | ✔ | - | - | - |

### 4.3 Pemisahan tugas
- Admin **tidak bisa** menyetujui pencairan, refund, dan perubahan markup; persetujuan hanya oleh Dosen Pengawas, dan Admin tidak menggantikan Dosen saat berhalangan.
- Role Admin dan Dosen tidak boleh dipegang orang yang sama. Akun Dosen baru hanya aktif setelah disetujui Dosen Pengawas yang aktif; akun Dosen pertama dibuat saat instalasi.
- Dosen Pengawas **tidak bisa** mengubah angka pencairan, hanya menyetujui atau menolak dengan catatan.
- Jika Dosen Pengawas juga menjadi penerima pada periode tersebut (misalnya sebagai supplier), sistem menampilkan **peringatan konflik kepentingan**. Dosen tetap dapat menyetujui, tetapi **wajib mengisi catatan**, dan catatan itu tercatat di audit log serta tampil di LAP-03.
- Stok opname yang diinput Admin harus disetujui Dosen Pengawas.
- Kasir tidak bisa mengubah harga, tarif, atau data pencairan, dan tidak bisa melihat harga beli maupun markup.
- Transaksi yang dilayani Admin, dan transaksi kasir atas barang miliknya sendiri, **tidak diblokir** tetapi ditandai di LAP-08 (FR-REK-06).

---

## 5. Model Bisnis & Aliran Uang

### 5.1 Aliran uang

```mermaid
flowchart LR
  P[Pembeli] -- "bayar harga jual via QRIS statis" --> R[(Rekening merchant QRIS<br/>milik Pengelola)]
  R -- "markup 15% + biaya dingin<br/>(dana usaha)" --> PG[Pengelola]
  R -- "harga beli<br/>(tiap Jumat)" --> S[Supplier]
```

Komponen harga jual dan siapa yang menanggung:

| Komponen | Dibayar oleh | Menjadi hak |
|---|---|---|
| Harga beli | Pembeli | Supplier |
| Markup 15% | Pembeli | Pengelola |
| Biaya dingin (barang di kulkas) | Pembeli | Pengelola (dana usaha, untuk biaya listrik) |

### 5.2 Rumus perhitungan

**Harga jual (dihitung otomatis per penempatan)**
```
markup_unit  = harga_beli × 1500 / 10000            // 15%, tidak dibulatkan ke ratusan
biaya_dingin = biaya tambahan dari showcase            // default Rp500 untuk kulkas, Rp0 untuk lainnya
harga_jual   = harga_beli + markup_unit + biaya_dingin
```
Harga jual tidak dibulatkan. Rupiah tidak memakai pecahan, jadi hanya jika 15% dari harga beli menghasilkan pecahan, markup dibulatkan half-up ke Rp1 (contoh: harga beli Rp2.333 → markup Rp349,95 → **Rp350**).

| Produk (penempatan) | Harga beli | Markup 15% | Biaya dingin | **Harga jual** |
|---|--:|--:|--:|--:|
| Risoles (Rak Umum) | 5.000 | 750 | - | **5.750** |
| Donat (Rak Umum) | 2.500 | 375 | - | **2.875** |
| Es Teh Botol (Rak Umum) | 4.000 | 600 | - | **4.600** |
| Es Teh Botol (Kulkas) | 4.000 | 600 | 500 | **5.100** |

**Per transaksi**
```
subtotal_baris = harga_jual × qty
total          = Σ subtotal_baris                    // nominal yang dibayar via QRIS
```
Semua komponen (harga beli, markup, biaya dingin) **disimpan sebagai snapshot** di setiap baris transaksi.

**Per periode pencairan, per supplier**
```
hak_supplier  = Σ harga_beli × qty (transaksi LUNAS)
penyesuaian   = − refund − potongan manual (beralasan) + koreksi
saldo_terbawa = saldo negatif dari periode sebelumnya
diterima      = hak_supplier + penyesuaian + saldo_terbawa
                (jika < 0 → dibayar Rp0, sisanya menjadi saldo terbawa)
```

**Per periode, pengelola**
```
pendapatan_markup    = Σ markup_unit × qty − markup yang direfund
pendapatan_dingin    = Σ biaya_dingin × qty − biaya dingin yang direfund
pendapatan_pengelola = pendapatan_markup + pendapatan_dingin − biaya MDR (jika ada)
                       − Σ total transaksi TANPA_DANA
```
Markup dan biaya dingin masuk ke dana yang sama, tetapi dipisahkan di LAP-02 agar terlihat berapa dana yang terkumpul untuk biaya listrik.

**Invarian (wajib seimbang sebelum pencairan diajukan)**
```
Σ QRIS masuk − Σ refund keluar = Σ diterima supplier + pendapatan_pengelola
                                 + Σ perubahan saldo terbawa
```

Catatan invarian:
- Σ QRIS masuk dihitung setelah dipotong MDR (jika ada).
- Transaksi yang ditahan karena belum cocok saat rekonsiliasi (FR-REK-05) tidak dihitung di kedua sisi sampai cocok.
- Transaksi TANPA_DANA masuk ke periode saat disetujui: Σ QRIS masuk tidak bertambah, supplier tetap menerima haknya, dan pendapatan pengelola berkurang sebesar total transaksi.
- Dana belum teridentifikasi tidak dihitung di kedua sisi.
- Biaya transfer tidak ikut invarian karena baru diketahui setelah transfer. Biaya ini mengurangi margin bersih di LAP-02.

**Refund**
```
nilai_refund = harga_jual (snapshot) × qty_refund
```
Semua porsi untuk unit yang direfund ikut dibatalkan: harga beli (supplier), markup, dan biaya dingin (pengelola).

### 5.3 Contoh 1: satu transaksi

Data penempatan:
- **Risoles**: Supplier A, harga beli Rp5.000, di **Rak Umum**.
- **Es Teh Botol**: Supplier B, harga beli Rp4.000, di **Kulkas**; biaya dingin Rp500.

Struk:
| Item | Qty | Harga | Jumlah |
|---|--:|--:|--:|
| Risoles · Rak Umum | 2 | 5.750 | 11.500 |
| Es Teh Botol · Kulkas (dingin) | 1 | 5.100 | 5.100 |
| **Total dibayar via QRIS** | | | **16.600** |

Pembagian:
| Penerima | Perhitungan | Jumlah |
|---|---|--:|
| Supplier A | 2 × 5.000 | 10.000 |
| Supplier B | 1 × 4.000 | 4.000 |
| Pengelola (markup) | (2 × 750) + (1 × 600) | 2.100 |
| Pengelola (biaya dingin) | 1 × 500 | 500 |
| **Total** | | **16.600** ✔ |

### 5.4 Contoh 2: satu periode pencairan

Periode **Jumat 16 Okt 2026 00.00 sampai Kamis 22 Okt 2026 23.59**, dibayar **Jumat 23 Okt 2026**.

| Supplier | Produk | Showcase | Harga beli | Harga jual | Terjual | Penjualan |
|---|---|---|--:|--:|--:|--:|
| A | Risoles | Rak Umum | 5.000 | 5.750 | 120 | 690.000 |
| B | Es Teh Botol | Kulkas | 4.000 | 5.100 | 50 | 255.000 |
| B | Es Teh Botol | Rak Umum | 4.000 | 4.600 | 30 | 138.000 |
| C | Brownies | Rak Umum | 8.000 | 9.200 | 50 | 460.000 |
| | | | | | **QRIS masuk** | **1.543.000** |

Ada **refund 2 Risoles**: 2 × 5.750 = **11.500** dikembalikan ke pembeli. Dana bersih = 1.543.000 − 11.500 = **1.531.500**.

| Penerima | Perhitungan | Diterima |
|---|---|--:|
| Supplier A | 118 × 5.000 | 590.000 |
| Supplier B | 80 × 4.000 | 320.000 |
| Supplier C | 50 × 8.000 | 400.000 |
| Pengelola (markup) | (118 × 750) + (80 × 600) + (50 × 1.200) | 196.500 |
| Pengelola (biaya dingin) | 50 × 500 | 25.000 |
| **Total** | | **1.531.500** ✔ |

### 5.5 Rancangan showcase berbayar (ditunda)
Bagian ini belum berlaku karena perjanjian dengan pemilik showcase belum ada, termasuk dasar biayanya: per barang terjual atau per barang yang ditaruh (13.8). Rancangan sementara memakai **per barang terjual** dan ditanggung supplier.

Contoh: 10 Risoles terjual dengan harga jual Rp5.750, harga beli Rp5.000, dan biaya showcase Rp500 per barang.

| | POTONG | TAGIH |
|---|---|---|
| Pengelola transfer ke supplier | Rp45.000 (Rp50.000 dipotong Rp5.000) | Rp50.000 |
| Pemilik showcase menerima Rp5.000 dari | Pengelola | Supplier, dibayar langsung |
| Hasil akhir supplier | Rp45.000 | Rp45.000 |
| Markup pengelola | Rp7.500 | Rp7.500 |

Saat diterapkan, rumus pencairan bertambah:
```
biaya_showcase_baris  = tarif_biaya_showcase × qty
diterima_supplier     = hak_supplier − Σ biaya_showcase_baris mode POTONG + penyesuaian + saldo_terbawa
diterima_pemilik      = Σ biaya_showcase_baris mode POTONG − pembatalan akibat refund
tagihan               = Σ biaya_showcase_baris mode TAGIH (ditagih ke supplier, tidak lewat pengelola)
```
Tarif biaya showcase dan mode tagih juga disimpan sebagai snapshot di baris transaksi, dan refund ikut membatalkan biaya showcase untuk unit tersebut.

---

## 6. Kebutuhan Fungsional

Prioritas memakai MoSCoW: **M** (Must), **S** (Should), **C** (Could). **T** berarti ditunda ke tahap showcase berbayar (12.3).

### 6.1 Autentikasi & akun (AUTH)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-AUTH-01 | Login dengan username/email dan password. | M |
| FR-AUTH-02 | Akun dibagi menjadi akun operasional (tepat satu role: Admin, Dosen, atau Kasir) dan akun portal (Supplier dan/atau Pemilik Showcase). Tidak ada pemilihan role setelah login. | M |
| FR-AUTH-03 | Admin membuat, mengubah, dan menonaktifkan akun. Akun kasir wajib NIM dan masa aktif; otomatis nonaktif setelah masa aktif habis. Akun Dosen baru hanya aktif setelah disetujui Dosen Pengawas yang aktif. | M |
| FR-AUTH-04 | Reset password oleh admin; pengguna wajib mengganti password saat login pertama. | M |
| FR-AUTH-05 | Layar POS terkunci setelah 10 menit tidak aktif dan dibuka kembali dengan PIN kasir. | S |
| FR-AUTH-06 | Verifikasi dua langkah (2FA) untuk Admin dan Dosen. | C |

### 6.2 Master data (MD)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-MD-01 | **Supplier**: nama, jenis (civitas/eksternal), nomor identitas untuk civitas (NIM/NIDN/NIP), kontak, rekening (bank/e-wallet, nomor, atas nama), status, akun portal (opsional). | M |
| FR-MD-02 | **Produk**: kode, nama, supplier, **harga beli**, kategori, status, foto (opsional). Harga jual tidak diinput, melainkan dihitung otomatis per penempatan. Harga beli hanya bisa diubah Admin dan berlaku untuk penjualan setelah waktu perubahan. | M |
| FR-MD-03 | **Pemilik Showcase**: jenis (perorangan/organisasi), nama (misalnya "Fakultas Teknik"), kategori (mahasiswa/dosen/tendik/fakultas/prodi/UKM/ormawa), nomor identitas atau kode unit, rekening tujuan, akun penanggung jawab (satu atau lebih, opsional), status. | T |
| FR-MD-04 | **Showcase**: kode, nama, jenis (**Rak Umum / Kulkas**; **Lemari** ditunda), pemilik, kapasitas (opsional), **biaya dingin per unit** (default Rp500 untuk kulkas, Rp0 untuk lainnya), status. Sistem menyediakan **Rak Umum** dan **Kulkas** milik pengelola. Di layar disebut "Showcase". | M |
| FR-MD-05 | **Penempatan**: produk × showcase; biaya dingin (mengikuti showcase, bisa diubah per penempatan), stok, tanggal mulai/selesai, status. Sistem menampilkan rincian harga jual akhir. Kolom tarif biaya showcase dan mode tagih disiapkan untuk tahap berikutnya dan kosong di MVP. | M |
| FR-MD-06 | Satu produk boleh berada di beberapa showcase dengan harga jual berbeda (contoh: Es Teh Botol di Rak Umum Rp4.600, di Kulkas Rp5.100). Barang yang sama tetap **satu produk**, bukan dua produk terpisah, sehingga harga beli cukup disimpan sekali. Satu pasangan produk-showcase hanya boleh punya satu penempatan aktif. | M |
| FR-MD-07 | Perubahan harga beli, tarif, biaya dingin, atau mode tagih hanya berlaku untuk penjualan setelah waktu perubahan (tidak berlaku mundur) dan tercatat di audit log. | M |
| FR-MD-08 | Cetak label harga/barcode per penempatan, sehingga hasil scan langsung menunjukkan produk, showcase, dan harga jualnya. | S |
| FR-MD-09 | Dosen Pengawas dapat mendaftarkan supplier, produk, dan penempatan **baru**. Data itu ditandai untuk ditinjau Admin dan tercatat di audit log. Mengubah data yang sudah ada serta mendaftarkan pemilik dan showcase tetap tugas Admin. Penempatan yang melibatkan Dosen sendiri harus didaftarkan Admin. | M |
| FR-MD-10 | Saat mendaftarkan produk, Admin memilih **satu atau lebih showcase** dari daftar showcase aktif (Rak Umum tercentang secara default), dan sistem membuat satu penempatan untuk setiap showcase yang dipilih. Penempatan di showcase berjenis Kulkas otomatis memakai biaya dingin; tidak ada penanda "dingin" terpisah di produk. | M |

Kriteria penerimaan:
- Harga jual selalu sama dengan harga beli + markup + biaya dingin, dan tidak bisa diubah manual.
- Saat showcase berbayar aktif, sistem menolak tarif biaya showcase yang lebih besar dari harga beli.
- Showcase tidak bisa dinonaktifkan selama masih ada stok atau penempatan aktif.
- Setiap barang yang dijual **selalu** terhubung ke satu penempatan (minimal Rak Umum), sehingga showcasenya selalu dapat ditelusuri.

### 6.3 Stok titipan (STK)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-STK-01 | Catat barang masuk per penempatan: qty, tanggal, tanggal kedaluwarsa (opsional), penerima. Sistem membuat **tanda terima titip** (PDF) yang dikirim ke supplier dan disimpan sebagai bukti, karena belum ada printer. Harga beli hanya muncul di versi Admin; versi Kasir hanya berisi produk, qty, dan tanggal. | M |
| FR-STK-02 | Stok berkurang otomatis saat transaksi LUNAS dan bertambah kembali saat refund jika barang masih layak jual. | M |
| FR-STK-03 | Catat retur ke supplier, barang rusak, dan barang kedaluwarsa beserta alasannya. Catatan rusak/kedaluwarsa dari Kasir harus diverifikasi Admin. | M |
| FR-STK-04 | Kasir atau Admin memindahkan stok antar-penempatan produk yang sama (misalnya mendinginkan barang dari Rak Umum ke Kulkas); total stok tidak berubah dan harga jual mengikuti penempatan tujuan. | M |
| FR-STK-05 | Stok dicek saat kasir menekan Bayar, dan transaksi tidak bisa diproses jika melebihi stok tercatat. Setelah pembeli membayar, transaksi tidak diblokir; selisih stok terlihat saat opname. Admin dapat mengaktifkan pengaturan "izinkan stok minus". | M |
| FR-STK-06 | Stok opname per showcase; selisih dicatat dan harus disetujui Admin. Opname yang diinput Admin disetujui Dosen Pengawas. | M |
| FR-STK-07 | Peringatan stok menipis dan barang mendekati kedaluwarsa. | C |
| FR-STK-08 | Stok ditampilkan per showcase beserta total per produk. | M |

### 6.4 Kasir / POS (POS)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-POS-01 | Transaksi dibuat oleh akun Kasir atau Admin yang sedang login, tanpa buka/tutup shift. Akun dan waktu tercatat di setiap transaksi. | M |
| FR-POS-02 | Tambah item lewat pencarian nama/kode; scan barcode penempatan menyusul jika scanner tersedia. Satu baris keranjang mewakili **satu penempatan**. Jika produk hanya punya satu penempatan aktif, item langsung masuk keranjang. Jika lebih dari satu, kasir **wajib memilih showcase** (dengan nama, harga jual, dan stok tiap showcase) sebelum item masuk keranjang. Scan barcode penempatan melewati pemilihan ini. Stok berkurang dari showcase yang dipilih saja. | M |
| FR-POS-03 | Tampilkan harga jual per item dan total. Setiap baris keranjang **selalu menampilkan nama showcase**; item dari showcase berjenis Kulkas diberi label tambahan **"(dingin)"**. Kasir tidak melihat harga beli maupun markup. | M |
| FR-POS-04 | Layar pembayaran untuk kasir menampilkan **nominal total dengan huruf besar** untuk disebutkan ke pembeli. Pembeli memindai **QRIS statis yang dicetak di meja kasir**; layar ini tidak ditunjukkan ke pembeli dan tidak menampilkan gambar QRIS. | M |
| FR-POS-05 | Kasir memeriksa pembayaran di aplikasi merchant jika punya akses; jika tidak, kasir memeriksa bukti bayar di HP pembeli. Kasir lalu menekan **"Pembayaran Diterima"** dan wajib mengisi nomor referensi (default 6 digit terakhir ID pembayaran; jumlah digit dapat diatur). Sistem menolak nomor yang sudah pernah dipakai; jika kebetulan memang sama, Admin yang memutuskan. Saat konfirmasi, sistem **menyimpan transaksi berstatus LUNAS** beserta nomor transaksi, pembayaran, dan waktu bayar. | M |
| FR-POS-06 | Setiap kasir hanya punya **satu transaksi berjalan**. Keranjang dan pembayaran yang belum dikonfirmasi tidak disimpan sebagai transaksi: jika kasir menekan Batalkan, keluar dari POS, atau pindah menu, transaksi direset. Setelah kasir menekan Bayar, membatalkan atau keluar dari layar pembayaran meminta konfirmasi dengan **alasan wajib**, lalu dicatat di audit log: kasir, waktu, isi keranjang, total, dan nomor referensi jika sudah diisi. | M |
| FR-POS-07 | Struk ditampilkan di layar, berisi nomor transaksi, waktu, kasir, item (dengan nama showcase dan label dingin), harga, total, dan nomor referensi QRIS. | M |
| FR-POS-08 | Jika pembeli membayar kurang, kasir menambahkan pembayaran kedua untuk sisanya di transaksi yang sama sebelum konfirmasi; semua pembayaran disimpan saat transaksi LUNAS. Jika lebih, kelebihan dicatat dan Admin mentransfernya kembali. | M |
| FR-POS-09 | Struk digital lewat QR atau tautan. | C |
| FR-POS-10 | Layar kedua untuk pembeli (menampilkan keranjang dan QRIS). | C |
| FR-POS-11 | Cetak struk ke printer thermal 58/80 mm melalui browser, jika printer tersedia. | C |

Status transaksi:
```
(keranjang di layar POS, belum disimpan) → LUNAS → DIREFUND_SEBAGIAN / DIREFUND
LUNAS → TANPA_DANA (diusulkan Admin, disetujui Dosen)
```
Transaksi yang dibatalkan sebelum LUNAS tidak disimpan sebagai transaksi; pembatalan setelah Bayar hanya tercatat di audit log (FR-POS-06).

Kriteria penerimaan:
- Kasir dan Admin tidak bisa mengubah harga atau memberi diskon di POS.
- Transaksi LUNAS tidak bisa diubah atau dihapus; koreksi hanya melalui refund, kecuali penetapan TANPA_DANA (FR-REK-07).
- Nomor transaksi unik dengan format `TRX-YYYYMMDD-NNNN` dan dibuat saat transaksi LUNAS, sehingga tidak ada nomor yang terlewat.
- Kasir tidak bisa memulai transaksi kedua sebelum transaksi berjalan dikonfirmasi atau dibatalkan.
- Item tidak bisa masuk keranjang tanpa showcase yang jelas; nama showcase tampil di keranjang dan struk.
- Setiap baris transaksi menyimpan snapshot harga beli, markup, biaya dingin, harga jual, tarif biaya showcase, mode tagih, supplier, showcase, dan pemilik.

### 6.5 Rekap kasir (KSR)
Shift tidak dipakai. Pembayaran hanya lewat QRIS sehingga tidak ada uang tunai yang dihitung, identitas kasir sudah tercatat dari akunnya, dan pencocokan total dilakukan Admin lewat rekonsiliasi harian.

| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-KSR-01 | Admin dan Dosen dapat melihat rekap per kasir dan rentang waktu: jumlah transaksi dan total QRIS LUNAS. | M |

### 6.6 Refund (RFD)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-RFD-01 | Kasir atau Admin mengajukan refund penuh atau sebagian (per item) untuk transaksi LUNAS, dengan alasan. | M |
| FR-RFD-02 | Refund harus disetujui Dosen Pengawas. | M |
| FR-RFD-03 | Nilai refund = harga jual snapshot × qty. Porsi supplier, markup, dan biaya dingin untuk unit tersebut ikut dibatalkan (rumus di 5.2). | M |
| FR-RFD-04 | Admin mengembalikan dana melalui transfer manual dan mengunggah bukti. | M |
| FR-RFD-05 | Refund yang disetujui sebelum draf diajukan masuk ke draf tersebut. Refund yang disetujui setelah draf diajukan menjadi **penyesuaian negatif** di periode berikutnya bagi supplier terkait. | M |

### 6.7 Rekonsiliasi QRIS (REK)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-REK-01 | Admin mengisi total harian dari aplikasi/portal merchant; sistem menampilkan selisih terhadap total transaksi LUNAS hari itu. | M |
| FR-REK-02 | Impor CSV riwayat transaksi dari portal merchant QRIS dengan pemetaan kolom yang dapat diatur. | S (M jika kasir tanpa akses merchant) |
| FR-REK-03 | Pencocokan otomatis berdasarkan nominal, waktu (±10 menit), dan nomor referensi jika tersedia. | S (M jika kasir tanpa akses merchant) |
| FR-REK-04 | Status hasil: COCOK, TRANSAKSI_TANPA_MUTASI, MUTASI_TANPA_TRANSAKSI. Admin dapat mencocokkan manual dengan catatan. | M |
| FR-REK-05 | Transaksi yang belum cocok ditahan dari pencairan sampai cocok, lalu masuk ke periode saat transaksi itu cocok. Draf pencairan dihitung ulang setelah rekonsiliasi. | M |
| FR-REK-06 | LAP-08 menandai transaksi yang dilayani Admin dan transaksi kasir atas barang miliknya sendiri (nomor identitas kasir sama dengan supplier). Transaksi tersebut tidak diblokir. | M |
| FR-REK-07 | Jika transaksi LUNAS terbukti tanpa dana, Admin mengusulkan status **TANPA_DANA** dan Dosen menyetujuinya, paling lambat Jumat berikutnya. Jika dana masuk sebagian, kekurangannya diperlakukan sama. Stok tidak dikembalikan. Supplier tetap menerima haknya, dan **kerugian ditanggung pengelola**. | M |
| FR-REK-08 | Dana yang tidak cocok dengan transaksi apa pun dicatat sebagai **belum teridentifikasi**: tidak dicairkan dan bukan pendapatan pengelola, sampai diklaim dan Admin mentransfernya kembali. Admin memeriksa log pembatalan (FR-POS-06) dengan nominal dan waktu yang sama; jika cocok, dana diberi catatan yang merujuk log tersebut, dan penyelesaiannya diputuskan bersama Dosen Pengawas (13.2). | M |

### 6.8 Pencairan Jumat (PCR)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-PCR-01 | Periode default **Jumat 00.00 sampai Kamis 23.59.59 WIB**; hari dan jam cutoff dapat diatur. | M |
| FR-PCR-02 | Job otomatis setiap **Jumat 00.05 WIB** membuat draf pencairan berkode `PCR-YYYYMMDD`: rincian per supplier (harga beli) dan pendapatan pengelola (markup dan biaya dingin; rumus di 5.2). Job aman dijalankan ulang tanpa membuat data ganda. | M |
| FR-PCR-03 | Admin meninjau draf dan boleh menambah penyesuaian manual dengan alasan wajib, lalu mengajukan ke Dosen. Penyesuaian manual tetap ada saat draf dihitung ulang. | M |
| FR-PCR-04 | Sistem menolak pengajuan jika invarian di 5.2 tidak seimbang atau masih ada tanggal dalam periode yang belum direkonsiliasi. | M |
| FR-PCR-05 | Dosen menyetujui atau menolak dengan catatan. Jika Dosen juga menjadi penerima pada periode itu, catatan wajib diisi (4.3). Setelah disetujui, angka terkunci; perubahan hanya lewat penyesuaian di periode berikutnya. | M |
| FR-PCR-06 | Admin mencatat transfer per penerima (tanggal, nominal, bukti transfer). Periode berstatus SELESAI jika semua supplier dengan nilai di atas Rp0 sudah dibayar; baris pengelola tidak ikut syarat ini. Jika transfer gagal, status tetap DIBAYAR_SEBAGIAN sampai berhasil. | M |
| FR-PCR-07 | Jika nilai diterima negatif, dibayar Rp0 dan sisanya menjadi saldo terbawa. | M |
| FR-PCR-08 | Jika Jumat hari libur, tanggal bayar bergeser ke hari kerja berikutnya tanpa mengubah rentang periode. | S |
| FR-PCR-09 | Batas minimum pencairan (misalnya Rp10.000); di bawahnya diakumulasikan ke minggu berikutnya. | C |
| FR-PCR-10 | Ekspor daftar transfer (CSV) untuk transfer massal bank. | C |
| FR-PCR-11 | Notifikasi ke penerima (email/WhatsApp) saat pencairan dibayar. | C |
| FR-PCR-12 | Rekening penerima dikunci sebagai snapshot saat pencairan disetujui. LAP-03 menandai rekening yang berubah sejak periode lalu. Perbaikan rekening setelah persetujuan diajukan Admin dan disetujui Dosen, tanpa pengajuan ulang karena nominal tidak berubah. | M |
| FR-PCR-13 | Admin mencatat biaya transfer per penerima. Untuk sementara biaya ditanggung pengelola dan mengurangi margin bersih di LAP-02. | M |

Status pencairan:
```
DRAF → DIAJUKAN → DISETUJUI → DIBAYAR_SEBAGIAN → SELESAI
          ↘ DITOLAK → DRAF (diperbaiki Admin)
```

### 6.9 Tagihan biaya showcase mode TAGIH (TGH), ditunda
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-TGH-01 | Saat draf pencairan dibuat, sistem membuat tagihan per pasangan (supplier, pemilik showcase) untuk biaya showcase mode TAGIH pada periode tersebut, berkode `TGH-YYYYMMDD-NNN`. | T |
| FR-TGH-02 | Tagihan PDF berisi periode, rincian per produk dan showcase, total, rekening pemilik showcase, dan jatuh tempo (default 7 hari). | T |
| FR-TGH-03 | Pemilik showcase atau Admin menandai tagihan LUNAS (bukti opsional). Selama portal belum aktif, Admin yang menandai. | T |
| FR-TGH-04 | Tagihan yang lewat jatuh tempo ditandai TERLAMBAT. Admin dapat mengubah penempatan ke mode POTONG atau menonaktifkannya. | T |

Biaya dingin **tidak pernah** masuk tagihan TAGIH karena dibayar pembeli lewat QRIS dan menjadi pendapatan pengelola.

### 6.10 Laporan (LAP)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-LAP-01 | Setiap laporan di bagian 7 dapat diunduh dalam **PDF dan CSV**. | M |
| FR-LAP-02 | Filter sesuai jenis laporan: rentang tanggal/periode, supplier, showcase, kasir. | M |
| FR-LAP-03 | Isi laporan dibatasi sesuai role (supplier hanya melihat data miliknya, dan seterusnya). | M |
| FR-LAP-04 | Laporan pencairan untuk periode yang sudah DISETUJUI dibangkitkan dari snapshot pencairan, bukan dihitung ulang, sehingga angkanya selalu sama dengan yang dibayar. | M |

### 6.11 Pengaturan (SET)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-SET-01 | Persentase markup (default 15%). Perubahan harus disetujui Dosen Pengawas, berlaku untuk penjualan setelah waktu persetujuan, dan harga jual semua penempatan otomatis dihitung ulang. | M |
| FR-SET-02 | Biaya dingin default untuk kulkas baru (default Rp500). | M |
| FR-SET-03 | NMID dan nama merchant QRIS statis. Gambar QRIS tidak diunggah karena memakai QRIS cetak di meja kasir. | M |
| FR-SET-04 | Jadwal dan cutoff pencairan, jumlah digit nomor referensi wajib (default 6). | M |
| FR-SET-05 | Kop laporan: logo, nama unit, alamat, nama penandatangan. | M |
| FR-SET-06 | Biaya MDR QRIS (default 0%, ditanggung pengelola dari markup) dan pemisah CSV (default `;`). | S (M jika merchant mengenakan MDR) |
| FR-SET-07 | Markup berbeda per kategori produk (menimpa markup global). | C |

### 6.12 Audit log (AUD)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-AUD-01 | Catat siapa, kapan, aksi, data sebelum/sesudah, dan alamat IP untuk: perubahan master data, harga beli, markup, tarif, dan biaya dingin; konfirmasi pembayaran; pembatalan transaksi setelah Bayar (FR-POS-06); refund; penyesuaian dan persetujuan pencairan; serta perubahan pengaturan. | M |
| FR-AUD-02 | Admin dan Dosen dapat mencari audit log dan mengekspornya ke CSV. | S |

### 6.13 Dashboard (DSB)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-DSB-01 | Ringkasan hari ini: omzet, markup, jumlah transaksi, produk terlaris. | C |
| FR-DSB-02 | Status pencairan berjalan dan tagihan TAGIH yang belum lunas. | C |

---

## 7. Laporan (PDF & CSV)

### 7.1 Daftar laporan
| ID | Laporan | Isi utama | Filter | Akses |
|---|---|---|---|---|
| LAP-01 | **Penjualan Harian / per Kasir** | No. transaksi, waktu, kasir, item, showcase, harga jual, total, no. referensi, status | Tanggal, kasir | Admin, Dosen, Kasir (miliknya, tanpa harga beli/markup) |
| LAP-02 | **Margin Pengelola** | Per produk/supplier: qty, harga beli, markup per unit, total markup, markup direfund, biaya dingin (dipisah dari markup), MDR, kerugian TANPA_DANA, biaya transfer, margin bersih | Rentang tanggal / periode | Admin, Dosen |
| LAP-03 | **Rekap Pencairan Mingguan** | Per penerima: jenis (supplier/pengelola), nama, rekening, nominal, status, tanggal bayar; total & cek invarian; catatan konflik kepentingan Dosen (jika ada); penyesuaian manual beserta alasannya; tanda rekening yang berubah sejak periode lalu; jumlah transaksi ditahan, TANPA_DANA, dan yang ditandai di LAP-08 | Periode | Admin, Dosen |
| LAP-04 | **Slip Pencairan Supplier** | Per produk × showcase: qty terjual, harga beli, hak supplier; refund; penyesuaian; saldo terbawa; diterima | Periode, supplier | Supplier (miliknya), Admin, Dosen |
| LAP-05 | **Pendapatan Pemilik Showcase** (ditunda) | Per showcase × supplier × produk: qty, biaya showcase (POTONG = dibayar pengelola, TAGIH = status tagihan), total diterima | Periode, pemilik, showcase | Pemilik (miliknya), Admin, Dosen |
| LAP-06 | **Tagihan Biaya Showcase** (ditunda) | No. tagihan, supplier, pemilik, periode, rincian, total, jatuh tempo, status | Periode, status | Supplier & Pemilik (miliknya), Admin, Dosen |
| LAP-07 | **Stok per Showcase** | Stok awal, masuk, pindah, terjual, retur, rusak/kedaluwarsa, stok akhir, selisih opname | Tanggal, showcase, supplier | Admin, Dosen, Supplier (produknya), Pemilik (showcasenya) |
| LAP-08 | **Rekonsiliasi QRIS** | Transaksi vs mutasi: cocok, tanpa mutasi, tanpa transaksi, selisih; tanda transaksi yang dilayani Admin dan transaksi kasir atas barang miliknya sendiri; transaksi ditahan dan TANPA_DANA; dana belum teridentifikasi | Tanggal | Admin, Dosen |
| LAP-09 | **Log Aktivitas** (CSV saja) | Isi audit log | Tanggal, pengguna, aksi | Admin, Dosen |

### 7.2 Format PDF
- Kertas A4 (slip dan tagihan boleh A5), orientasi menyesuaikan lebar tabel.
- **Kop**: logo, nama unit pengelola, alamat (dari pengaturan).
- Judul laporan, periode, tanggal cetak, dan nama pencetak.
- Tabel dengan baris total; rupiah ditulis `Rp16.600`.
- Nomor halaman `Hal. x dari y` di footer.
- LAP-03 dan LAP-04 memiliki kolom tanda tangan **Dibuat oleh (Admin Pengelola)** dan **Disetujui oleh (Dosen Pengawas)**, beserta tanggal persetujuan dari sistem.
- Laporan untuk periode yang belum disetujui diberi watermark **"DRAF"**.

### 7.3 Format CSV
- Encoding UTF-8 dengan BOM agar terbaca benar di Excel.
- Pemisah default `;` (cocok dengan Excel berlokal Indonesia), dapat diubah ke `,`.
- Angka tanpa pemisah ribuan dan tanpa "Rp" (contoh `16600`); tanggal format ISO `2026-10-23 14:05:00`.
- Baris pertama berisi nama kolom; satu baris per data rinci (bukan ringkasan).

### 7.4 Penamaan file
`<ID>_<nama-laporan>_<filter>_<YYYYMMDD>.<pdf|csv>`
Contoh: `LAP-04_slip-supplier_SUP-A_20261023.pdf`

---

## 8. Model Data (ringkas)

```mermaid
erDiagram
  USERS |o--o| SUPPLIERS : "akun portal"
  USERS }o--o{ SHOWCASE_OWNERS : "penanggung jawab"
  SHOWCASE_OWNERS ||--o{ SHOWCASES : memiliki
  SUPPLIERS ||--o{ PRODUCTS : menitip
  PRODUCTS ||--o{ PLACEMENTS : ditempatkan
  SHOWCASES ||--o{ PLACEMENTS : berisi
  PLACEMENTS ||--o{ STOCK_MOVEMENTS : mencatat
  PLACEMENTS ||--o{ TRANSACTION_ITEMS : terjual
  USERS ||--o{ TRANSACTIONS : melayani
  TRANSACTIONS ||--|{ TRANSACTION_ITEMS : berisi
  TRANSACTIONS ||--o{ PAYMENTS : dibayar
  TRANSACTIONS ||--o{ REFUNDS : direfund
  PAYOUT_PERIODS ||--o{ PAYOUTS : menghasilkan
  PAYOUTS ||--o{ PAYOUT_LINES : rincian
  PAYOUT_PERIODS ||--o{ SHOWCASE_INVOICES : menghasilkan
  PAYMENTS |o--o| BANK_MUTATIONS : dicocokkan
```

Di MVP hanya ada satu pemilik showcase, yaitu pengelola, dan penerima pencairan hanya supplier. Tabel `showcase_owner_users` dan `showcase_invoices`, serta kolom tarif dan mode tagih, disiapkan untuk tahap showcase berbayar. Kolom `lokasi` di tabel `showcases` berisi letak fisik (misalnya "Gedung FST lt. 1").

| Entitas | Kolom penting | Catatan |
|---|---|---|
| `users` | id, nama, username, email, password_hash, pin_hash, jenis_akun (OPERASIONAL/PORTAL), role (ADMIN/DOSEN/KASIR, kosong untuk portal), no_identitas (NIM/NIDN/NIP), masa_aktif_sampai, status | Satu orang bisa punya dua akun, jadi no_identitas tidak unik |
| `suppliers` | id, kode, nama, jenis, no_identitas, kontak, rekening, user_id (nullable), status, dibuat_oleh, ditinjau_oleh | |
| `products` | id, kode, nama, supplier_id, **harga_beli**, kategori, status, dibuat_oleh, ditinjau_oleh | Harga jual tidak disimpan di sini |
| `showcase_owners` | id, jenis (PERORANGAN/ORGANISASI), nama, kategori (mahasiswa/dosen/tendik/fakultas/prodi/UKM/ormawa), no_identitas_atau_kode_unit, rekening, status | Contoh: "Fakultas Teknik" |
| `showcase_owner_users` | owner_id, user_id | Akun penanggung jawab pemilik |
| `showcases` | id, kode, nama, jenis (LEMARI/KULKAS/RAK_UMUM), lokasi, owner_id, kapasitas, biaya_dingin_default, status | |
| `placements` | id, product_id, showcase_id, tarif_biaya_showcase, mode_tagih (POTONG/TAGIH), biaya_dingin, mulai, selesai, status, stok, dibuat_oleh, ditinjau_oleh | Unik aktif per produk-showcase; harga jual dihitung |
| `stock_movements` | id, placement_id, jenis (MASUK/TERJUAL/REFUND/PINDAH/RETUR/RUSAK/KEDALUWARSA/OPNAME), qty, ref_id, user_id, diverifikasi_oleh, waktu | |
| `transactions` | id, no_trx, kasir_id (akun Kasir atau Admin), total, status, dibuat, dibayar, payout_period_id | |
| `transaction_items` | id, transaction_id, placement_id, product_id, supplier_id, showcase_id, owner_id, nama_produk, **harga_beli, markup_bp, markup_unit, biaya_dingin, harga_jual**, qty, subtotal, tarif_biaya_showcase, biaya_showcase, mode_tagih, qty_refund | Semua nilai snapshot |
| `payments` | id, transaction_id, nominal, no_referensi, dikonfirmasi_oleh, waktu, status_rekon | Bisa lebih dari satu per transaksi; disimpan bersama transaksi saat LUNAS |
| `refunds` | id, transaction_id, item & qty, nilai, alasan, diajukan_oleh, disetujui_oleh, bukti_transfer, status | |
| `payout_periods` | id, kode, mulai, selesai, tgl_bayar, status, dibuat_oleh, disetujui_oleh, disetujui_pada, catatan | |
| `payouts` | id, period_id, jenis_penerima (SUPPLIER/PEMILIK/PENGELOLA), penerima_id, kotor, potongan, penyesuaian, saldo_terbawa, diterima, rekening_snapshot, rekening_berubah, biaya_transfer, status, bukti_transfer, dibayar_pada | Snapshot terkunci setelah disetujui |
| `payout_lines` | id, payout_id, sumber (HARGA_BELI/BIAYA_SHOWCASE/BIAYA_DINGIN/MARKUP/REFUND/TANPA_DANA/PENYESUAIAN/SALDO), ref_id, nominal, keterangan | |
| `showcase_invoices` | id, no_tagihan, period_id, supplier_id, owner_id, total, jatuh_tempo, status, bukti, dilunasi_pada | Mode TAGIH |
| `bank_mutations` | id, tanggal, nominal, no_referensi, raw_data, matched_payment_id, status | Hasil impor CSV atau input manual, termasuk dana belum teridentifikasi |
| `settings` | key, value, diubah_oleh, disetujui_oleh | Termasuk markup_bp, biaya_dingin_default |
| `audit_logs` | id, user_id, aksi, entitas, entitas_id, sebelum, sesudah, ip, waktu | Hanya tambah, tidak bisa diubah |

---

## 9. Alur Pengguna

### 9.1 Menyiapkan showcase
1. Sistem menyediakan showcase **Rak Umum** dan **Kulkas** milik pengelola. Admin dapat menambah kulkas lain.
2. Untuk kulkas, biaya dingin terisi otomatis Rp500 dan dapat diubah Admin.

### 9.2 Titip barang
1. Supplier membawa barang, lalu Kasir atau Admin mengecek apakah penempatannya sudah terdaftar.
2. **Jika penempatan sudah ada**: Kasir atau Admin mencatat qty masuk (dan tanggal kedaluwarsa jika ada), lalu stok bertambah.
3. **Jika penempatan belum ada**: barang belum bisa dijual dan Kasir tidak mencatat apa pun di sistem. Admin atau Dosen mendaftarkan supplier dan produk dengan harga beli yang disepakati (bisa dari HP), serta memilih showcase tempat barang akan ditaruh (misalnya Rak Umum dan Kulkas). Setelah itu, barang dicatat seperti langkah 2.
4. Sistem menampilkan harga jual (harga beli + 15% + biaya dingin bila di kulkas).
5. Sistem membuat tanda terima titip (PDF) untuk dikirim ke supplier dan disimpan sebagai bukti. Harga beli hanya muncul di versi Admin.
6. Untuk mendinginkan barang, Kasir atau Admin mencatat pindah stok dari Rak Umum ke Kulkas. Total stok tetap, dan harga mengikuti showcase baru.

### 9.3 Transaksi penjualan
1. Kasir login dengan akunnya sendiri.
2. Kasir mencari barang. Jika barang ada di lebih dari satu showcase, kasir memilih showcase asal barang yang dibawa pembeli (misalnya Rak Umum atau Kulkas). Sistem menghitung total.
3. Kasir menekan **Bayar**; sistem mengecek stok, lalu layar kasir menampilkan nominal total. Kasir menyebutkan nominal ke pembeli.
4. Pembeli scan QRIS cetak di meja kasir, mengetik nominal yang tepat, lalu membayar.
5. Kasir memeriksa pembayaran (nominal dan waktu sesuai), mengisi nomor referensi, lalu menekan **Pembayaran Diterima**. Cara pemeriksaan mengikuti FR-POS-05.
6. Jika pembeli membayar kurang, kasir menambahkan pembayaran kedua. Jika lebih, kelebihannya dicatat dan Admin mentransfernya kembali.
7. Sistem menyimpan transaksi sebagai LUNAS dengan nomor transaksi baru, mengurangi stok di showcase yang dipilih, dan menampilkan struk.
8. Jika kasir membatalkan, keluar dari POS, atau pindah menu sebelum konfirmasi, transaksi direset dan tidak disimpan. Pembatalan setelah Bayar meminta alasan dan tercatat di audit log.
9. Jika laptop mati atau browser tertutup sebelum struk tampil, kasir memeriksa riwayat setelah login. Jika transaksi belum tersimpan, kasir membuatnya ulang dengan nomor referensi yang sama.
10. Setiap hari, Admin merekonsiliasi transaksi dengan data merchant.

### 9.4 Pencairan Jumat
1. **Jumat 00.05**: sistem membuat draf `PCR-YYYYMMDD` untuk periode yang baru berakhir.
2. **Jumat pagi**: Admin menyelesaikan rekonsiliasi semua tanggal dalam periode, lalu draf dihitung ulang.
3. Admin meninjau draf, menambah penyesuaian bila perlu, lalu mengajukan. Refund yang disetujui setelah titik ini masuk ke periode berikutnya.
4. **Dosen Pengawas** meninjau LAP-03 dan menyetujui atau menolak dengan catatan, bisa dari HP. Jika ditolak, draf kembali ke Admin. Jika Dosen berhalangan, pembayaran bergeser ke hari kerja berikutnya; Admin tidak menggantikan persetujuan Dosen.
5. Setelah dana settlement masuk, Admin mentransfer dana ke setiap supplier, mengunggah bukti transfer, dan mencatat biaya transfer.
6. Admin mengirim slip (LAP-04) ke setiap supplier. Setelah portal aktif, supplier dapat mengunduhnya sendiri.

### 9.5 Refund
1. Pembeli mengajukan keluhan; Kasir/Admin membuka transaksi dan memilih item serta qty yang direfund beserta alasannya.
2. Dosen Pengawas menyetujui atau menolak.
3. Admin mentransfer dana refund ke pembeli dan mengunggah bukti.
4. Sistem mengembalikan stok ke showcase asal (jika layak jual), membatalkan porsi supplier, markup, dan biaya dingin, lalu menyesuaikan pencairan (periode berjalan atau periode berikutnya).

### 9.6 Rekonsiliasi harian
1. Setiap hari, Admin mengambil data dari merchant (bisa dari jarak jauh) dan mencocokkan per transaksi. Hari yang terlewat, misalnya akhir pekan, disusulkan per tanggal.
2. Setiap transaksi berstatus COCOK, TRANSAKSI_TANPA_MUTASI, atau MUTASI_TANPA_TRANSAKSI.
3. **Transaksi tanpa mutasi** ditahan dari pencairan selama diperiksa. Jika terbukti tanpa dana, Admin mengusulkan TANPA_DANA dan Dosen menyetujuinya, paling lambat Jumat berikutnya.
4. **Mutasi tanpa transaksi** dicatat sebagai dana belum teridentifikasi. Admin memeriksa log pembatalan pada nominal dan waktu yang sama; jika cocok, dana diberi catatan yang merujuk log tersebut (FR-REK-08).

---

## 10. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan | Hak akses diperiksa di sisi server untuk setiap permintaan; password dan PIN disimpan dengan hash (bcrypt/argon2); HTTPS wajib. |
| NFR-02 | Privasi | Data pribadi (NIM, NIP, rekening) hanya tampil untuk role berwenang dan nomor rekening disamarkan di tampilan umum, sejalan dengan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Harga beli dan markup hanya terlihat oleh role yang berwenang. |
| NFR-03 | Integritas uang | Semua nominal berupa bilangan bulat rupiah; operasi transaksi dan pencairan memakai transaksi database; transaksi LUNAS dan pencairan DISETUJUI tidak dapat diubah. |
| NFR-04 | Ketertelusuran | Setiap angka di laporan pencairan dapat ditelusuri sampai ke baris transaksi asalnya. |
| NFR-05 | Performa | Operasi keranjang < 1 detik; konfirmasi pembayaran < 2 detik; PDF laporan mingguan < 10 detik. |
| NFR-06 | Ketersediaan | Tersedia selama jam operasional; backup database harian dengan retensi minimal 30 hari. |
| NFR-07 | Kompatibilitas | Web responsif: Chrome/Edge terbaru, dengan laptop sebagai perangkat utama kasir; Admin dan Dosen juga dapat memakai HP. |
| NFR-08 | Waktu | Seluruh waktu disimpan dan ditampilkan dalam WIB (Asia/Jakarta). |
| NFR-09 | Kemudahan | Kasir baru dapat melakukan transaksi pertama setelah pelatihan ≤ 15 menit. |

### Keputusan teknis (ditetapkan di versi 1.7)
- **Aplikasi**: Laravel (PHP), monolit dengan template Blade. Logika bisnis ditaruh di kelas service/action, bukan di controller, agar endpoint API dapat ditambahkan bila dibutuhkan.
- **CSS** (ditetapkan di versi 1.9): Tailwind CSS lewat Vite. Token warna, huruf, dan ukuran dari `docs/design.md` dipetakan ke tema Tailwind; komponen memakai token tersebut, bukan kode hex atau palet warna bawaan Tailwind secara langsung.
- **Interaksi browser** (versi 1.9): Alpine.js, terutama untuk layar kasir (keranjang, pilih showcase, modal pembayaran, satu transaksi berjalan). Layar lain cukup form Blade biasa. Keranjang hidup di browser sampai LUNAS (FR-POS-06), sehingga **harga, stok, dan nominal wajib dihitung dan divalidasi ulang di server** saat konfirmasi; nilai dari browser tidak dipercaya.
- **Ikon** (versi 1.9): Lucide, dipakai sebagai SVG inline lewat komponen Blade dari satu sumber. Tidak mencampur set ikon lain.
- **Animasi**: cukup transisi CSS/Tailwind dan `x-transition` Alpine, maksimal sekitar 200 ms agar tidak memperlambat kasir. Tidak memakai pustaka animasi.
- **Tidak dipakai**: React/Inertia, Vue, Livewire, dan pustaka komponen UI (misalnya Ant Design). Pertimbangan: tim menguasai Laravel/Blade, hanya layar kasir yang benar-benar interaktif, dan desain sudah dirancang sebagai komponen Blade.
- **Database**: MySQL. Nominal disimpan sebagai bilangan bulat (`unsignedBigInteger`), zona waktu aplikasi Asia/Jakarta.
- **PDF**: DomPDF dari template HTML.
- **Job terjadwal**: Laravel Scheduler (cron setiap menit) untuk job Jumat 00.05 dan nonaktif akun kasir.
- **Hosting**: belum ditentukan; wajib mendukung cron dan versi PHP yang dipakai Laravel.

---

## 11. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Pembeli menunjukkan screenshot pembayaran palsu | Uang tidak masuk tetapi transaksi LUNAS | Kasir memeriksa pembayaran dan mengisi nomor referensi; nomor ganda ditolak; rekonsiliasi harian per transaksi; transaksi yang belum cocok ditahan dari pencairan. Jika kasir tanpa akses merchant, kecurangan baru ketahuan saat rekonsiliasi. Kerugian ditanggung pengelola (FR-REK-07). |
| Pembeli salah mengetik nominal (harga tidak bulat, misalnya Rp2.875) | Kurang/lebih bayar | Kasir menyebutkan nominal dan memeriksa nominal yang masuk; fitur pembayaran tambahan dan pencatatan kelebihan bayar (FR-POS-08). |
| Kasir salah memilih showcase asal barang | Harga dan stok per showcase keliru; saat showcase berbayar aktif, biaya showcase masuk ke pemilik yang salah | Pemilihan showcase wajib saat produk ada di lebih dari satu showcase; nama showcase dan label "(dingin)" di layar dan struk; stok opname; barcode per penempatan jika scanner tersedia. Barang identik dari dua showcase non-kulkas tidak bisa dibedakan dari layar (13.8). |
| Dua pembeli membayar nominal sama pada waktu berdekatan | Pencocokan keliru | Nomor referensi wajib; pencocokan memakai waktu + nomor referensi. |
| Settlement QRIS dari acquirer masuk H+1 | Dana transaksi Kamis belum masuk saat transfer Jumat | Transfer dilakukan setelah settlement masuk (siang/sore Jumat), atau cutoff dimajukan ke Rabu lewat pengaturan. |
| Kasir membatalkan atau keluar dari POS setelah pembeli membayar | Pembayaran masuk tetapi transaksi tidak tersimpan | Satu transaksi berjalan per kasir; konfirmasi dan alasan wajib sebelum membatalkan setelah Bayar; pembatalan tercatat di audit log; dana terlihat sebagai MUTASI_TANPA_TRANSAKSI saat rekonsiliasi dan dicocokkan dengan log pembatalan (FR-REK-08). |
| Laptop mati atau browser tertutup setelah pembeli membayar | Transaksi mungkin belum tersimpan | Kasir mencatat nomor referensi, nominal, dan barang sebelum pembeli pergi. Setelah login lagi, kasir memeriksa riwayat; jika transaksi belum ada, kasir membuatnya ulang dengan nomor referensi yang sama. Nomor ganda ditolak (FR-POS-05), sehingga tidak tercatat dua kali. Jika tidak dibuat ulang, dana menjadi belum teridentifikasi dan selisih stok terlihat saat opname. |
| Satu akun kasir dipakai bergantian | Selisih tidak bisa ditelusuri ke orangnya | Setiap kasir wajib memakai akunnya sendiri (FR-POS-01); kunci layar PIN (FR-AUTH-05). |
| Kasir mahasiswa berganti setiap semester | Akun lama masih aktif | Masa aktif akun kasir dan nonaktif otomatis. |
| Jumat libur nasional | Pencairan terlambat | Tanggal bayar bergeser ke hari kerja berikutnya (FR-PCR-08). |
| Konflik kepentingan (dosen penyetuju juga supplier) | Persetujuan tidak independen | Peringatan konflik dan catatan wajib yang tercatat di audit log dan LAP-03 (4.3). |
| Dosen Pengawas (satu orang) berhalangan | Pencairan tertahan | Persetujuan bisa dari HP; jika tetap tidak bisa, pembayaran bergeser ke hari kerja berikutnya. Admin tidak menggantikan Dosen. |
| (Ditunda) Tagihan mode TAGIH tidak dibayar supplier | Pemilik showcase dirugikan | Status TERLAMBAT; admin dapat memindahkan penempatan ke mode POTONG (FR-TGH-04). |
| Admin mengubah rekening penerima untuk mengalihkan dana | Pencairan salah tujuan | Rekening yang berubah ditandai di LAP-03, dikunci saat disetujui, dan perbaikannya perlu persetujuan Dosen (FR-PCR-12). |
| Tanpa printer, tanda terima titip tidak ditandatangani di tempat | Bukti penitipan lemah | PDF dikirim ke supplier dan disimpan di sistem sebagai bukti sementara. |
| Biaya transfer melebihi markup untuk pencairan kecil | Margin pengelola tergerus | Biaya tercatat di LAP-02; batas minimum dan metode transfer diputuskan saat mekanisme pencairan dibahas (13.3). |
| (Ditunda) Rekening organisasi pemilik showcase berganti atau penanggung jawab pindah | Pencairan salah tujuan | Perubahan rekening tercatat di audit log; akun penanggung jawab bisa lebih dari satu dan dikelola Admin. |

---

## 12. Prioritas Fitur MVP

### 12.1 Wajib, sesuai urutan pengerjaan
| No. | Fitur | Kebutuhan |
|--:|---|---|
| 1 | Login dan akun | FR-AUTH-01 sampai 04 |
| 2 | Master data, showcase, dan harga jual otomatis | FR-MD-01, 02, FR-MD-04 sampai 07, FR-MD-09, 10 |
| 3 | Pengaturan | FR-SET-01 sampai 05 |
| 4 | Stok per showcase, termasuk pindah stok dan opname | FR-STK-01 sampai 06, FR-STK-08 |
| 5 | POS, QRIS, struk, pembatalan, kurang/lebih bayar, rekap kasir | FR-POS-01 sampai 08, FR-KSR-01 |
| 6 | Refund | FR-RFD-01 sampai 05 |
| 7 | Rekonsiliasi QRIS | FR-REK-01, FR-REK-04 sampai 08 |
| 8 | Pencairan Jumat dengan persetujuan Dosen | FR-PCR-01 sampai 07, FR-PCR-12, 13 |
| 9 | Laporan PDF dan CSV | FR-LAP-01 sampai 04; LAP-01 sampai 04, LAP-08 |
| 10 | Audit log | FR-AUD-01 |

FR-REK-02 dan 03 menjadi wajib jika kasir tidak punya akses merchant. Jika merchant tidak menyediakan CSV, pencocokan dilakukan manual lewat FR-REK-04. FR-SET-06 menjadi wajib jika merchant mengenakan MDR.

### 12.2 Opsional, sesuai urutan prioritas
| No. | Fitur | Kebutuhan |
|--:|---|---|
| 1 | Impor CSV dan pencocokan otomatis, jika kasir punya akses merchant | FR-REK-02, 03 |
| 2 | Portal Supplier | Akun portal |
| 3 | Laporan stok dan log aktivitas | LAP-07, LAP-09, FR-AUD-02 |
| 4 | Label, scan barcode, dan cetak struk, jika perangkat tersedia | FR-MD-08, FR-POS-11 |
| 5 | Jumat libur dan biaya MDR | FR-PCR-08, FR-SET-06 |
| 6 | Kunci layar PIN dan peringatan stok | FR-AUTH-05, FR-STK-07 |
| 7 | Sisanya | Notifikasi, dashboard, ekspor transfer massal, struk digital, layar pembeli, 2FA, batas minimum pencairan, markup per kategori |

Pada MVP, portal tampil sebagai coming soon. Supplier menerima slip dalam bentuk PDF yang diunduh dan dikirim oleh Admin.

### 12.3 Tahap showcase berbayar (ditunda)
Dikerjakan setelah perjanjian dengan pemilik showcase disepakati:
- Lemari milik pihak lain dan data pemilik (FR-MD-03).
- Biaya showcase dan mode POTONG/TAGIH (5.5).
- Tagihan biaya showcase (FR-TGH-01 sampai 04).
- Pencairan ke pemilik showcase, portal pemilik, LAP-05, dan LAP-06.

---

## 13. Pertanyaan Terbuka

Pertanyaan bertanda **(penting)** dapat mengubah rancangan alur atau data.

### 13.1 Pengelola dan operasional
1. **(penting)** Jika barang hilang, rusak di tempat, atau stok selisih saat opname, siapa yang menanggung: supplier atau pengelola?
2. Unit apa yang resmi menjadi pengelola, dan atas nama siapa merchant QRIS serta rekeningnya?
3. Bagaimana hari dan jam operasional, termasuk saat libur semester?
4. Apakah markup 15% berlaku untuk semua produk, atau perlu persentase berbeda per kategori (FR-SET-07)?

### 13.2 QRIS dan pembayaran
1. **(penting)** Apakah aplikasi merchant punya akses kasir yang hanya bisa melihat transaksi? Jika tidak, kasir tidak boleh memegang login utama.
2. **(penting)** Apakah ID di bukti bayar pembeli sama dengan ID di aplikasi merchant? Jika berbeda, 6 digit dari HP pembeli tidak bisa dicocokkan.
3. **(penting)** Apakah riwayat transaksi bisa diunduh sebagai CSV, dan apakah isinya memuat ID tersebut?
4. **(penting)** Apakah aplikasi merchant bisa dibuka di laptop, atau kasir harus memakai HP?
5. Apakah penyedia QRIS mengenakan MDR, dan apakah tetap ditanggung pengelola dari markup?
6. **(penting)** Kapan dana QRIS masuk ke rekening (settlement), termasuk transaksi Kamis malam dan akhir pekan?
7. Jika dana belum teridentifikasi ternyata cocok dengan transaksi yang dibatalkan (pembeli sudah membayar tetapi barang sudah dibawa), bagaimana penyelesaiannya: hak supplier dibayar lewat penyesuaian manual (FR-PCR-03) dan sisanya menjadi pendapatan pengelola, atau dana dikembalikan ke pembeli bila diklaim?

### 13.3 Mekanisme pencairan
1. **(penting)** Pencairan dilakukan lewat rekening bank, e-wallet, atau ada penerima yang menerima tunai?
2. Dari rekening mana transfer dilakukan, dan berapa biaya transfernya?
3. Apakah biaya transfer tetap ditanggung pengelola? (Sementara: ya.)
4. Apakah ada batas minimum pencairan? (Sementara: tidak ada.)
5. Apakah batas periode Kamis 23.59 dan target transfer Jumat 16.00 realistis?

### 13.4 Admin
1. Berapa orang yang akan menjadi Admin, dan siapa yang menggantikan jika Admin berhalangan?
2. Apakah Admin sanggup merekonsiliasi setiap hari, termasuk menyusulkan hari yang terlewat?

### 13.5 Dosen Pengawas
1. Siapa Dosen Pengawasnya, dan apakah bisa menyetujui setiap Jumat sebelum transfer?
2. Apakah Dosen Pengawas juga akan menjadi supplier?
3. Apakah refund bernominal kecil tetap perlu persetujuan Dosen, dan apakah ada batas waktu pengajuan refund?
4. Apakah laporan pencairan cukup disetujui di sistem, atau tetap perlu tanda tangan basah?

### 13.6 Kasir
1. Berapa jumlah kasir, bagaimana jadwal jaganya, dan apakah digantikan tiap semester?
2. Apakah pengelola akan meminta kasir mengganti kerugian jika terbukti lalai? (Di luar aplikasi; di sistem tetap beban pengelola.)

### 13.7 Supplier
1. Berapa jumlah supplier, apa jenis produknya, dan adakah makanan yang hanya bertahan harian?
2. **(penting)** Kapan barang tidak laku diretur, dan siapa yang mengambilnya?
3. Apakah kesepakatan harga beli dibuat tertulis, dan seberapa sering harganya berubah?
4. Apakah supplier eksternal boleh ikut, dan apakah semua supplier wajib punya rekening?
5. Apakah tanda terima titip dalam bentuk PDF cukup sebagai bukti selama belum ada printer?

### 13.8 Kulkas dan showcase berbayar
1. Apakah biaya dingin Rp500 berlaku untuk semua barang di kulkas, dan berapa kulkas yang akan dipakai?
2. **(penting)** Apakah biaya showcase dihitung per barang terjual atau per barang yang ditaruh?
3. Siapa saja calon pemilik lemari, dan siapa penanggung jawab jika pemiliknya organisasi?
4. Berapa tarif biaya showcase, dan apakah ada batas maksimumnya (misalnya ≤ 10% dari harga beli)?
5. Apakah memakai mode POTONG saja, atau supplier boleh memilih POTONG atau TAGIH? (Saran: POTONG saja.)
6. Apakah lemari non-kulkas juga boleh membebankan biaya tambahan ke pembeli?
7. Jika TAGIH dipakai, bolehkah tunggakan dipotong otomatis dari pencairan supplier berikutnya, dengan persetujuan supplier?
8. **(penting)** Barang yang sama dari dua showcase non-kulkas (misalnya Rak Umum dan Lemari X) identik secara fisik, sehingga kasir tidak bisa tahu asalnya dari layar. Pilihan: (a) stiker harga/barcode per penempatan di setiap barang, (b) satu produk hanya boleh berada di satu showcase non-kulkas, atau (c) biaya showcase dihitung per barang yang ditaruh (pertanyaan 2), sehingga asal barang tidak memengaruhi pembagian uang. Di MVP dampaknya hanya selisih stok per showcase.

---

## Lampiran A: Ketertelusuran Kebutuhan

| Permintaan | Kebutuhan terkait | Laporan |
|---|---|---|
| Markup 15% (ada harga beli dan harga jual) | FR-MD-02, FR-SET-01, rumus 5.2 | LAP-02, LAP-04 |
| Kulkas milik fakultas, barang dingin +Rp500 | FR-MD-04, FR-MD-05, FR-MD-10, FR-STK-04, FR-SET-02, FR-POS-02, FR-POS-03 | LAP-02, LAP-07 |
| (Ditunda) Showcase milik fakultas juga didaftarkan | FR-MD-03, `showcase_owners` | LAP-05 |
| (Ditunda) Civitas menaruh lemari showcase | FR-MD-03, FR-MD-04, FR-MD-05 | LAP-05, LAP-07 |
| (Ditunda) Biaya untuk tiap barang di showcase (per unit terjual) | FR-MD-05, FR-MD-07, rumus 5.5 | LAP-04, LAP-05 |
| (Ditunda) Biaya ditagih langsung atau dipotong ke supplier | Mode POTONG/TAGIH (FR-MD-05), FR-TGH-01 sampai 04 | LAP-04, LAP-06 |
| Pembayaran hanya QRIS statis | FR-POS-04, FR-POS-05, FR-REK-01 sampai 08 | LAP-08 |
| Pencairan setiap Jumat beserta laporannya | FR-PCR-01 sampai 13 | LAP-03, LAP-04 |
| Role kasir (mahasiswa) dan dosen | Bagian 4, FR-AUTH-02 sampai 03 | - |
| (Ditunda) Potongan dibayar ke pemilik showcase sesuai supplier & showcase | Penempatan (FR-MD-05), snapshot `transaction_items`, FR-PCR-02 | LAP-05 |
| Laporan PDF atau CSV | FR-LAP-01 sampai 04, bagian 7 | LAP-01 sampai LAP-09 |
