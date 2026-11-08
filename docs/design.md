# Design System: Inkubasi FST (tema B)

Acuan visual untuk membangun antarmuka Inkubasi FST (aplikasi kasir titip jual fakultas). Dokumen ini adalah versi teks dari artboard **Panduan desain** di kanvas desain. Jika keduanya berbeda, yang berlaku adalah dokumen dengan tanggal terbaru, dan perbedaannya perlu dicatat.

| | |
|---|---|
| **Versi** | 1.3 (tema B) |
| **Tanggal** | 8 November 2026 |
| **PRD acuan** | `docs/PRD.md` v1.9 |
| **Stack** | Laravel monolit (Blade), MySQL, DomPDF untuk PDF; Tailwind CSS lewat Vite, Alpine.js, ikon Lucide (PRD bagian 10) |
| **Peta layar** | `docs/design-map.md` (SCR-ID ↔ FR ↔ artboard) |
| **File desain** | [Kanvas desain](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs). Artboard "Panduan desain" berisi contoh visual dokumen ini |
| **Perangkat target** | Laptop, lebar desain 1440px (minimal layak 1280px). Belum ada desain mobile |

## 1. Prinsip

1. **Tiga lapis.** Latar halaman berwarna hangat, isi halaman ada di kartu putih, dan navigasi ada di sidebar plum gelap.
2. **Warna punya tugas tetap.** Ungu untuk aksi, teal untuk data dan uang, dan hijau/kuning/merah/biru hanya untuk status atau label dingin.
3. **Tidak mengandalkan warna saja.** Status selalu ditulis dengan teks, dan jika perlu ditambah ikon.
4. **Flat.** Tanpa gradient, tanpa bayangan tebal, tanpa garis tebal di sisi kiri kartu.
5. **Kasir dulu.** Kontrol kasir berukuran besar (44–60px), angka besar, dan setiap layar hanya punya satu aksi utama.

## 2. Token warna

Salin blok ini apa adanya ke CSS global. Jangan menulis kode hex langsung di komponen.

```css
:root {
  /* permukaan */
  --bg-page: #F7F6F3;        /* latar halaman, header tabel, baris info */
  --bg-surface: #FFFFFF;     /* kartu, tabel, panel, modal, input */
  --line: #E6E2DA;           /* garis kartu, pemisah baris, tombol nonaktif */

  /* sidebar */
  --sidebar-bg: #2A1E47;
  --sidebar-line: #4A3D6B;
  --sidebar-text: #C9C0DD;   /* item menu tidak aktif, ikon tombol */
  --sidebar-label: #9F95B8;  /* judul grup menu */
  --sidebar-muted: #B3A9C9;  /* "Panel admin", nama peran */
  --sidebar-active-bg: #FFFFFF;
  --sidebar-active-text: #2A1E47;

  /* aksen */
  --primary: #5B2BC4;        /* tombol utama, link, fokus */
  --primary-hover: #4A20A6;
  --primary-soft: #F3EEFE;   /* item terpilih di konten, tombol ungu muda */
  --primary-line: #DDD1FA;   /* garis kotak info dan tombol ungu muda */
  --teal: #0F766E;           /* grafik, progres pencairan, ikon uang, peran Dosen */
  --teal-soft: #E1F3F1;

  /* teks & netral */
  --text: #1D1828;
  --text-2: #4A4458;
  --text-3: #686277;         /* keterangan, minimal 13px */
  --line-input: #8F889C;     /* garis input & tombol sekunder, jangan untuk teks */
  --line-chip: #CBC6D4;
  --neutral-soft: #F1F0F4;   /* placeholder foto, chip nonaktif */

  /* status (khusus status) */
  --success: #12784A;  --success-soft: #E7F6EE;
  --warning: #8A5300;  --warning-soft: #FFF3D6;  --warning-line: #F2D49A;
  --danger:  #B3261E;  --danger-soft:  #FDECEA;  --danger-line:  #E8B4AF;  --danger-tint: #FEF5F4;
  --cold:    #0B5CAD;  --cold-soft:    #E8F1FB;  /* label "Dingin" */
}
```

### Kontras yang sudah dicek (WCAG 2.1 AA)

