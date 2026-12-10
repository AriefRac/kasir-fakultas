# Layout tanpa navbar + responsif HP/tablet

Tanggal: 2026-12-10 · Status: menunggu persetujuan

## Kenapa
Layar terasa dobel: judul halaman muncul di navbar dan di konten (36 halaman), dan ada tiga
kotak cari yang mirip (navbar = no. transaksi, konten = data halaman, sidebar = menu). Kasir
memakai tablet; Admin dan Dosen kadang mengecek dari HP, jadi HP harus nyaman dipakai.

## Tujuan
- Satu informasi tampil di satu tempat: judul hanya di konten, pencarian hanya di halaman.
- Desktop: tanpa navbar sama sekali; konten dapat ruang vertikal penuh.
- HP: navigasi pakai menu bawah (bottom nav), tabel tetap terbaca.
- Tablet: kasir mendapat ruang maksimal untuk daftar barang dan keranjang.

## Bukan tujuan
- Tidak mengganti desain warna/tipografi, tidak mengubah logika bisnis atau route.
- Tidak membuat kartu HP untuk semua 18 tabel.

## Anti-tujuan (gagal walau "jalan")
- Menu bawah menutupi tombol penting (mis. tombol Bayar di kasir, tombol simpan form).
- Ada halaman yang di HP tidak punya jalan ke menu lain atau ke Keluar.
- Judul atau search tetap muncul dua kali di salah satu ukuran layar.

## Pendekatan yang dipertimbangkan
Header HP/tablet:
- A. Tablet sidebar ikon, HP bar tipis ☰ + logo. Sederhana, tapi navigasi tetap di laci.
- **B. Menu bawah di HP (dipilih).** Menu utama sekali ketuk; menu lain lewat "Lainnya".
- C. Tombol ☰ melayang. Hemat ruang, tapi menutupi isi dan kurang rapi.

Tabel di HP:
- A. Kartu khusus tiap halaman: paling enak dibaca, kerja 2× di 18 halaman.
- B. CSS otomatis "Label: nilai": cepat, tapi generik dan tabel lebar jadi kartu panjang.
- **C. Campuran (dipilih).** Kartu hanya untuk halaman yang dicek dari HP; tabel admin berat
  tetap digeser ke samping dengan kolom pertama dikunci.

## Desain

### Breakpoint
| Lebar | Navigasi | Header |
|---|---|---|
| ≥ lg (1024) | sidebar penuh/ikon (perilaku sekarang) | tidak ada |
| md–lg (768–1023, tablet) | sidebar ikon 76px selalu tampil | tidak ada |
| < md (HP) | menu bawah + laci "Lainnya" | tidak ada |

### Yang dihapus dari layout (`components/layouts/app.blade.php`)
- Seluruh `<header>` topbar: judul, search no. transaksi, tombol bantuan (isinya hanya "Esc"),
  lonceng, chip profil, tombol ☰.
- `<title>` tab browser tetap memakai `$title`.

### Profil pindah ke bawah sidebar (`partials/sidebar.blade.php`)
- Blok paling bawah: avatar inisial, nama, peran; klik membuka menu Ganti password + Keluar
  (pakai `navGuard` seperti sekarang). Mode ikon: hanya avatar.
- Lonceng Dosen tidak perlu lagi: menu Persetujuan sudah punya badge jumlah menunggu.

### Menu bawah HP (komponen baru `partials/bottom-nav.blade.php`)
Isi per peran, 4 item + "Lainnya" (membuka laci sidebar yang sudah ada, termasuk profil):
- Admin: Dashboard · Transaksi · Stok · Pencairan · Lainnya
- Dosen: Persetujuan (badge) · Dashboard · Transaksi · Stok · Lainnya
- Kasir: Kasir · Riwayat · Stok · Laporan · Lainnya

Didefinisikan di `config/navigation.php` (kunci `mobile` per peran) agar satu sumber.
Konten mendapat `padding-bottom` setinggi menu + `env(safe-area-inset-bottom)` supaya tidak
tertutup. Di halaman kasir (`bleed`) di HP, bar Bayar/keranjang harus berada di atas menu bawah.

### Tabel
- Komponen `x-table`: di < md kolom pertama `sticky left-0` dengan latar putih dan bayangan
  tipis saat digeser. Berlaku otomatis untuk semua tabel.
- Kartu HP (tabel disembunyikan `max-md:hidden`, daftar kartu `md:hidden`) untuk halaman yang
  dicek Admin/Dosen dari HP: `transactions/index`, `stock/index`, `payouts/index`,
  `cashier-recap`. Kartu: info utama besar di kiri (no. transaksi / nama barang), angka utama
  di kanan, status sebagai badge, 1–2 baris info sekunder; seluruh kartu bisa diketuk bila
  baris tabel punya tautan.
- Tabel lebar lain (rekonsiliasi 15 kolom, audit, mutasi stok, dll.) tetap scroll horizontal.

### Pencarian
- Halaman yang sudah punya search tetap. Search no. transaksi hanya di halaman Transaksi.
- Tidak menambah search baru di halaman lain dalam pekerjaan ini.

## Diserahkan ke pembangun
- Detail visual kartu dan menu bawah mengikuti token yang ada (`design.md`, `app.css`).
- Ikon menu bawah memakai ikon yang sudah dipakai di `navigation.php`.
- Menyembunyikan kolom sekunder di tabel lebar: opsional, hanya bila jelas membantu.

## Verifikasi
- Test fitur yang ada tetap lolos; tambah test bahwa layout tidak lagi merender topbar dan
  menu bawah berisi item sesuai peran.
- Cek manual di browser pada 375px (HP), 768px (tablet), 1280px (desktop) untuk Admin, Dosen,
  Kasir: tidak ada judul/search dobel, menu bawah tidak menutupi tombol, kasir di tablet utuh.
