# PRD: Aplikasi Kasir Titip Jual & Showcase Kampus

| | |
|---|---|
| **Versi** | 2.1 (Draf) |
| **Tanggal** | 5 Desember 2026 |
| **Penyusun** | Arief |
| **Status** | Menunggu persetujuan untuk lanjut ke tahap Design |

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
| 2.0 | **Revisi besar aturan bisnis & rekonsiliasi:** (1) **Refund pembeli dihapus** — transaksi yang sudah LUNAS dan barang yang sudah dibeli tidak dapat dikembalikan; alur **kelebihan bayar** di POS menggunakan 2 pilihan tombol (nominal pas vs nominal kelebihan sebagai request pengembalian ke Admin). (2) **Skema 15% diubah dari markup menjadi potongan/komisi supplier** — supplier menentukan harga jual dasar (Rak Umum), pembeli menanggung biaya dingin +Rp500 jika di Kulkas, dan saat pencairan Jumat hak supplier dipotong 15% lalu ditransfer dari **GoPay** pengelola ke rekening bank/e-wallet supplier. (3) **Rekonsiliasi berbasis waktu & wajib impor CSV** — input 6 digit nomor referensi di POS dihapus; pencocokan dilakukan lewat **impor CSV GoPay Merchant (wajib)** berdasarkan **waktu transaksi (±10 menit) dan nominal**, dengan tinjauan manual jika terjadi tabrakan kandidat. |
| 2.1 | **Aturan tabrakan pencocokan otomatis diubah:** pembayaran dan mutasi dengan nominal sama yang waktunya saling berdekatan (dalam toleransi) dikelompokkan. Jika jumlah pembayaran dan jumlah mutasi dalam kelompok itu **sama**, keduanya dipasangkan berurutan waktu, karena pasangan mana pun menghasilkan angka keuangan yang sama. Tinjauan manual hanya untuk kelompok yang jumlahnya **berbeda** (ada transaksi tanpa dana atau dana tanpa transaksi). FR yang berubah: FR-REK-03; ikut disesuaikan: alur 9.6 langkah 3 dan risiko "dua pembeli membayar nominal sama" di bagian 11. Rincian teknis di `docs/design.md` §8. |

---

## 1. Ringkasan & Latar Belakang

### 1.1 Latar belakang
Di lingkungan kampus banyak barang dijual dengan sistem **titip jual (reseller)**. Supplier (UMKM, mahasiswa, atau civitas lain) menitipkan barang dengan **harga jual dasar** tertentu, lalu saat pencairan setiap hari Jumat pengelola memotong **komisi 15%** dari total barang terjual dan mentransfer hak bersih supplier (85%) dari **GoPay** pengelola. Kasirnya biasanya mahasiswa. Penjualan berlangsung di **satu tempat** sebagai dana usaha fakultas. Barang disimpan di rak atau **kulkas fakultas**, dan barang di kulkas dijual **lebih mahal Rp500** (ditanggung pembeli) untuk menutup biaya listrik. Lemari showcase milik pihak lain masih direncanakan dan belum memiliki perjanjian.

Saat ini perhitungan dilakukan manual (catatan/spreadsheet), sehingga:
- sulit melacak barang supplier mana yang ada di rak dan di kulkas;
- perhitungan potongan komisi 15%, biaya dingin, dan pembagian uang ke supplier rawan salah hitung;
- pembayaran QRIS statis (GoPay Merchant) belum dicocokkan otomatis dengan data ekspor CSV merchant berdasarkan waktu transaksi;
- laporan pencairan mingguan dibuat ulang setiap Jumat.

### 1.2 Tujuan produk
1. Menghitung **harga jual akhir** (= harga jual dasar dari supplier + biaya dingin jika barang ada di kulkas) dan **potongan komisi 15%** secara otomatis.
2. Menghubungkan **supplier ↔ produk ↔ showcase (rak/kulkas)** sehingga stok dan biaya dingin per unit terjual dihitung otomatis.
3. Menyiapkan struktur data untuk **showcase berbayar**, supaya dapat ditambahkan tanpa merombak sistem setelah perjanjiannya disepakati.
4. Menerima pembayaran **hanya melalui QRIS statis** (GoPay Merchant), dengan konfirmasi cepat di kasir dan rekonsiliasi via **impor CSV** berdasarkan **waktu transaksi dan nominal**.
5. Menghasilkan **pencairan setiap hari Jumat** dari saldo GoPay pengelola yang disetujui Dosen Pengawas, lengkap dengan laporan.
6. Menyediakan **laporan PDF dan CSV** untuk setiap pihak sesuai haknya.

### 1.3 Metrik keberhasilan
| Metrik | Target |
|---|---|
| Transaksi LUNAS yang terrekonsiliasi terhadap mutasi CSV merchant | 100% |
| Selisih rekonsiliasi QRIS mingguan (sistem vs mutasi merchant) | Rp0 |
| Pencairan dibayar paling lambat Jumat pukul 16.00 WIB | ≥ 95% minggu |
| Waktu transaksi kasir (keranjang → LUNAS), median | < 60 detik |
| Perhitungan komisi atau harga jual yang dikerjakan manual | 0 |
| Perhitungan pencairan yang dikerjakan manual di spreadsheet | 0 |

---

## 2. Ruang Lingkup

### 2.1 Termasuk (in scope)
- Manajemen akun operasional (Admin Pengelola, Dosen Pengawas, Kasir) dan akun portal (Supplier, Pemilik Showcase).
- Master data supplier, produk (harga jual dasar), showcase (Rak Umum dan Kulkas), dan penempatan produk.
- Perhitungan harga jual akhir (harga dasar + biaya dingin) dan potongan komisi 15% otomatis.
- Stok barang titipan per showcase (masuk, pindah, terjual, retur tidak laku ke supplier, rusak/kedaluwarsa, opname).
- Kasir (POS) dengan pembayaran QRIS statis, pembatalan transaksi berjalan sebelum LUNAS, dan pencatatan request kelebihan bayar.
- Rekonsiliasi pembayaran QRIS (termasuk impor CSV merchant dan pencocokan otomatis berdasarkan waktu & nominal).
- Pencairan mingguan setiap Jumat dari GoPay pengelola ke supplier dengan alur persetujuan.
- Laporan PDF dan CSV.
- Audit log.

### 2.2 Tidak termasuk (out of scope)
- **Pengembalian barang atau uang (refund)** setelah transaksi selesai/LUNAS (barang yang sudah dibeli dan uang yang sudah masuk tidak dapat dikembalikan).
- Pembayaran tunai, kartu debit/kredit, QRIS dinamis, atau payment gateway.
- Pembelian putus (pengelola membeli stok di muka).
- Diskon, promo, voucher, member/poin.
- Pemesanan online atau pengantaran.
- Akuntansi penuh dan pelaporan pajak negara.
- Banyak outlet/cabang.
- Shift kasir (buka/tutup sesi jaga).
- Pada MVP: lemari milik pihak lain, biaya showcase, mode POTONG/TAGIH, pencairan ke pemilik showcase, dan login portal (lihat 12.3).
- Transfer otomatis lewat API bank/GoPay (pencairan tetap ditransfer manual oleh admin).