| Pasangan | Rasio | Syarat |
|---|--:|---|
| `--text` di putih | 17,3:1 | teks |
| `--text-2` di putih / di `--bg-page` | 9,3 / 8,6:1 | teks |
| `--text-3` di putih | 5,8:1 | teks ≥ 13px |
| `--primary` di putih, putih di `--primary` | 8,1:1 | teks & tombol |
| `--teal` di putih | 5,5:1 | teks, grafik |
| `--teal` di `--teal-soft` | 4,8:1 | chip, ikon |
| `--sidebar-text` di `--sidebar-bg` | 8,8:1 | teks menu |
| `--sidebar-label` di `--sidebar-bg` | 5,4:1 | teks 12px bold |
| `--sidebar-muted` di `--sidebar-bg` | 6,9:1 | teks 13px |
| `--sidebar-active-text` di putih | 15,3:1 | menu aktif |
| `--line-input` di putih | 3,4:1 | komponen (≥ 3:1), **bukan teks** |
| Status: hijau / kuning / merah / biru di latar mudanya | 4,9 / 5,7 / 5,7 / 5,9:1 | chip |

Pasangan yang **tidak boleh** dipakai: ungu di atas sidebar (1,9:1), teks putih di `--teal-soft`, dan `--line-input` untuk teks.

## 3. Huruf

```html
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Unbounded:wght@800&display=swap">
```

```css
body { font-family: 'Plus Jakarta Sans', system-ui, 'Segoe UI', sans-serif; font-variant-numeric: tabular-nums; color: var(--text); background: var(--bg-page); }
.wordmark { font-family: 'Unbounded', 'Plus Jakarta Sans', sans-serif; font-weight: 800; letter-spacing: 0.01em; text-transform: uppercase; }
```

| Peran | Ukuran / tebal | Contoh |
|---|---|---|
| Nominal di modal pembayaran | 64 / 800 | Rp16.600 |
| Judul status besar | 36 / 800 | Pembayaran diterima |
| Total keranjang | 36 / 800 | Rp16.600 |
| Judul halaman (H1) | 30 / 800, letter-spacing −0.01em | Ringkasan hari ini |
| Angka KPI | 28 / 800 | Rp320.300 |
| Judul kartu (H2) | 18–20 / 800 | Rincian harga jual |
| Teks isi, input | 16 / 400 | |
| Label, item menu, tombol | 15 / 600–700 | Username atau email |
| Keterangan, chip, header tabel | 13 / 400–700 | **minimum untuk semua teks** |
| Judul grup menu | 12 / 700 kapital, letter-spacing 0.04em | MASTER DATA |

**Wordmark Inkubasi FST** memakai Unbounded 800 dan selalu tanpa ikon logo:

- di sidebar: 18px, warna putih;
- di halaman login: 28px, warna `--sidebar-bg`.

Unbounded tidak dipakai untuk teks lain.

### Format angka dan teks

- Rupiah: `Rp16.600`. Tanpa spasi setelah "Rp", titik sebagai pemisah ribuan, tanpa desimal.
- Waktu: `10.26 WIB`; tanggal: `28 Okt 2026`.
- Hitung mundur: `14:21` (menit:detik).
- Nomor transaksi: `TRX-20261028-0042`; pencairan: `PCR-20261030`.
- Data sensitif disamarkan di daftar: `BSI ····4821`. Nomor lengkap hanya tampil di halaman detail.
- Bahasa Indonesia baku tapi santai. Kalimat dimulai huruf kapital, dan judul tidak memakai huruf kapital di setiap kata ("Tambah produk", bukan "Tambah Produk").

## 4. Layout

| Bagian | Nilai |
|---|---|
| Sidebar | Lebar 264px; versi kecil 76px (hanya ikon); padding 20px 16px |
| Area konten | `flex: 1`, padding 32px 40px 48px, jarak antar-blok 24px |
| Grid kartu | `repeat(auto-fit, minmax(min(220px, 100%), 1fr))` untuk KPI, `minmax(420px, 1fr)` untuk kartu besar, gap 16px |
| Form | Kolom utama `flex: 999 1 560px` dan kolom samping `flex: 1 1 300px` (ringkasan harga, aksi bahaya) |
| Layar kasir | Sidebar, lalu grid produk (`minmax(176px, 1fr)`, gap 16px), lalu panel keranjang 400px (putih, garis kiri) |
| Radius | 6 chip/label · 10 kontrol · 12 kartu kecil · 14 kartu/tabel · 16 panel/modal · 20 kartu login · 999 pil |
| Jarak | Kelipatan 4: 4, 8, 12, 16, 24, 32, 40 |