### 2.3 Asumsi & batasan
1. Barang dititipkan secara **konsinyasi**: supplier menentukan **harga jual dasar** (berlaku di Rak Umum) dan dibayar **85% dari harga jual dasar** (setelah dipotong komisi 15%) **hanya untuk barang yang terjual**; barang yang tidak laku diretur kembali ke supplier.
2. **Komisi 15%** dipotong dari hak supplier saat pencairan dan menjadi pendapatan pengelola. Tidak ada pembulatan harga ke ratusan (contoh: harga jual Rp7.000 → potongan komisi Rp1.050 → hak supplier Rp5.950). Hanya jika 15% menghasilkan pecahan sen (< Rp1), nilai komisi dibulatkan *half-up* ke Rp1 terdekat karena transfer cashless dan database memakai bilangan bulat rupiah.
3. **Biaya dingin** adalah tambahan harga per unit untuk barang di kulkas (default Rp500), **ditanggung pembeli** di atas harga jual dasar (`harga_jual_akhir = harga_dasar + biaya_dingin`), untuk menutup biaya listrik, dan **masuk 100% ke dana usaha pengelola** tanpa potongan ke supplier maupun dikenai komisi 15%.
4. Ada **satu QRIS statis (GoPay Merchant)** (satu NMID) yang dananya masuk ke **akun merchant GoPay milik pengelola**.
5. QRIS statis tidak mengirim notifikasi otomatis ke sistem kasir. Pembeli mengetik nominal sendiri, dan **kasir wajib memeriksa** bukti pembayaran sebelum menekan **"Pembayaran Diterima"** (lihat FR-POS-05). Kasir **tidak menginput 6 digit nomor referensi**; pencocokan dilakukan saat rekonsiliasi berdasarkan **waktu transaksi dan nominal** (termasuk lewat impor CSV GoPay Merchant).
6. Semua nominal uang disimpan sebagai **bilangan bulat rupiah**. Persentase disimpan dalam **basis poin** (15% = 1500).
7. Zona waktu sistem adalah **WIB (Asia/Jakarta)**.
8. Akun dibagi dua jenis: **akun operasional** (satu role: Admin, Dosen, atau Kasir) dan **akun portal** (Supplier dan/atau Pemilik Showcase). Orang yang memegang keduanya memiliki dua akun terpisah.
9. **Dosen Pengawas hanya satu orang** untuk saat ini. Dosen yang berperan sebagai admin adalah orang lain dan memakai akun Admin.
10. **Sementara, sampai mekanisme pencairan dibahas (13.3)**: pencairan dilakukan tiap Jumat lewat transfer manual dari **GoPay pengelola** ke rekening bank atau e-wallet supplier (bebas, tidak harus GoPay); biaya admin transfer (jika ada) ditanggung pengelola, dan tidak ada batas minimum pencairan.
11. Penjualan berlangsung di **satu tempat**, sebagai dana usaha fakultas.
12. Perangkat yang tersedia saat ini hanya **laptop**. Printer thermal, scanner barcode, dan soundbox belum ada dan bersifat opsional.

---

## 3. Glosarium

| Istilah | Definisi |
|---|---|
| **Pengelola** | Unit yang menjalankan kasir sebagai dana usaha fakultas, memiliki akun merchant QRIS (GoPay), serta menerima komisi 15% dan biaya dingin. |
| **Akun Operasional** | Akun untuk menjalankan aplikasi. Hanya berisi satu role: Admin, Dosen, atau Kasir. |
| **Akun Portal** | Akun untuk memantau data milik sendiri sebagai Supplier dan/atau Pemilik Showcase. |
| **Supplier** | Pihak yang menitipkan barang untuk dijual dan menentukan harga jual dasarnya. Bisa civitas atau pihak eksternal. |
| **Harga Jual Dasar** | Harga per unit yang ditentukan oleh supplier saat menitipkan barang (berlaku di Rak Umum), sebelum dipotong komisi 15% dan sebelum ditambah biaya dingin. |
| **Komisi (Potongan 15%)** | Potongan 15% dari harga jual dasar yang menjadi hak pengelola untuk setiap unit terjual. |
| **Hak Bersih Supplier** | Bagian yang diterima supplier per unit terjual = harga jual dasar − komisi 15% (85%). |
| **Biaya Dingin** | Tambahan harga per unit (default Rp500) yang dibayar pembeli untuk barang yang dijual dari kulkas, untuk menutup biaya listrik; masuk 100% ke dana usaha pengelola. |
| **Harga Jual (Akhir)** | Harga yang dibayar pembeli = harga jual dasar + biaya dingin (jika ada). |
| **Showcase** | Tempat barang disimpan; istilah ini juga dipakai di layar. Di MVP: **Rak Umum** dan **Kulkas**, keduanya milik pengelola dan tanpa biaya showcase. Jenis **Lemari** milik pihak lain (**showcase berbayar**) ditunda. |
| **Pemilik Showcase** | (Ditunda) Pemilik lemari: perorangan (mahasiswa, dosen, tendik) atau organisasi (prodi, UKM, ormawa). Menerima biaya showcase. |
| **Rak Umum** | Showcase bawaan milik pengelola tanpa biaya tambahan, untuk barang yang tidak disimpan di kulkas. |
| **Penempatan** | Hubungan satu produk dengan satu showcase; menyimpan stok di showcase itu dan menentukan biaya dingin serta harga jual akhirnya. |
| **Biaya Showcase** | (Ditunda) Tarif Rp per unit terjual yang **ditanggung supplier**, menjadi hak pemilik showcase. |
| **Mode POTONG** | (Ditunda) Biaya showcase dipotong dari pencairan supplier, lalu dibayarkan pengelola ke pemilik showcase. |
| **Mode TAGIH** | (Ditunda) Supplier menerima hak bersihnya, lalu sistem membuat tagihan biaya showcase yang dibayar supplier langsung ke pemilik showcase. |
| **Periode Pencairan** | Rentang waktu transaksi yang dibayarkan pada Jumat tertentu (default Jumat 00.00 sampai Kamis 23.59.59 WIB). |
| **Request Kelebihan Bayar** | Permintaan pengembalian selisih uang ke pembeli akibat pembeli salah transfer nominal lebih besar dari total belanja, dicatat di POS untuk ditindaklanjuti Admin (bukan refund barang). |

---

## 4. Role & Hak Akses

### 4.1 Daftar role
| Role | Siapa | Tanggung jawab utama |
|---|---|---|
| **Admin Pengelola** | Staf pengelola atau dosen yang ditunjuk sebagai admin (bukan Dosen Pengawas) | Bisa memakai semua fitur operasional: master data, harga jual dasar, tarif, akun, stok, transaksi POS, rekonsiliasi (termasuk impor CSV), pengembalian kelebihan bayar, membuat dan membayar pencairan dari GoPay. Tidak bisa menyetujui pencairan dan perubahan persentase komisi. |
| **Dosen Pengawas** | Satu dosen penanggung jawab | Menyetujui pencairan Jumat dan perubahan persentase komisi; mendaftarkan supplier, produk, dan penempatan baru jika Admin tidak ada; mengawasi kasir; melihat semua laporan dan audit log. |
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
| Lihat persentase komisi & hak bersih supplier | ✔ | 👁 | - | 👁 miliknya | - |
| Kelola showcase (dan pemiliknya saat showcase berbayar aktif) | ✔ | 👁 | 👁 nama showcase | 👁 miliknya | 👁 miliknya |
| Kelola penempatan (biaya dingin; tarif & mode saat showcase berbayar aktif) | ✔ | ✔ buat baru | 👁 nama showcase & harga jual | 👁 miliknya | 👁 miliknya |
| Catat barang masuk, retur & pindah stok | ✔ | 👁 | ✔ | 👁 miliknya | 👁 showcasenya |
| Catat barang rusak/kedaluwarsa | ✔ verifikasi | 👁 | ✔ input | 👁 miliknya | 👁 showcasenya |
| Stok opname | ✔ input & setujui input Kasir | ✔ setujui input Admin | ✔ input | - | - |
| Transaksi POS | ✔ | - | ✔ | - | - |
| Konfirmasi pembayaran QRIS | ✔ | - | ✔ | - | - |
| Batalkan transaksi yang sedang berjalan | ✔ miliknya | - | ✔ miliknya | - | - |
| Catat kelebihan bayar di POS (kirim ke Admin) | ✔ | - | ✔ | - | - |
| Proses pengembalian kelebihan bayar | ✔ | 👁 | - | - | - |
| Rekonsiliasi QRIS (impor CSV & pencocokan) | ✔ | 👁 | - | - | - |
| Tetapkan status TANPA_DANA | ✔ usulkan | ✔ setujui | - | - | - |
| Buat & tinjau draf pencairan | ✔ | 👁 | - | - | - |
| Setujui pencairan | - | ✔ | - | - | - |
| Catat transfer & bukti pencairan | ✔ | 👁 | - | 👁 miliknya | 👁 miliknya |
| Perbaiki rekening setelah pencairan disetujui | ✔ ajukan | ✔ setujui | - | - | - |
| Tandai lunas tagihan mode TAGIH | ✔ | 👁 | - | 👁 miliknya | ✔ miliknya |
| Pengaturan sistem | ✔ | ✔ setujui perubahan komisi | - | - | - |
| Laporan | Semua | Semua | LAP-01 miliknya | LAP-04, 06, 07 miliknya | LAP-05, 06, 07 miliknya |
| Audit log | ✔ | ✔ | - | - | - |