### Sidebar

- Latar `--sidebar-bg`. Bagian atasnya berisi wordmark dan teks "Panel admin" atau "Panel kasir", plus tombol kecilkan (40×40, garis `--sidebar-line`).
- Item menu: tinggi 44px, radius 10, ikon 20px, teks 15/600 `--sidebar-text`.
- Item aktif: latar putih, teks `--sidebar-active-text` 15/700, `aria-current="page"`.
- Judul grup memakai gaya grup menu 12/700 kapital, warna `--sidebar-label`.
- Profil ada di bawah (tombol 52px, avatar 40px ungu dengan inisial putih). Menu profil berupa popup putih yang berisi "Keluar" berwarna merah.
- Fokus keyboard: ring putih untuk elemen di atas sidebar, ring ungu untuk elemen di popup putih.
- Menu admin: Dashboard · Operasional (Transaksi, Rekap kasir, Stok, Rekonsiliasi QRIS) · Keuangan (Pencairan Jumat, Refund) · Master data (Produk & penempatan, Supplier, Showcase) · Sistem (Pengguna, Laporan, Audit log, Pengaturan).
- Menu kasir: Kasir, Riwayat transaksi, Stok.

## 5. Komponen

### Tombol

| Varian | Gaya | Pakai untuk |
|---|---|---|
| Utama | latar `--primary`, teks putih, tanpa garis | satu per layar: Simpan, Bayar, Pembayaran diterima |
| Sekunder | putih, garis 1px `--line-input`, teks `--text` | Batal, Kembali, Unduh |
| Ungu muda | `--primary-soft`, garis `--primary-line`, teks `--primary` | aksi tambahan di kartu (Periksa, Tambah penyesuaian) |
| Bahaya | putih, garis dan teks `--danger` | Tetap keluar, Nonaktifkan (sebelum konfirmasi) |
| Bahaya tegas | latar `--danger`, teks putih | tombol aksi di modal bahaya |
| Teks | transparan, teks `--primary` | Ubah, Cetak label di tabel |
| Nonaktif | latar `--line`, teks `--text-3`, `cursor: not-allowed` | selalu disertai alasan tertulis di dekatnya (`aria-describedby`) |

Tinggi tombol: 40 (aksi tabel, tombol ikon) · 44 (menu, kontrol kasir) · 48 (standar) · 52 (form utama) · 56–60 (aksi kasir: Bayar, Transaksi baru). Radius 10–12, teks 15–17/700, dan ikon 18px di kiri teks.

### Input

- Label 15/600 selalu di atas input dan tersambung lewat `for` / `id`. Placeholder tidak menggantikan label.
- Input, select, dan textarea: tinggi 48px, padding 0 14px, teks 16px, garis `--line-input`, radius 10, latar putih.
- Fokus: `outline: 2px solid var(--primary); outline-offset: 1px`.
- Error: garis 2px `--danger`, lalu pesan 13/600 merah di bawah input yang dihubungkan dengan `aria-describedby`.
- Input rupiah: prefiks "Rp" di dalam kotak, `inputmode="numeric"`, nilai bold.
- Pilihan bergaya kartu (radio/checkbox), misalnya pilih showcase dan pemisah CSV: `label` minimal 64px, garis `--line-chip`. Saat terpilih: garis 1px `--primary` + `box-shadow: inset 0 0 0 1px var(--primary)`, latar `--primary-soft`.

### Chip dan label

| Jenis | Gaya |
|---|---|
| Status | tinggi 28px, radius 999, 13/700, latar muda + teks gelap dari keluarga status yang sama, boleh diberi titik atau ikon 12–14px |
| Peran | tinggi 28px, radius 6, ikon + teks. Admin: putih di `--primary` · Dosen: `--teal` di `--teal-soft` · Kasir: `--primary` di `--primary-soft` · Portal: `--text-2` di `--neutral-soft` |
| Dingin | tinggi 24px, radius 6, ikon salju + "Dingin", `--cold` di `--cold-soft`. Hanya untuk barang dari showcase Kulkas |
| Filter (kasir/daftar) | tinggi 44px, radius 999. Tidak aktif: putih dengan garis `--line-chip`; aktif: latar `--primary`, teks putih, `aria-pressed="true"` |

### Pemetaan status

| Keluarga | Status di sistem |
|---|---|
| Hijau (berhasil) | LUNAS, Aktif, Dijual, COCOK, pencairan Selesai, refund Selesai |
| Kuning (perlu perhatian) | Perlu dicek, Diajukan / menunggu persetujuan Dosen, rekening berubah |
| Merah (masalah) | TRANSAKSI_TANPA_MUTASI, MUTASI_TANPA_TRANSAKSI, TANPA_DANA, selisih opname, ditolak |
| Abu (selesai tanpa efek) | Nonaktif, Tidak dijual, Draf |

Teal **tidak boleh** dipakai untuk chip status. Hijau dan teal hampir sama terangnya (1,01:1), jadi yang membedakan keduanya hanya ikon centang dan teks.

### Kartu, tabel, dan kotak info

- **Kartu:** latar putih, garis 1px `--line`, radius 14–16, padding 20–24. Judul kartu 18/800. Kartu tidak diberi bayangan; bayangan hanya untuk modal, popup, dan struk.
- **Kartu KPI:**
  - ikon 48×48 radius 12 (Omzet: `--primary` penuh dengan ikon putih; uang/markup: `--teal-soft` dengan ikon `--teal`; lainnya: `--primary-soft` atau `--neutral-soft`);
  - di sebelah ikon: label 14px `--text-2`, angka 28/800, keterangan 13px.
- **Tabel:**
  - dibungkus kartu putih radius 14 dengan `overflow-x: auto`;
  - header 13/700 `--text-2` di atas `--bg-page`, `th scope="col"`;
  - sel padding 12px 16px, pemisah 1px `--line`;
  - angka rata kanan dan bold untuk rupiah; aksi baris berupa tombol teks 40px.
- **Kotak info:** `--primary-soft` dengan garis `--primary-line` dan ikon kunci/info.
- **Kotak peringatan:** `--warning-soft` dengan garis `--warning-line`, teks `--warning`, dan ikon segitiga.
- **Kotak bahaya:** `--danger-tint` dengan garis `--danger-line`.

### Grafik dan progres

- Batang grafik: tinggi 10px, `--teal`, radius `0 4px 4px 0`, `aria-hidden="true"`. Nilainya selalu ditulis sebagai teks di sebelahnya.
- Tahap pencairan (Berjalan → Draf → Diajukan → Disetujui → Selesai):
  - tahap aktif: bulatan atau batang `--teal` dengan label teal 700;
  - tahap lain: `--line` dengan label `--text-3`;
  - bungkus dengan `ol aria-label="Tahap pencairan"`.

### Modal

- Overlay `rgba(29, 24, 40, 0.5)`, kotak putih radius 16, padding 24, `role="dialog" aria-modal="true" aria-labelledby`, tombol tutup 40–44px di pojok.
- Lebar: 440px untuk konfirmasi, 480px untuk pilih showcase, 560px untuk pembayaran.
- Empat jenis konfirmasi (lihat artboard Template modal):
  1. biasa;
  2. bahaya;
  3. bahaya + alasan wajib (batalkan transaksi setelah Bayar);
  4. peringatan (keluar dari kasir saat keranjang berisi).
- Tombol aksi di kanan, Batal/Kembali di kiri. Untuk aksi bahaya, fokus awal di tombol Batal.
- Pengecualian: modal pembayaran **tidak punya tombol tutup** dan tidak tertutup dengan Esc atau klik di luar. Satu-satunya jalan keluar adalah "Pembayaran diterima" atau "Batalkan transaksi" (alasan wajib, dicatat di audit log), sesuai FR-POS-06.

### Komponen kasir