### 4.3 Pemisahan tugas
- Admin **tidak bisa** menyetujui pencairan dan perubahan persentase komisi; persetujuan hanya oleh Dosen Pengawas, dan Admin tidak menggantikan Dosen saat berhalangan.
- Role Admin dan Dosen tidak boleh dipegang orang yang sama. Akun Dosen baru hanya aktif setelah disetujui Dosen Pengawas yang aktif; akun Dosen pertama dibuat saat instalasi.
- Dosen Pengawas **tidak bisa** mengubah angka pencairan, hanya menyetujui atau menolak dengan catatan.
- Jika Dosen Pengawas juga menjadi penerima pada periode tersebut (misalnya sebagai supplier), sistem menampilkan **peringatan konflik kepentingan**. Dosen tetap dapat menyetujui, tetapi **wajib mengisi catatan**, dan catatan itu tercatat di audit log serta tampil di LAP-03.
- Stok opname yang diinput Admin harus disetujui Dosen Pengawas.
- Kasir tidak bisa mengubah harga, tarif, atau data pencairan, dan tidak bisa mengakses laporan margin/komisi pengelola.
- Transaksi yang dilayani Admin, dan transaksi kasir atas barang miliknya sendiri, **tidak diblokir** tetapi ditandai di LAP-08 (FR-REK-06).

---

## 5. Model Bisnis & Aliran Uang

### 5.1 Aliran uang

```mermaid
flowchart LR
  P[Pembeli] -- "bayar harga jual akhir via QRIS GoPay" --> R[(Akun Merchant GoPay<br/>milik Pengelola)]
  R -- "potongan komisi 15% + biaya dingin<br/>(dana usaha)" --> PG[Pengelola]
  R -- "85% harga jual dasar<br/>(transfer tiap Jumat dari GoPay)" --> S[Supplier]
```

Komponen harga jual dan pembagiannya:

| Komponen | Dibayar oleh | Menjadi hak |
|---|---|---|
| 85% Harga jual dasar | Pembeli | Supplier |
| Potongan komisi 15% dari harga jual dasar | Pembeli (dipotong dari hak supplier saat pencairan) | Pengelola |
| Biaya dingin (barang di kulkas, default Rp500) | Pembeli (ditambahkan di atas harga jual dasar) | Pengelola (dana usaha, untuk biaya listrik) |

### 5.2 Rumus perhitungan

**Harga jual & potongan komisi (dihitung otomatis per penempatan)**
```
biaya_dingin      = biaya tambahan dari showcase       // default Rp500 untuk kulkas, Rp0 untuk lainnya
harga_jual_akhir  = harga_dasar + biaya_dingin         // nominal yang dibayar pembeli
komisi_unit       = harga_dasar × 1500 / 10000         // 15%, dibulatkan half-up ke Rp1 bila ada pecahan sen
hak_supplier_unit = harga_dasar − komisi_unit          // 85% hak bersih supplier per unit
```
Tidak ada pembulatan harga ke ratusan. Karena transfer cashless dan basis data rupiah memakai bilangan bulat (tanpa pecahan sen), hanya jika `harga_dasar × 15%` menghasilkan desimal/sen, nilai komisi dibulatkan *half-up* ke Rp1 terdekat (contoh: harga dasar Rp3.333 → komisi Rp499,95 → **Rp500**, hak supplier **Rp2.833**).

| Produk (penempatan) | Harga dasar (supplier) | Biaya dingin | **Harga jual akhir** | Potongan komisi 15% | **Hak supplier (85%)** |
|---|--:|--:|--:|--:|--:|
| Risoles (Rak Umum) | 7.000 | - | **7.000** | 1.050 | **5.950** |
| Donat (Rak Umum) | 2.500 | - | **2.500** | 375 | **2.125** |
| Es Teh Botol (Rak Umum) | 4.000 | - | **4.000** | 600 | **3.400** |
| Es Teh Botol (Kulkas) | 4.000 | 500 | **4.500** | 600 | **3.400** |

**Per transaksi**
```
subtotal_baris = harga_jual_akhir × qty
total          = Σ subtotal_baris                    // nominal yang dibayar via QRIS
```
Semua komponen (`harga_dasar`, `komisi_bp`, `komisi_unit`, `hak_supplier_unit`, `biaya_dingin`, `harga_jual_akhir`) **disimpan sebagai snapshot** di setiap baris transaksi.

**Per periode pencairan, per supplier**
```
hak_supplier  = Σ hak_supplier_unit × qty (transaksi LUNAS)
penyesuaian   = − potongan manual (beralasan) + koreksi
diterima      = hak_supplier + penyesuaian
                (wajib ≥ Rp0; penyesuaian negatif yang membuat diterima < Rp0 ditolak sistem)
```

**Per periode, pengelola**
```
pendapatan_komisi    = Σ komisi_unit × qty
pendapatan_dingin    = Σ biaya_dingin × qty
pendapatan_pengelola = pendapatan_komisi + pendapatan_dingin − biaya MDR (jika ada)
                       − Σ total transaksi TANPA_DANA
```
Komisi dan biaya dingin masuk ke dana yang sama, tetapi dipisahkan di LAP-02 agar terlihat berapa dana yang terkumpul untuk biaya listrik.

**Invarian (wajib seimbang sebelum pencairan diajukan)**
```
Σ QRIS masuk = Σ diterima supplier + pendapatan_pengelola − Σ penyesuaian supplier
```

Catatan invarian:
- Σ QRIS masuk dihitung setelah dipotong MDR (jika ada), dan tidak termasuk kelebihan bayar (`overpayments`) maupun dana belum teridentifikasi.
- Transaksi yang ditahan karena belum cocok saat rekonsiliasi (FR-REK-05) tidak dihitung di kedua sisi sampai cocok.
- Transaksi TANPA_DANA masuk ke periode saat disetujui: Σ QRIS masuk tidak bertambah, supplier tetap menerima haknya, dan pendapatan pengelola berkurang sebesar total transaksi (`hak_supplier` + komponen pengelola tidak masuk).
- Dana belum teridentifikasi tidak dihitung di kedua sisi.
- Biaya transfer (jika ada) tidak ikut invarian karena baru diketahui setelah transfer. Biaya ini mengurangi margin bersih di LAP-02.

### 5.3 Contoh 1: satu transaksi

Data penempatan:
- **Risoles**: Supplier A, harga jual dasar Rp7.000, di **Rak Umum**.
- **Es Teh Botol**: Supplier B, harga jual dasar Rp4.000, di **Kulkas**; biaya dingin Rp500.

Struk:
| Item | Qty | Harga | Jumlah |
|---|--:|--:|--:|
| Risoles · Rak Umum | 2 | 7.000 | 14.000 |
| Es Teh Botol · Kulkas (dingin) | 1 | 4.500 | 4.500 |
| **Total dibayar via QRIS** | | | **18.500** |

Pembagian:
| Penerima | Perhitungan | Jumlah |
|---|---|--:|
| Supplier A (85%) | 2 × 5.950 | 11.900 |
| Supplier B (85%) | 1 × 3.400 | 3.400 |
| Pengelola (komisi 15%) | (2 × 1.050) + (1 × 600) | 2.700 |
| Pengelola (biaya dingin) | 1 × 500 | 500 |
| **Total** | | **18.500** ✔ |

### 5.4 Contoh 2: satu periode pencairan

Periode **Jumat 16 Okt 2026 00.00 sampai Kamis 22 Okt 2026 23.59**, dibayar **Jumat 23 Okt 2026** dari GoPay pengelola.

| Supplier | Produk | Showcase | Harga dasar | Harga jual akhir | Terjual | Penjualan |
|---|---|---|--:|--:|--:|--:|
| A | Risoles | Rak Umum | 7.000 | 7.000 | 100 | 700.000 |
| B | Es Teh Botol | Kulkas | 4.000 | 4.500 | 50 | 225.000 |
| B | Es Teh Botol | Rak Umum | 4.000 | 4.000 | 30 | 120.000 |
| C | Brownies | Rak Umum | 10.000 | 10.000 | 50 | 500.000 |
| | | | | | **QRIS masuk** | **1.545.000** |

Pembagian hasil pencairan (tanpa refund karena barang yang sudah dibeli tidak dapat dikembalikan):

| Penerima | Perhitungan | Diterima |
|---|---|--:|
| Supplier A | 100 × 5.950 | 595.000 |
| Supplier B | 80 × 3.400 | 272.000 |
| Supplier C | 50 × 8.500 | 425.000 |
| Pengelola (komisi 15%) | (100 × 1.050) + (80 × 600) + (50 × 1.500) | 228.000 |
| Pengelola (biaya dingin) | 50 × 500 | 25.000 |
| **Total** | | **1.545.000** ✔ |