- **Kartu produk:**
  - latar putih, garis `--line`, radius 14; foto 4:3 (placeholder `--neutral-soft`);
  - nama 16/700, nama showcase dengan ikon pin 14/700, stok 13px, harga 17/800, tombol + 32px;
  - jika produk punya lebih dari satu penempatan: satu kartu dengan badge "2 showcase", rentang harga "Rp4.600–5.100", dan ikon panah. Mengetuk kartu membuka dialog pilih showcase.
- **Dialog pilih showcase:**
  - satu tombol 72px per showcase berisi ikon, nama (dan label Dingin), stok, serta harga 19/800 di kanan;
  - petunjuk: "Barang dari kulkas biasanya masih terasa dingin.";
  - scan barcode penempatan melewati dialog ini.
- **Baris keranjang:**
  - nama 16/700 (+ label Dingin), lalu "Showcase · Rp5.100/pcs" di bawahnya, subtotal di kanan;
  - stepper qty: tombol 44×44 dalam bingkai `--line-chip`;
  - tombol hapus 44×44 berwarna merah muda.
- **Struk di layar:** lebar 320px, radius 4, teks 13px, pemisah putus-putus `--line-input`, item ditulis "Nama · Showcase (dingin)".

### Aturan transaksi berjalan (PRD 1.7–1.8)

- Sebelum lunas, transaksi belum punya nomor. Kepala keranjang menulis "Transaksi berjalan · disimpan setelah pembayaran diterima", dan modal pembayaran menulis "Nomor transaksi dibuat setelah pembayaran diterima". Nomor TRX baru muncul di layar lunas dan struk.
- Satu kasir hanya punya satu transaksi berjalan. Tidak ada status menunggu, dibatalkan, atau kedaluwarsa di riwayat; riwayat hanya berisi Lunas, Direfund sebagian, Direfund, dan Tanpa dana.
- Sebelum Bayar:
  - "Kosongkan" langsung mereset keranjang;
  - pindah menu atau keluar akun saat keranjang berisi membuka modal peringatan "Keluar dari kasir?" (tanpa alasan).
- Setelah Bayar: layar pembayaran menutupi sidebar, jadi menu tidak bisa diklik. Batalkan wajib dengan alasan.
- Pemulihan setelah laptop mati: riwayat bisa dicari dengan no. referensi, disertai petunjuk untuk mengulang transaksi dengan no. referensi yang sama jika belum tersimpan.

### Implementasi: Blade + Tailwind + Alpine + Lucide

Keputusan teknis ada di PRD 1.9 bagian 10. Ringkasnya: Blade untuk markup, Tailwind untuk gaya, Alpine untuk interaksi kecil di browser (terutama kasir), dan Lucide untuk ikon. Tidak memakai React/Inertia atau pustaka komponen.

**1. Token ke Tailwind.** Laravel versi baru memasang Tailwind v4 lewat `@tailwindcss/vite`, tapi cek dulu versi `tailwindcss` di `package.json` proyekmu. Di v4, token didefinisikan di CSS dengan `@theme`. Blok ini menggantikan blok `:root` di bagian 2, karena Tailwind otomatis membuat variabel CSS `--color-*` dari tema.

```css
/* resources/css/app.css */
@import "tailwindcss";

@theme {
  --color-*: initial;            /* matikan palet bawaan Tailwind (PRD bagian 10) */
  --color-white: #FFFFFF;

  /* permukaan */
  --color-page: #F7F6F3;
  --color-surface: #FFFFFF;
  --color-line: #E6E2DA;

  /* sidebar */
  --color-sidebar: #2A1E47;
  --color-sidebar-line: #4A3D6B;
  --color-sidebar-text: #C9C0DD;
  --color-sidebar-label: #9F95B8;
  --color-sidebar-muted: #B3A9C9;

  /* aksen */
  --color-primary: #5B2BC4;
  --color-primary-hover: #4A20A6;
  --color-primary-soft: #F3EEFE;
  --color-primary-line: #DDD1FA;
  --color-teal: #0F766E;
  --color-teal-soft: #E1F3F1;

  /* teks & netral (di Tailwind disebut "ink" agar tidak jadi text-text) */
  --color-ink: #1D1828;
  --color-ink-2: #4A4458;
  --color-ink-3: #686277;
  --color-line-input: #8F889C;
  --color-line-chip: #CBC6D4;
  --color-neutral-soft: #F1F0F4;

  /* status */
  --color-success: #12784A;  --color-success-soft: #E7F6EE;
  --color-warning: #8A5300;  --color-warning-soft: #FFF3D6;  --color-warning-line: #F2D49A;
  --color-danger: #B3261E;   --color-danger-soft: #FDECEA;   --color-danger-line: #E8B4AF;  --color-danger-tint: #FEF5F4;
  --color-cold: #0B5CAD;     --color-cold-soft: #E8F1FB;

  /* huruf */
  --font-sans: "Plus Jakarta Sans", system-ui, "Segoe UI", sans-serif;
  --font-display: "Unbounded", "Plus Jakarta Sans", sans-serif;
  --text-caption: 13px;
  --text-label: 15px;
  --text-kpi: 28px;
  --text-nominal: 64px;

  /* radius */
  --radius-chip: 6px;
  --radius-control: 10px;
  --radius-card: 14px;
  --radius-panel: 16px;
  --radius-login: 20px;
}
```