### 5.5 Rancangan showcase berbayar (ditunda)
Bagian ini belum berlaku karena perjanjian dengan pemilik showcase belum ada, termasuk dasar biayanya: per barang terjual atau per barang yang ditaruh (13.8). Rancangan sementara memakai **per barang terjual** dan ditanggung supplier.

Contoh: 10 Risoles terjual dengan harga jual dasar Rp7.000 (komisi 15% = Rp1.050, hak supplier sebelum biaya showcase = Rp5.950), dan biaya showcase Rp500 per barang.

| | POTONG | TAGIH |
|---|---|---|
| Pengelola transfer ke supplier | Rp54.500 (Rp59.500 dipotong Rp5.000) | Rp59.500 |
| Pemilik showcase menerima Rp5.000 dari | Pengelola | Supplier, dibayar langsung |
| Hasil akhir supplier | Rp54.500 | Rp54.500 |
| Komisi pengelola (15%) | Rp10.500 | Rp10.500 |

Saat diterapkan, rumus pencairan bertambah:
```
biaya_showcase_baris  = tarif_biaya_showcase × qty
diterima_supplier     = hak_supplier − Σ biaya_showcase_baris mode POTONG + penyesuaian
diterima_pemilik      = Σ biaya_showcase_baris mode POTONG
tagihan               = Σ biaya_showcase_baris mode TAGIH (ditagih ke supplier, tidak lewat pengelola)
```
Tarif biaya showcase dan mode tagih juga disimpan sebagai snapshot di baris transaksi.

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
| FR-MD-02 | **Produk**: kode, nama, supplier, **harga jual dasar** (ditentukan supplier), kategori, status, foto (opsional). Harga jual akhir dihitung otomatis per penempatan (`harga jual dasar + biaya dingin`). Harga jual dasar hanya bisa diubah Admin dan berlaku untuk penjualan setelah waktu perubahan. | M |
| FR-MD-03 | **Pemilik Showcase**: jenis (perorangan/organisasi), nama (misalnya "Fakultas Teknik"), kategori (mahasiswa/dosen/tendik/fakultas/prodi/UKM/ormawa), nomor identitas atau kode unit, rekening tujuan, akun penanggung jawab (satu atau lebih, opsional), status. | T |
| FR-MD-04 | **Showcase**: kode, nama, jenis (**Rak Umum / Kulkas**; **Lemari** ditunda), pemilik, kapasitas (opsional), **biaya dingin per unit** (default Rp500 untuk kulkas, Rp0 untuk lainnya), status. Sistem menyediakan **Rak Umum** dan **Kulkas** milik pengelola. Di layar disebut "Showcase". | M |
| FR-MD-05 | **Penempatan**: produk × showcase; biaya dingin (mengikuti showcase, bisa diubah per penempatan), stok, tanggal mulai/selesai, status. Sistem menampilkan rincian harga jual akhir dan proyeksi potongan komisi 15% serta hak supplier (untuk Admin/Dosen). Kolom tarif biaya showcase dan mode tagih disiapkan untuk tahap berikutnya dan kosong di MVP. | M |
| FR-MD-06 | Satu produk boleh berada di beberapa showcase dengan harga jual akhir berbeda (contoh: Es Teh Botol di Rak Umum Rp4.000, di Kulkas Rp4.500). Barang yang sama tetap **satu produk**, bukan dua produk terpisah, sehingga harga jual dasar cukup disimpan sekali. Satu pasangan produk-showcase hanya boleh punya satu penempatan aktif. | M |
| FR-MD-07 | Perubahan harga jual dasar, tarif, biaya dingin, atau mode tagih hanya berlaku untuk penjualan setelah waktu perubahan (tidak berlaku mundur) dan tercatat di audit log. | M |
| FR-MD-08 | Cetak label harga/barcode per penempatan, sehingga hasil scan langsung menunjukkan produk, showcase, dan harga jualnya. | S |
| FR-MD-09 | Dosen Pengawas dapat mendaftarkan supplier, produk, dan penempatan **baru**. Data itu ditandai untuk ditinjau Admin dan tercatat di audit log. Mengubah data yang sudah ada serta mendaftarkan pemilik dan showcase tetap tugas Admin. Penempatan yang melibatkan Dosen sendiri harus didaftarkan Admin. | M |
| FR-MD-10 | Saat mendaftarkan produk, Admin memilih **satu atau lebih showcase** dari daftar showcase aktif (Rak Umum tercentang secara default), dan sistem membuat satu penempatan untuk setiap showcase yang dipilih. Penempatan di showcase berjenis Kulkas otomatis memakai biaya dingin; tidak ada penanda "dingin" terpisah di produk. | M |

Kriteria penerimaan:
- Harga jual akhir selalu sama dengan harga jual dasar + biaya dingin, dan tidak bisa diubah manual di POS.
- Saat showcase berbayar aktif, sistem menolak tarif biaya showcase yang lebih besar dari hak bersih supplier (`harga jual dasar − komisi`).
- Showcase tidak bisa dinonaktifkan selama masih ada stok atau penempatan aktif.
- Setiap barang yang dijual **selalu** terhubung ke satu penempatan (minimal Rak Umum), sehingga showcasenya selalu dapat ditelusuri.

### 6.3 Stok titipan (STK)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-STK-01 | Catat barang masuk per penempatan: qty, tanggal, tanggal kedaluwarsa (opsional), penerima. Sistem membuat **tanda terima titip** (PDF) yang dikirim ke supplier dan disimpan sebagai bukti, karena belum ada printer. Tanda terima menampilkan produk, qty, tanggal, dan harga jual dasar yang dititipkan. | M |
| FR-STK-02 | Stok berkurang otomatis saat transaksi LUNAS. (Tidak ada penambahan stok dari refund karena refund pembeli ditiadakan). | M |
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
| FR-POS-03 | Tampilkan harga jual akhir per item dan total. Setiap baris keranjang **selalu menampilkan nama showcase**; item dari showcase berjenis Kulkas diberi label tambahan **"(dingin)"**. Kasir tidak melihat rincian komisi/margin pengelola. | M |
| FR-POS-04 | Layar pembayaran untuk kasir menampilkan **nominal total dengan huruf besar** untuk disebutkan ke pembeli. Pembeli memindai **QRIS statis (GoPay Merchant) yang dicetak di meja kasir**; layar ini tidak ditunjukkan ke pembeli dan tidak menampilkan gambar QRIS. | M |
| FR-POS-05 | Kasir memeriksa pembayaran masuk di aplikasi merchant atau bukti bayar di HP pembeli (nominal dan waktu sesuai). Kasir **tidak menginput 6 digit nomor referensi**. Setelah pembayaran dipastikan masuk, kasir menekan **"Pembayaran Diterima"** (lihat juga pilihan nominal pas vs kelebihan di FR-POS-08). Saat konfirmasi, sistem **menyimpan transaksi berstatus LUNAS** beserta nomor transaksi, pembayaran, dan waktu bayar akurat (WIB). | M |
| FR-POS-06 | Setiap kasir hanya punya **satu transaksi berjalan**. Keranjang dan pembayaran yang belum dikonfirmasi tidak disimpan sebagai transaksi: jika kasir menekan Batalkan, keluar dari POS, atau pindah menu, transaksi direset. Setelah kasir menekan Bayar, membatalkan atau keluar dari layar pembayaran meminta konfirmasi dengan **alasan wajib**, lalu dicatat di audit log: kasir, waktu, isi keranjang, dan total. | M |
| FR-POS-07 | Struk ditampilkan di layar, berisi nomor transaksi, waktu, kasir, item (dengan nama showcase dan label dingin), harga, dan total. | M |
| FR-POS-08 | Sebelum menyelesaikan transaksi di layar pembayaran, kasir memiliki **2 pilihan tombol**: (1) **Nominal Pas** untuk langsung konfirmasi transaksi, atau (2) **Nominal Kelebihan** yang membuka form pengisian nominal uang masuk; sistem otomatis mengurangi nominal masuk dengan total belanja (`kelebihan = nominal_masuk − total_belanja`) dan mengirimkannya ke Admin sebagai **request kelebihan bayar** (bukan refund barang) untuk ditransfer balik. Jika pembeli membayar kurang, kasir menambahkan pembayaran kedua untuk sisanya sebelum konfirmasi; semua pembayaran disimpan saat transaksi LUNAS. | M |
| FR-POS-09 | Struk digital lewat QR atau tautan. | C |
| FR-POS-10 | Layar kedua untuk pembeli (menampilkan keranjang dan QRIS). | C |
| FR-POS-11 | Cetak struk ke printer thermal 58/80 mm melalui browser, jika printer tersedia. | C |

Status transaksi:
```
(keranjang di layar POS, belum disimpan) → LUNAS
LUNAS → TANPA_DANA (diusulkan Admin, disetujui Dosen)
```
Transaksi yang dibatalkan sebelum LUNAS tidak disimpan sebagai transaksi; pembatalan setelah Bayar hanya tercatat di audit log (FR-POS-06). Transaksi LUNAS bersifat final (tidak ada refund).

Kriteria penerimaan:
- Kasir dan Admin tidak bisa mengubah harga atau memberi diskon di POS.
- Transaksi LUNAS tidak bisa diubah, dihapus, atau direfund; satu-satunya koreksi keuangan apabila dana terbukti tidak masuk adalah penetapan TANPA_DANA (FR-REK-07).
- Nomor transaksi unik dengan format `TRX-YYYYMMDD-NNNN` dan dibuat saat transaksi LUNAS, sehingga tidak ada nomor yang terlewat.
- Kasir tidak bisa memulai transaksi kedua sebelum transaksi berjalan dikonfirmasi atau dibatalkan.
- Item tidak bisa masuk keranjang tanpa showcase yang jelas; nama showcase tampil di keranjang dan struk.
- Setiap baris transaksi menyimpan snapshot harga jual dasar, persentase komisi (`komisi_bp`), komisi per unit, hak supplier per unit, biaya dingin, harga jual akhir, tarif biaya showcase, mode tagih, supplier, showcase, dan pemilik.

### 6.5 Rekap kasir (KSR)
Shift tidak dipakai. Pembayaran hanya lewat QRIS sehingga tidak ada uang tunai yang dihitung, identitas kasir sudah tercatat dari akunnya, dan pencocokan total dilakukan Admin lewat rekonsiliasi harian.

| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-KSR-01 | Admin dan Dosen dapat melihat rekap per kasir dan rentang waktu: jumlah transaksi dan total QRIS LUNAS. | M |

### 6.6 Refund (RFD) — *Dihapus di v2.0*
> Fitur pengembalian barang atau uang (refund) **dihapus** di PRD v2.0: barang yang sudah dibeli dan uang yang sudah masuk tidak dapat dikembalikan. Jika pembeli salah transfer melebihi total belanja, penanganannya melalui **request kelebihan bayar** di `FR-POS-08` (bukan refund).

### 6.7 Rekonsiliasi QRIS (REK)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-REK-01 | Admin mengisi total harian dari aplikasi/portal GoPay Merchant (opsional sebagai cek silang cepat); sistem menampilkan selisih terhadap total transaksi LUNAS hari itu. | M |
| FR-REK-02 | **Impor CSV riwayat transaksi dari GoPay Merchant** dengan pemetaan kolom yang dapat diatur (tanggal/waktu, nominal bruto/netto, status, catatan/ID merchant bila ada), mendukung impor untuk satu hari maupun rentang beberapa hari sekaligus. | M |
| FR-REK-03 | **Pencocokan otomatis** antara pembayaran transaksi POS dan baris mutasi CSV berdasarkan **waktu transaksi (±10 menit, dapat diatur)** dan **nominal** (tanpa nomor referensi). Pembayaran dan mutasi bernominal sama yang waktunya saling berdekatan dalam toleransi dikelompokkan. Jika jumlah pembayaran **sama** dengan jumlah mutasi di kelompok itu, sistem memasangkannya berurutan waktu. Jika jumlahnya **berbeda**, seluruh kelompok **tidak dicocokkan otomatis** dan ditandai untuk pencocokan manual oleh Admin. | M |
| FR-REK-04 | Status hasil: COCOK, TRANSAKSI_TANPA_MUTASI, MUTASI_TANPA_TRANSAKSI. Admin dapat mencocokkan manual dengan catatan. | M |
| FR-REK-05 | Transaksi yang belum cocok ditahan dari pencairan sampai cocok, lalu masuk ke periode saat transaksi itu cocok. Draf pencairan dihitung ulang setelah rekonsiliasi. | M |
| FR-REK-06 | LAP-08 menandai transaksi yang dilayani Admin dan transaksi kasir atas barang miliknya sendiri (nomor identitas kasir sama dengan supplier). Transaksi tersebut tidak diblokir. | M |
| FR-REK-07 | Jika transaksi LUNAS terbukti tanpa dana, Admin mengusulkan status **TANPA_DANA** dan Dosen menyetujuinya, paling lambat Jumat berikutnya. Jika dana masuk sebagian, kekurangannya diperlakukan sama. Stok tidak dikembalikan. Supplier tetap menerima haknya, dan **kerugian ditanggung pengelola**. | M |
| FR-REK-08 | Dana yang tidak cocok dengan transaksi apa pun dicatat sebagai **belum teridentifikasi**: tidak dicairkan dan bukan pendapatan pengelola, sampai diklaim dan Admin mentransfernya kembali. Admin memeriksa log pembatalan (FR-POS-06) dengan nominal dan waktu yang sama; jika cocok, dana diberi catatan yang merujuk log tersebut, dan penyelesaiannya diputuskan bersama Dosen Pengawas (13.2). | M |

### 6.8 Pencairan Jumat (PCR)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-PCR-01 | Periode default **Jumat 00.00 sampai Kamis 23.59.59 WIB**; hari dan jam cutoff dapat diatur. | M |
| FR-PCR-02 | Job otomatis setiap **Jumat 00.05 WIB** membuat draf pencairan berkode `PCR-YYYYMMDD`: rincian per supplier (hak bersih 85% = harga jual dasar − komisi 15%) dan pendapatan pengelola (komisi 15% dan biaya dingin; rumus di 5.2). Job aman dijalankan ulang tanpa membuat data ganda. | M |
| FR-PCR-03 | Admin meninjau draf dan boleh menambah penyesuaian manual dengan alasan wajib, lalu mengajukan ke Dosen. Penyesuaian manual tetap ada saat draf dihitung ulang. | M |
| FR-PCR-04 | Sistem menolak pengajuan jika invarian di 5.2 tidak seimbang atau masih ada tanggal dalam periode yang belum direkonsiliasi. | M |
| FR-PCR-05 | Dosen menyetujui atau menolak dengan catatan. Jika Dosen juga menjadi penerima pada periode itu, catatan wajib diisi (4.3). Setelah disetujui, angka terkunci; perubahan hanya lewat penyesuaian di periode berikutnya. | M |
| FR-PCR-06 | Admin mentransfer dana dari saldo **GoPay pengelola** ke rekening bank atau e-wallet supplier, lalu mencatat transfer per penerima (tanggal, nominal, bukti transfer). Periode berstatus SELESAI jika semua supplier dengan nilai di atas Rp0 sudah dibayar; baris pengelola tidak ikut syarat ini. Jika transfer gagal, status tetap DIBAYAR_SEBAGIAN sampai berhasil. | M |
| FR-PCR-07 | Sistem menolak penyesuaian negatif yang membuat nilai diterima supplier kurang dari Rp0 (tidak ada saldo terbawa negatif ke periode berikutnya). | M |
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
| FR-SET-01 | Persentase **komisi/potongan** (default 15%). Perubahan harus disetujui Dosen Pengawas, berlaku untuk penjualan setelah waktu persetujuan, dan perhitungan proyeksi komisi/hak supplier diperbarui. | M |
| FR-SET-02 | Biaya dingin default untuk kulkas baru (default Rp500). | M |
| FR-SET-03 | NMID dan nama merchant QRIS statis (GoPay Merchant). Gambar QRIS tidak diunggah karena memakai QRIS cetak di meja kasir. | M |
| FR-SET-04 | Jadwal dan cutoff pencairan, serta **toleransi waktu pencocokan otomatis rekonsiliasi CSV** (default `±10 menit`). | M |
| FR-SET-05 | Kop laporan: logo, nama unit, alamat, nama penandatangan. | M |
| FR-SET-06 | Biaya MDR QRIS (default 0%, ditanggung pengelola dari komisi 15%) dan pemisah CSV (default `;`). | S (M jika merchant mengenakan MDR) |
| FR-SET-07 | Komisi berbeda per kategori produk (menimpa komisi global). | C |