Hasilnya, kelas di Blade memakai nama token, tidak lagi memakai kode hex atau warna bawaan seperti `purple-600`:

| Elemen | Kelas Tailwind |
|---|---|
| Latar halaman | `bg-page text-ink font-sans tabular-nums` |
| Kartu | `rounded-card border border-line bg-surface p-6` |
| Tombol utama | `h-12 rounded-control bg-primary px-5 text-label font-bold text-white hover:bg-primary-hover` |
| Tombol sekunder | `h-12 rounded-control border border-line-input bg-surface px-5 text-label font-bold text-ink` |
| Fokus | `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary` (di sidebar: `outline-white`) |
| Sidebar | `w-66 bg-sidebar px-4 py-5` (264px); item `h-11 rounded-control text-label font-semibold text-sidebar-text`; item aktif `bg-white text-sidebar font-bold` |
| Chip status Lunas | `inline-flex h-7 items-center rounded-full bg-success-soft px-3 text-caption font-bold text-success` |
| Label Dingin | `inline-flex h-6 items-center gap-1 rounded-chip bg-cold-soft px-2 text-caption font-bold text-cold` |
| Wordmark | `font-display text-[18px] font-extrabold text-white` (login: `text-[28px] text-sidebar`) |

Jika proyek ternyata memakai Tailwind v3, isi yang sama dipindah ke `theme.extend` di `tailwind.config.js` (`colors`, `fontFamily`, `fontSize`, `borderRadius`), dan palet bawaan dimatikan dengan menulis `colors` di luar `extend`.

**2. Komponen Blade.** Elemen yang berulang dibuat sebagai komponen di `resources/views/components/`: tombol, chip status, kartu, modal (satu komponen dengan varian jenis 1–4 dan slot isi), dan item sidebar. Kelas Tailwind cukup ditulis di dalam komponen, tidak diulang di setiap halaman. Format rupiah dan waktu dibuat di satu helper PHP agar konsisten dengan bagian 3.

**3. Alpine.js (layar kasir).**

- Satu `x-data` di halaman POS menyimpan keranjang, dialog pilih showcase, modal pembayaran, modal batalkan, dan modal keluar. Layar lain cukup form Blade biasa.
- Modal memakai `x-show` dan `x-transition` dengan durasi maksimal sekitar 200 ms (misalnya `x-transition.duration.150ms`). Fokus dikunci dengan `x-trap` dari plugin Focus (`@alpinejs/focus`).
- Modal pembayaran tidak menutup dengan Esc atau klik di luar, karena jalan keluarnya hanya "Pembayaran diterima" atau "Batalkan transaksi".
- Klik menu saat keranjang berisi (`@click.prevent`) membuka modal "Keluar dari kasir?" lebih dulu.
- Harga, stok, dan nominal dari browser tidak dipercaya: server menghitung dan memvalidasi ulang saat konfirmasi (PRD bagian 10).

**4. Ikon Lucide.**