### 6.12 Audit log (AUD)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-AUD-01 | Catat siapa, kapan, aksi, data sebelum/sesudah, dan alamat IP untuk: perubahan master data, harga jual dasar, komisi, tarif, dan biaya dingin; konfirmasi pembayaran; pembatalan transaksi setelah Bayar (FR-POS-06); pencatatan dan pengembalian kelebihan bayar; impor CSV dan pencocokan rekonsiliasi; penyesuaian dan persetujuan pencairan; serta perubahan pengaturan. | M |
| FR-AUD-02 | Admin dan Dosen dapat mencari audit log dan mengekspornya ke CSV. | S |

### 6.13 Dashboard (DSB)
| ID | Kebutuhan | Prioritas |
|---|---|:-:|
| FR-DSB-01 | Ringkasan hari ini: omzet, komisi pengelola, jumlah transaksi, produk terlaris. | C |
| FR-DSB-02 | Status pencairan berjalan dan tagihan TAGIH yang belum lunas. | C |

---

## 7. Laporan (PDF & CSV)

### 7.1 Daftar laporan
| ID | Laporan | Isi utama | Filter | Akses |
|---|---|---|---|---|
| LAP-01 | **Penjualan Harian / per Kasir** | No. transaksi, waktu, kasir, item, showcase, harga jual akhir, total, status | Tanggal, kasir | Admin, Dosen, Kasir (miliknya, tanpa rincian komisi) |
| LAP-02 | **Margin Pengelola** | Per produk/supplier: qty, harga jual dasar, komisi per unit (15%), total komisi, biaya dingin (dipisah dari komisi), MDR, kerugian TANPA_DANA, biaya transfer, margin bersih | Rentang tanggal / periode | Admin, Dosen |
| LAP-03 | **Rekap Pencairan Mingguan** | Per penerima: jenis (supplier/pengelola), nama, rekening/e-wallet, nominal, status, tanggal bayar; total & cek invarian; catatan konflik kepentingan Dosen (jika ada); penyesuaian manual beserta alasannya; tanda rekening yang berubah sejak periode lalu; jumlah transaksi ditahan, TANPA_DANA, dan yang ditandai di LAP-08 | Periode | Admin, Dosen |
| LAP-04 | **Slip Pencairan Supplier** | Per produk × showcase: qty terjual, harga jual dasar, total penjualan dasar, potongan komisi (15%), hak bersih supplier (85%); penyesuaian; diterima | Periode, supplier | Supplier (miliknya), Admin, Dosen |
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
| `products` | id, kode, nama, supplier_id, **harga_dasar** (harga jual dasar dari supplier), kategori, status, dibuat_oleh, ditinjau_oleh | Biaya dingin tidak disimpan di sini |
| `showcase_owners` | id, jenis (PERORANGAN/ORGANISASI), nama, kategori (mahasiswa/dosen/tendik/fakultas/prodi/UKM/ormawa), no_identitas_atau_kode_unit, rekening, status | Contoh: "Fakultas Teknik" |
| `showcase_owner_users` | owner_id, user_id | Akun penanggung jawab pemilik |
| `showcases` | id, kode, nama, jenis (LEMARI/KULKAS/RAK_UMUM), lokasi, owner_id, kapasitas, biaya_dingin_default, status | |
| `placements` | id, product_id, showcase_id, tarif_biaya_showcase, mode_tagih (POTONG/TAGIH), biaya_dingin, mulai, selesai, status, stok, dibuat_oleh, ditinjau_oleh | Unik aktif per produk-showcase; harga jual dihitung |
| `stock_movements` | id, placement_id, jenis (MASUK/TERJUAL/PINDAH/RETUR/RUSAK/KEDALUWARSA/OPNAME), qty, ref_id, user_id, diverifikasi_oleh, waktu | |
| `transactions` | id, no_trx, kasir_id (akun Kasir atau Admin), total, status, dibuat, dibayar, payout_period_id | |
| `transaction_items` | id, transaction_id, placement_id, product_id, supplier_id, showcase_id, owner_id, nama_produk, **harga_dasar, komisi_bp, komisi_unit, hak_supplier_unit, biaya_dingin, harga_jual_akhir**, qty, subtotal, tarif_biaya_showcase, biaya_showcase, mode_tagih | Semua nilai snapshot |
| `payments` | id, transaction_id, nominal, dikonfirmasi_oleh, waktu, status_rekon | Bisa lebih dari satu per transaksi; disimpan bersama transaksi saat LUNAS (tanpa input no_referensi kasir) |
| `payout_periods` | id, kode, mulai, selesai, tgl_bayar, status, dibuat_oleh, disetujui_oleh, disetujui_pada, catatan | |
| `payouts` | id, period_id, jenis_penerima (SUPPLIER/PEMILIK/PENGELOLA), penerima_id, kotor, potongan, penyesuaian, diterima, rekening_snapshot, rekening_berubah, biaya_transfer, status, bukti_transfer, dibayar_pada | Snapshot terkunci setelah disetujui |
| `payout_lines` | id, payout_id, sumber (HAK_SUPPLIER/KOMISI/BIAYA_SHOWCASE/BIAYA_DINGIN/TANPA_DANA/PENYESUAIAN), ref_id, nominal, keterangan | |
| `showcase_invoices` | id, no_tagihan, period_id, supplier_id, owner_id, total, jatuh_tempo, status, bukti, dilunasi_pada | Mode TAGIH |
| `bank_mutations` | id, tanggal, nominal, no_referensi_merchant (opsional dari CSV), raw_data, matched_payment_id, status | Hasil impor CSV GoPay Merchant atau input manual, termasuk dana belum teridentifikasi |
| `settings` | key, value, diubah_oleh, disetujui_oleh | Termasuk komisi_bp, biaya_dingin_default, recon_time_tolerance_minutes |
| `audit_logs` | id, user_id, aksi, entitas, entitas_id, sebelum, sesudah, ip, waktu | Hanya tambah, tidak bisa diubah |

---

## 9. Alur Pengguna

### 9.1 Menyiapkan showcase
1. Sistem menyediakan showcase **Rak Umum** dan **Kulkas** milik pengelola. Admin dapat menambah kulkas lain.
2. Untuk kulkas, biaya dingin terisi otomatis Rp500 dan dapat diubah Admin.

### 9.2 Titip barang
1. Supplier membawa barang, lalu Kasir atau Admin mengecek apakah penempatannya sudah terdaftar.
2. **Jika penempatan sudah ada**: Kasir atau Admin mencatat qty masuk (dan tanggal kedaluwarsa jika ada), lalu stok bertambah.
3. **Jika penempatan belum ada**: barang belum bisa dijual dan Kasir tidak mencatat apa pun di sistem. Admin atau Dosen mendaftarkan supplier dan produk dengan **harga jual dasar** yang ditentukan supplier (bisa dari HP), serta memilih showcase tempat barang akan ditaruh (misalnya Rak Umum dan Kulkas). Setelah itu, barang dicatat seperti langkah 2.
4. Sistem menampilkan **harga jual akhir** (harga jual dasar + biaya dingin bila di kulkas) serta proyeksi potongan komisi 15% dan hak bersih supplier (85%).
5. Sistem membuat tanda terima titip (PDF) untuk dikirim ke supplier dan disimpan sebagai bukti.
6. Untuk mendinginkan barang, Kasir atau Admin mencatat pindah stok dari Rak Umum ke Kulkas. Total stok tetap, dan harga jual akhir mengikuti showcase baru (+Rp500).

### 9.3 Transaksi penjualan
1. Kasir login dengan akunnya sendiri.
2. Kasir mencari barang. Jika barang ada di lebih dari satu showcase, kasir memilih showcase asal barang yang dibawa pembeli (misalnya Rak Umum atau Kulkas). Sistem menghitung total.
3. Kasir menekan **Bayar**; sistem mengecek stok, lalu layar kasir menampilkan nominal total. Kasir menyebutkan nominal ke pembeli.
4. Pembeli scan QRIS cetak GoPay Merchant di meja kasir, mengetik nominal yang tepat, lalu membayar.
5. Kasir memeriksa pembayaran masuk (nominal dan waktu sesuai). Di layar pembayaran tersedia 2 pilihan tombol:
   - **Nominal Pas**: langsung mengonfirmasi pembayaran diterima.
   - **Nominal Kelebihan**: kasir mengisi form nominal uang masuk; sistem otomatis menghitung selisih (`nominal_masuk − total_belanja`) dan mencatatnya sebagai **request kelebihan bayar** ke Admin untuk ditransfer balik (bukan refund).
   Jika pembeli membayar kurang, kasir menambahkan pembayaran kedua untuk sisanya sebelum konfirmasi.
6. Sistem menyimpan transaksi sebagai LUNAS dengan nomor transaksi baru dan waktu bayar akurat, mengurangi stok di showcase yang dipilih, dan menampilkan struk (tanpa nomor referensi). Transaksi LUNAS bersifat final dan tidak dapat direfund.
7. Jika kasir membatalkan, keluar dari POS, atau pindah menu sebelum konfirmasi, transaksi direset dan tidak disimpan. Pembatalan setelah Bayar meminta alasan dan tercatat di audit log.
8. Jika laptop mati atau browser tertutup sebelum struk tampil, kasir memeriksa riwayat setelah login. Jika transaksi belum tersimpan, kasir membuatnya ulang dan memberi catatan (jika selisih waktunya melampaui toleransi auto-match CSV, Admin mencocokkannya secara manual saat rekonsiliasi).
9. Setiap hari (atau menjelang pencairan), Admin mengimpor CSV GoPay Merchant dan merekonsiliasi transaksi berdasarkan waktu dan nominal.

### 9.4 Pencairan Jumat
1. **Jumat 00.05**: sistem membuat draf `PCR-YYYYMMDD` untuk periode yang baru berakhir (menghitung total terjual per produk, potongan komisi 15%, hak bersih 85% supplier, dan biaya dingin).
2. **Jumat pagi**: Admin menyelesaikan impor CSV dan rekonsiliasi semua tanggal dalam periode, lalu draf dihitung ulang.
3. Admin meninjau draf, menambah penyesuaian bila perlu, lalu mengajukan.
4. **Dosen Pengawas** meninjau LAP-03 dan menyetujui atau menolak dengan catatan, bisa dari HP. Jika ditolak, draf kembali ke Admin. Jika Dosen berhalangan, pembayaran bergeser ke hari kerja berikutnya; Admin tidak menggantikan persetujuan Dosen.
5. Admin mentransfer dana dari saldo **GoPay pengelola** ke rekening bank atau e-wallet masing-masing supplier, mengunggah bukti transfer, dan mencatat biaya transfer (jika ada).
6. Admin mengirim slip (LAP-04) ke setiap supplier. Setelah portal aktif, supplier dapat mengunduhnya sendiri.

### 9.5 Refund — *Dihapus di v2.0*
> Alur refund dihapus karena barang yang sudah dibeli dan uang yang sudah masuk tidak dapat dikembalikan. Pengembalian akibat pembeli salah transfer berlebih ditangani melalui request kelebihan bayar (`9.3` langkah 5 & `FR-POS-08`).

### 9.6 Rekonsiliasi harian
1. Admin mengekspor riwayat transaksi CSV dari **GoPay Merchant** dan mengunggahnya ke sistem (bisa harian atau beberapa hari sekaligus).
2. Sistem menjalankan **pencocokan otomatis** antara transaksi POS dan mutasi CSV berdasarkan **waktu transaksi (±10 menit) dan nominal**.
3. Setiap transaksi/mutasi berstatus COCOK, TRANSAKSI_TANPA_MUTASI, atau MUTASI_TANPA_TRANSAKSI. Jika beberapa transaksi dan mutasi bernominal sama masuk toleransi waktu yang sama, sistem memasangkannya berurutan waktu bila jumlahnya sama; bila jumlahnya berbeda, sistem menandai kelompok itu agar Admin mencocokkan secara manual.
4. **Transaksi tanpa mutasi** ditahan dari pencairan selama diperiksa. Jika terbukti tanpa dana, Admin mengusulkan TANPA_DANA dan Dosen menyetujuinya, paling lambat Jumat berikutnya.
5. **Mutasi tanpa transaksi** dicatat sebagai dana belum teridentifikasi. Admin memeriksa log pembatalan pada nominal dan waktu yang sama; jika cocok, dana diberi catatan yang merujuk log tersebut (FR-REK-08).

---

## 10. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan | Hak akses diperiksa di sisi server untuk setiap permintaan; password dan PIN disimpan dengan hash (bcrypt/argon2); HTTPS wajib. |
| NFR-02 | Privasi | Data pribadi (NIM, NIP, rekening) hanya tampil untuk role berwenang dan nomor rekening disamarkan di tampilan umum, sejalan dengan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Rincian komisi dan margin pengelola hanya terlihat oleh role yang berwenang. |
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
| Pembeli menunjukkan screenshot pembayaran palsu | Uang tidak masuk tetapi transaksi LUNAS | Kasir memeriksa bukti bayar (nominal & jam/menit) di HP pembeli atau aplikasi GoPay Merchant sebelum klik konfirmasi; rekonsiliasi harian lewat impor CSV; transaksi yang belum cocok ditahan dari pencairan. Kerugian ditanggung pengelola (FR-REK-07). |
| Pembeli salah mengetik nominal (misalnya transfer lebih atau kurang) | Kurang/lebih bayar | Kasir menyebutkan nominal dan memeriksa nominal yang masuk; tersedia 2 tombol di layar bayar: Nominal Pas vs Nominal Kelebihan (otomatis menghitung selisih sebagai request kelebihan bayar ke Admin), serta pembayaran kedua untuk kurang bayar (FR-POS-08). |
| Kasir salah memilih showcase asal barang | Harga dan stok per showcase keliru; saat showcase berbayar aktif, biaya showcase masuk ke pemilik yang salah | Pemilihan showcase wajib saat produk ada di lebih dari satu showcase; nama showcase dan label "(dingin)" di layar dan struk; stok opname; barcode per penempatan jika scanner tersedia. Barang identik dari dua showcase non-kulkas tidak bisa dibedakan dari layar (13.8). |
| Dua pembeli membayar nominal sama pada waktu berdekatan | Pencocokan otomatis CSV keliru memasangkan | Pasangan antar-transaksi bernominal sama tidak mengubah angka keuangan, jadi kelompok yang jumlah pembayaran dan mutasinya sama dipasangkan berurutan waktu. Jika jumlahnya berbeda dalam toleransi waktu (`±10 menit`), sistem **tidak auto-match** dan menandai kelompok itu untuk pencocokan manual oleh Admin (FR-REK-03). |
| Settlement QRIS dari acquirer masuk H+1 | Dana transaksi Kamis belum masuk saat transfer Jumat | Transfer dilakukan setelah settlement masuk (siang/sore Jumat), atau cutoff dimajukan ke Rabu lewat pengaturan. |
| Kasir membatalkan atau keluar dari POS setelah pembeli membayar | Pembayaran masuk tetapi transaksi tidak tersimpan | Satu transaksi berjalan per kasir; konfirmasi dan alasan wajib sebelum membatalkan setelah Bayar; pembatalan tercatat di audit log; dana terlihat sebagai MUTASI_TANPA_TRANSAKSI saat impor CSV rekonsiliasi dan dicocokkan dengan log pembatalan (FR-REK-08). |
| Laptop mati atau browser tertutup setelah pembeli membayar | Transaksi mungkin belum tersimpan | Kasir mencatat waktu bayar, nominal, dan barang sebelum pembeli pergi. Setelah login lagi, kasir memeriksa riwayat; jika transaksi belum ada, kasir membuatnya ulang dengan catatan. Bila selisih waktunya melampaui toleransi auto-match CSV, Admin mencocokkannya secara manual saat rekonsiliasi. |
| Satu akun kasir dipakai bergantian | Selisih tidak bisa ditelusuri ke orangnya | Setiap kasir wajib memakai akunnya sendiri (FR-POS-01); kunci layar PIN (FR-AUTH-05). |
| Kasir mahasiswa berganti setiap semester | Akun lama masih aktif | Masa aktif akun kasir dan nonaktif otomatis. |
| Jumat libur nasional | Pencairan terlambat | Tanggal bayar bergeser ke hari kerja berikutnya (FR-PCR-08). |
| Konflik kepentingan (dosen penyetuju juga supplier) | Persetujuan tidak independen | Peringatan konflik dan catatan wajib yang tercatat di audit log dan LAP-03 (4.3). |
| Dosen Pengawas (satu orang) berhalangan | Pencairan tertahan | Persetujuan bisa dari HP; jika tetap tidak bisa, pembayaran bergeser ke hari kerja berikutnya. Admin tidak menggantikan Dosen. |
| (Ditunda) Tagihan mode TAGIH tidak dibayar supplier | Pemilik showcase dirugikan | Status TERLAMBAT; admin dapat memindahkan penempatan ke mode POTONG (FR-TGH-04). |
| Admin mengubah rekening penerima untuk mengalihkan dana | Pencairan salah tujuan | Rekening yang berubah ditandai di LAP-03, dikunci saat disetujui, dan perbaikannya perlu persetujuan Dosen (FR-PCR-12). |
| Tanpa printer, tanda terima titip tidak ditandatangani di tempat | Bukti penitipan lemah | PDF dikirim ke supplier dan disimpan di sistem sebagai bukti sementara. |
| Biaya transfer melebihi komisi untuk pencairan kecil | Margin pengelola tergerus | Biaya tercatat di LAP-02; batas minimum dan metode transfer diputuskan saat mekanisme pencairan dibahas (13.3). |
| (Ditunda) Rekening organisasi pemilik showcase berganti atau penanggung jawab pindah | Pencairan salah tujuan | Perubahan rekening tercatat di audit log; akun penanggung jawab bisa lebih dari satu dan dikelola Admin. |