- Pasang lewat paket Blade: `composer require mallardduck/blade-lucide-icons`. Ikon dipanggil sebagai komponen, misalnya `<x-lucide-shopping-cart class="size-5" aria-hidden="true" />`.
- Ukuran: `size-5` (20px) di menu, `size-[18px]` di tombol, `size-3.5` (14px) di chip. Ketebalan garis memakai bawaan Lucide (2px).
- Hanya Lucide, tidak dicampur set ikon lain. Ikon dekoratif diberi `aria-hidden="true"`, dan tombol yang hanya berisi ikon wajib punya `aria-label`.
- Ikon di artboard memakai bentuk persis dari Lucide (paket `lucide-static` 1.70.0). Jika paket Blade membawa versi yang berbeda dan ada nama ikon yang tidak tersedia, pilih padanan terdekat lalu catat di tabel ini.

| Pemakaian | Nama Lucide |
|---|---|
| Dashboard · Transaksi · Rekap kasir · Stok | `layout-dashboard` · `receipt-text` · `users-round` · `package` |
| Rekonsiliasi QRIS, Bayar dengan QRIS | `qr-code` |
| Pencairan Jumat · Refund | `calendar-days` · `undo-2` |
| Produk · Supplier · Showcase | `tag` · `store` · `map-pin` |
| Pengguna · Laporan · Audit log · Pengaturan | `user-cog` · `chart-column` · `history` · `sliders-horizontal` |
| Kasir (menu) · Keluar · kecilkan/lebarkan sidebar | `shopping-cart` · `log-out` · `chevrons-left` / `chevrons-right` |
| Rak Umum · Kulkas dan label Dingin · Lemari | `shelving-unit` · `snowflake` · `archive` |
| Omzet · Markup · Transaksi lunas | `wallet` · `percent` · `receipt` |
| Cari · Tambah · Kurangi · Hapus · Tutup | `search` · `plus` · `minus` · `trash-2` · `x` |
| Unduh · Impor · Cetak label · Ajukan | `download` · `upload` · `printer` · `send` |
| Info · Peringatan · Berhasil · Waktu · Terkunci | `info` · `triangle-alert` · `check` · `clock` · `lock` |
| Peran Admin · Dosen · Akun portal | `shield` · `circle-check` · `globe` |
| Foto produk kosong · Tampilkan password · Reset password | `image` · `eye` · `key-round` |

## 6. Aksesibilitas

- Kontras teks ≥ 4,5:1 dan komponen ≥ 3:1 (bagian 2). Tidak ada teks di bawah 13px.
- Target klik minimal 40×40px, dan 44px untuk menu serta semua kontrol kasir.
- Semua aksi bisa dijalankan dengan keyboard. Fokus selalu terlihat (`:focus-visible`): ring 2px ungu di konten, putih di sidebar.
- Ikon dekoratif memakai `aria-hidden="true"`. Tombol yang hanya berisi ikon wajib punya `aria-label`.
- Struktur:
  - satu `h1` per halaman;
  - `nav aria-label` untuk sidebar dan breadcrumb;
  - `section aria-labelledby` untuk kartu berjudul;
  - `aria-current="page"` untuk menu aktif;
  - `aria-pressed` untuk chip filter.
- Informasi tidak boleh hanya dari warna: status bertulisan, angka grafik ditulis, dan label Dingin ber-ikon dan bertulisan.

## 7. Boleh dan jangan

**Boleh:**

- Status dengan warna + teks atau ikon.
- Nama showcase selalu tampil di kartu produk, keranjang, dan struk.
- Aksi destruktif selalu lewat modal konfirmasi.
- Nomor rekening, NIM, dan NIP disamarkan di daftar.
- Isi halaman di kartu putih di atas latar hangat.
- Teal hanya untuk grafik, progres pencairan, ikon uang, dan peran Dosen.

**Jangan:**

- Gradient, latar berwarna penuh, atau bayangan tebal.
- Kartu dengan garis tebal di sisi kiri.
- Hijau, kuning, merah, atau biru untuk dekorasi.
- Menampilkan harga beli atau markup di layar kasir.
- Teal untuk chip status, atau ungu di atas sidebar plum.
- Ikon logo di samping Inkubasi FST.

## 8. Peta layar ringkas

Detail FR per layar ada di `docs/design-map.md`. Kanvas desain dibagi per halaman: pertama dipisah per peran (Kasir dan Admin), lalu halaman Admin dibagi mengikuti grup menu di sidebar. Dengan begitu, layar baru langsung punya tempat yang jelas.