---

## 12. Prioritas Fitur MVP

### 12.1 Wajib, sesuai urutan pengerjaan
| No. | Fitur | Kebutuhan |
|--:|---|---|
| 1 | Login dan akun | FR-AUTH-01 sampai 04 |
| 2 | Master data, showcase, dan perhitungan harga jual/komisi otomatis | FR-MD-01, 02, FR-MD-04 sampai 07, FR-MD-09, 10 |
| 3 | Pengaturan | FR-SET-01 sampai 05 |
| 4 | Stok per showcase, termasuk pindah stok dan opname | FR-STK-01 sampai 06, FR-STK-08 |
| 5 | POS, QRIS (tanpa 6 digit referensi), struk, pembatalan, kurang/lebih bayar (2 pilihan tombol), rekap kasir | FR-POS-01 sampai 08, FR-KSR-01 |
| 6 | Rekonsiliasi QRIS (termasuk **impor CSV & pencocokan otomatis berbasis waktu**) | FR-REK-01 sampai 08 |
| 7 | Pencairan Jumat dari GoPay dengan persetujuan Dosen | FR-PCR-01 sampai 07, FR-PCR-12, 13 |
| 8 | Laporan PDF dan CSV | FR-LAP-01 sampai 04; LAP-01 sampai 04, LAP-08 |
| 9 | Audit log | FR-AUD-01 |

FR-SET-06 menjadi wajib jika merchant mengenakan MDR.

### 12.2 Opsional, sesuai urutan prioritas
| No. | Fitur | Kebutuhan |
|--:|---|---|
| 1 | Portal Supplier | Akun portal |
| 2 | Laporan stok dan log aktivitas | LAP-07, LAP-09, FR-AUD-02 |
| 3 | Label, scan barcode, dan cetak struk, jika perangkat tersedia | FR-MD-08, FR-POS-11 |
| 4 | Jumat libur dan biaya MDR | FR-PCR-08, FR-SET-06 |
| 5 | Kunci layar PIN dan peringatan stok | FR-AUTH-05, FR-STK-07 |
| 6 | Sisanya | Notifikasi, dashboard, ekspor transfer massal, struk digital, layar pembeli, 2FA, batas minimum pencairan, komisi per kategori |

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
4. Apakah komisi 15% berlaku untuk semua produk, atau perlu persentase berbeda per kategori (FR-SET-07)?

### 13.2 QRIS dan pembayaran
1. **(penting)** Apakah file ekspor CSV dari GoPay Merchant mencantumkan nominal bruto (dibayar pembeli) atau nominal netto setelah MDR? (Contoh file CSV asli perlu dilampirkan sebelum implementasi pemetaan default).
2. Apakah penyedia QRIS (GoPay Merchant) mengenakan MDR, dan apakah tetap ditanggung pengelola dari komisi 15%?
3. **(penting)** Kapan dana QRIS masuk ke saldo GoPay pengelola (settlement), termasuk transaksi Kamis malam dan akhir pekan?
4. Jika dana belum teridentifikasi ternyata cocok dengan transaksi yang dibatalkan (pembeli sudah membayar tetapi barang sudah dibawa), bagaimana penyelesaiannya: hak supplier dibayar lewat penyesuaian manual (FR-PCR-03) dan sisanya menjadi pendapatan pengelola, atau dana dikembalikan ke pembeli bila diklaim?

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
3. Apakah kesepakatan harga jual dasar dibuat tertulis, dan seberapa sering harganya berubah?
4. Apakah supplier eksternal boleh ikut, dan apakah semua supplier wajib punya rekening?
5. Apakah tanda terima titip dalam bentuk PDF cukup sebagai bukti selama belum ada printer?

### 13.8 Kulkas dan showcase berbayar
1. Apakah biaya dingin Rp500 berlaku untuk semua barang di kulkas, dan berapa kulkas yang akan dipakai?
2. **(penting)** Apakah biaya showcase dihitung per barang terjual atau per barang yang ditaruh?
3. Siapa saja calon pemilik lemari, dan siapa penanggung jawab jika pemiliknya organisasi?
4. Berapa tarif biaya showcase, dan apakah ada batas maksimumnya (misalnya ≤ 10% dari harga jual dasar)?
5. Apakah memakai mode POTONG saja, atau supplier boleh memilih POTONG atau TAGIH? (Saran: POTONG saja.)
6. Apakah lemari non-kulkas juga boleh membebankan biaya tambahan ke pembeli?
7. Jika TAGIH dipakai, bolehkah tunggakan dipotong otomatis dari pencairan supplier berikutnya, dengan persetujuan supplier?
8. **(penting)** Barang yang sama dari dua showcase non-kulkas (misalnya Rak Umum dan Lemari X) identik secara fisik, sehingga kasir tidak bisa tahu asalnya dari layar. Pilihan: (a) stiker harga/barcode per penempatan di setiap barang, (b) satu produk hanya boleh berada di satu showcase non-kulkas, atau (c) biaya showcase dihitung per barang yang ditaruh (pertanyaan 2), sehingga asal barang tidak memengaruhi pembagian uang. Di MVP dampaknya hanya selisih stok per showcase.

---

## Lampiran A: Ketertelusuran Kebutuhan

| Permintaan | Kebutuhan terkait | Laporan |
|---|---|---|
| Komisi 15% dipotong dari supplier (supplier tentukan harga jual dasar) | FR-MD-02, FR-SET-01, rumus 5.2 | LAP-02, LAP-04 |
| Kulkas milik fakultas, barang dingin +Rp500 ditanggung pembeli | FR-MD-04, FR-MD-05, FR-MD-10, FR-STK-04, FR-SET-02, FR-POS-02, FR-POS-03 | LAP-02, LAP-07 |
| (Ditunda) Showcase milik fakultas juga didaftarkan | FR-MD-03, `showcase_owners` | LAP-05 |
| (Ditunda) Civitas menaruh lemari showcase | FR-MD-03, FR-MD-04, FR-MD-05 | LAP-05, LAP-07 |
| (Ditunda) Biaya untuk tiap barang di showcase (per unit terjual) | FR-MD-05, FR-MD-07, rumus 5.5 | LAP-04, LAP-05 |
| (Ditunda) Biaya ditagih langsung atau dipotong ke supplier | Mode POTONG/TAGIH (FR-MD-05), FR-TGH-01 sampai 04 | LAP-04, LAP-06 |
| Pembayaran hanya QRIS statis (GoPay Merchant) & rekonsiliasi CSV berbasis waktu | FR-POS-04, FR-POS-05, FR-POS-08, FR-REK-01 sampai 08 | LAP-08 |
| Pencairan setiap Jumat dari GoPay beserta laporannya | FR-PCR-01 sampai 13 | LAP-03, LAP-04 |
| Role kasir (mahasiswa) dan dosen | Bagian 4, FR-AUTH-02 sampai 03 | - |
| (Ditunda) Potongan dibayar ke pemilik showcase sesuai supplier & showcase | Penempatan (FR-MD-05), snapshot `transaction_items`, FR-PCR-02 | LAP-05 |
| Laporan PDF atau CSV | FR-LAP-01 sampai 04, bagian 7 | LAP-01 sampai LAP-09 |