| Halaman kanvas | SCR | Layar | Artboard |
|---|---|---|---|
| Panduan desain | — | Panduan, template modal | PanduanDesain, ModalKonfirmasi |
| Masuk | 01 | Login | Main |
| Kasir | 13 | Keranjang POS | Kasir, KasirPilihShowcase |
| Kasir | 14 | Pembayaran QRIS | Pembayaran, NominalBeda |
| Kasir | 15 | Struk | Lunas |
| Kasir | 16 | Riwayat & refund | RiwayatKasir, RiwayatRefund |
| Admin · Dashboard & operasional | — | Dashboard (opsional) | AdminDashboard |
| Admin · Dashboard & operasional | 19 | Rekonsiliasi | AdminRekonsiliasi |
| Admin · Keuangan | 20 | Pencairan | AdminPencairan, AdminPencairanDetail |
| Admin · Master data | 05 | Produk | AdminProduk, AdminProdukBaru, AdminProdukForm |
| Admin · Master data | 07 | Penempatan | AdminPenempatanForm, AdminAkhiriPenempatan |
| Admin · Master data | 04 | Supplier | AdminSupplier, AdminSupplierForm |
| Admin · Master data | 06 | Showcase | AdminLokasi, AdminLokasiForm |
| Admin · Sistem | 02 | Kelola akun | AdminPengguna, AdminPenggunaForm |
| Admin · Sistem | 23 | Pengaturan | AdminPengaturan |
| Arsip & eksplorasi | — | Eksplorasi warna, uji coba tema B | EksplorasiWarna, AdminDashboardTemaB |

Tempat untuk layar yang belum ada:

- Stok (SCR-08 sampai SCR-12): halaman Kasir untuk versi kasir, dan Admin · Dashboard & operasional untuk versi admin.
- Rekap kasir (SCR-17): Admin · Dashboard & operasional.
- Refund (SCR-18) dan persetujuan Dosen (SCR-21): Admin · Keuangan.
- Laporan (SCR-22) dan audit log: Admin · Sistem.
- Ganti password pertama dan portal (SCR-03): Masuk.

Layar yang belum didesain: SCR-03, SCR-08 sampai SCR-12 (stok), SCR-17, SCR-18, SCR-21, SCR-22, dan ganti password pertama. Saat membuatnya, ikuti dokumen ini dan pola layar yang paling mirip.

## 9. Hal terbuka

- Teal (aksen) dan hijau (status) hampir sama terangnya. Jika saat uji pengguna tahap pencairan "Berjalan" terbaca sebagai "Selesai", ganti warna tahap aktif jadi ungu.
- Saat filter "Kulkas" aktif di layar kasir, kartu produk sebaiknya langsung menambah versi Kulkas tanpa dialog. Kondisi ini belum didesain.
- Mode sidebar kecil tidak menampilkan tanda merek. Monogram "IF" bisa ditambahkan jika diperlukan.

## Riwayat perubahan

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 5 Nov 2026 | Dokumen awal. Tema B diterapkan: sidebar plum, latar hangat, kartu putih, teal untuk data dan uang, wordmark Unbounded tanpa ikon logo, dan warna peran Dosen disamakan dengan teal. |
| 1.1 | 8 Nov 2026 | Wordmark memakai nama **Inkubasi FST** (sidebar 18px, login 28px). Status MENUNGGU_PEMBAYARAN, DIBATALKAN, dan KEDALUWARSA dihapus dari warna status karena transaksi baru disimpan saat LUNAS (PRD 1.7). |
| 1.2 | 8 Nov 2026 | Acuan dinaikkan ke PRD 1.8. Ditambah aturan transaksi berjalan (modal pembayaran tanpa tombol tutup, peringatan keluar dari kasir, petunjuk pemulihan di riwayat) dan catatan implementasi Laravel Blade. |
| 1.3 | 8 Nov 2026 | Acuan dinaikkan ke PRD 1.9. Bagian implementasi diperluas: pemetaan token ke tema Tailwind (`@theme`), pola Alpine.js untuk layar kasir, dan ikon Lucide lewat paket Blade beserta daftar nama ikonnya. Semua ikon di artboard diganti ke bentuk Lucide. |
