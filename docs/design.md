# Design System: Inkubasi FST (tema C)

Acuan visual untuk membangun antarmuka Inkubasi FST (aplikasi kasir titip jual fakultas). Mulai versi 2.0, acuan visualnya adalah screenshot dashboard terang (sidebar putih, banner ungu, kartu putih di atas kontainer abu muda) yang diterapkan ke semua layar. Sumber kebenaran token adalah `resources/css/app.css` (`@theme`); dokumen ini menjelaskan cara memakainya.

| | |
|---|---|
| **Versi** | 2.0 (tema C) |
| **Tanggal** | 13 November 2026 |
| **PRD acuan** | `docs/PRD.md` v1.9 |
| **Stack** | Laravel monolit (Blade), MySQL, DomPDF untuk PDF; Tailwind CSS v4 lewat Vite, Alpine.js, ikon Lucide (PRD bagian 10) |
| **Peta layar** | `docs/design-map.md` (SCR-ID ↔ FR ↔ artboard) |
| **File desain** | [Kanvas desain](https://claude.ai/artifact/4r7WmS9vXMpi9cueuAbYZs) masih memakai tema B. Jika berbeda dengan dokumen ini, yang berlaku dokumen ini |
| **Perangkat target** | Laptop 1280–1440px, tetap layak di HP 390px (sidebar jadi drawer) |

## 1. Prinsip

1. **Tiga lapis.** Badan halaman putih dengan sidebar putih, isi halaman di kontainer abu muda (`page`, radius 28), dan setiap blok isi berupa kartu putih.
2. **Warna punya tugas tetap.** Ungu brand untuk aksi, item aktif, dan sorotan data. Hijau/kuning/merah/biru hanya untuk status atau label dingin. Teal tetap untuk peran Dosen dan progres pencairan.
3. **Tidak mengandalkan warna saja.** Status selalu ditulis dengan teks, dan jika perlu ditambah ikon.
4. **Lembut.** Bayangan sangat tipis (`shadow-soft`), tanpa garis kartu. Gradient hanya untuk kotak ikon stat card, avatar, dan logo. `backdrop-blur` hanya di topbar.
5. **Kasir dulu.** Kontrol kasir tetap besar (44–60px), angka besar, dan setiap layar hanya punya satu aksi utama.

## 2. Token warna

Token ada di `resources/css/app.css` dalam blok `@theme`. Palet bawaan Tailwind dimatikan (`--color-*: initial`), dan test `FoundationTest` menolak kode hex maupun nama palet bawaan (`purple-600` dan sejenisnya) di view. Jangan menulis hex langsung di komponen.

| Grup | Token (kelas Tailwind) | Nilai |
|---|---|---|
| Brand | `brand-50` … `brand-900` | `brand-500` = `#5B50F0` (dari screenshot), `brand-600` = `#4F44E2` |
| Aksen semantik | `primary`, `primary-hover`, `primary-soft`, `primary-line` | alias `brand-500`, `brand-600`, `brand-50`, `brand-200` |
| Permukaan | `surface` · `page` · `line` | `#FFFFFF` · `#F5F5F6` · `#ECECEF` |
| Teks | `ink` · `ink-2` · `ink-3` | `#17171C` · `#46464F` · `#66666F` |
| Garis kontrol | `line-input` · `line-chip` | `#8E8E99` (input, ≥ 3:1) · `#D6D6DC` (tombol sekunder, kotak cari) |
| Netral | `neutral-soft` | `#F0F0F2` |
| Gradient ikon | `violet-light/deep`, `green-light/deep`, `rose-light/deep`, `sky-light/deep`, `amber-light/deep` | hanya untuk kotak ikon stat card / KPI |
| Status | `success`, `warning`, `danger`, `cold` + `-soft` (dan `-line`, `danger-tint`) | sama seperti tema B |
| Teal | `teal`, `teal-soft` | `#0F766E`, `#E1F3F1` |
| Wordmark | `sidebar` | alias `brand-900` |

Radius: `rounded-chip` 999 · `rounded-control` 12 · `rounded-card` 20 · `rounded-panel` 24 · `rounded-login` / `rounded-shell` 28. Bayangan: `shadow-soft` (kartu, tombol), `shadow-pop` (popup, modal, drawer).

### Kontras yang sudah dicek (WCAG 2.1 AA)

| Pasangan | Rasio | Syarat |
|---|--:|---|
| `ink` di putih / di `page` | 17,9 / 16,4:1 | teks |
| `ink-2` di putih / di `page` | 9,3 / 8,6:1 | teks |
| `ink-3` di putih / di `page` | 5,7 / 5,2:1 | teks ≥ 13px |
| Putih di `primary` (tombol) | 5,4:1 | teks |
| Putih di banner `brand-600` | 6,4:1 | judul & subjudul banner |
| Putih di wadah stat card (`brand-600` + putih 15%) | 4,7:1 | label stat card |
| `primary` di putih / di `page` | 5,4 / 5,0:1 | link, ikon menu aktif |
| `line-input` di putih | 3,2:1 | garis input, **bukan teks** |
| Status: hijau / kuning / merah / biru di latar mudanya | ≥ 4,9:1 | chip |

Pasangan yang **tidak boleh** dipakai: teks putih di atas `brand-400` atau lebih terang, dan label putih di wadah `bg-white/15` di atas `brand-500` (4,1:1, banner wajib `brand-600`), teks putih di `teal-soft`, dan `line-input` untuk teks.

## 3. Huruf

Plus Jakarta Sans di-*self-host* (tanpa CDN): `public/fonts/plus-jakarta-sans-latin(-ext)-wght-normal.woff2`, satu file variable untuk bobot 200–800, lisensi OFL di `public/fonts/OFL.txt`. `@font-face` ada di `app.css`, dan layout mem-*preload* file latin. Unbounded tidak dipakai lagi; `font-display` sekarang menunjuk ke Plus Jakarta Sans.

| Peran | Ukuran / tebal | Contoh |
|---|---|---|
| Nominal di modal pembayaran | 64 / 800 | Rp16.600 |
| Angka besar dashboard | 44–52 / 700, desimal/sen lebih pucat (`ink-3`) | Rp8.435.000 |
| Salam banner | 28–32 / 600, putih | Selamat pagi, Rina ✨ |
| Judul halaman (H1) | 24–28 / 700, letter-spacing −0.02em | Ringkasan hari ini |
| Judul topbar | 18–20 / 700 | Dashboard |
| Angka KPI / stat card | 22–26 / 700 | Rp320.300 |
| Judul kartu (H2) | 18 / 700 | Rincian harga jual |
| Teks isi, input | 15–16 / 400 | |
| Label, item menu, tombol | 14–15 / 500–600 | Username atau email |
| Keterangan, chip, header tabel | 13 / 400–600 | **minimum untuk teks** (kecuali kbd/badge 12px) |
| Judul grup menu | 13 / 500, `ink-3`, tanpa kapital | Master data |

**Wordmark Inkubasi FST:** Plus Jakarta Sans 800. Di sidebar 19px `ink` di samping kotak logo gradient ungu dengan ikon `store` (generik, bukan logo merek); di halaman login 28px.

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
| Badan halaman | `bg-surface` (putih) |
| Sidebar | `w-64` (256px) putih, padding 20px 16px; versi kecil 76px (hanya ikon); di bawah `lg` jadi drawer + overlay |
| Kontainer isi | `bg-page rounded-shell` (28px), jarak 12px dari tepi layar (`lg:py-3 lg:pr-3`), padding 12–20px. Di HP tanpa radius |
| Topbar | kartu `rounded-2xl bg-surface/85 backdrop-blur-md shadow-soft`, tinggi 64px, *sticky* |
| Grid kartu | `repeat(auto-fit, minmax(min(220px, 100%), 1fr))` untuk KPI, `minmax(420px, 1fr)` untuk kartu besar, gap 16–24px |
| Form | Kolom utama `flex: 999 1 560px` dan kolom samping `flex: 1 1 300px` |
| Layar kasir | Mengisi kontainer (`bleed`): grid produk + panel keranjang 400px, keduanya di dalam satu kartu putih |
| Jarak | Kelipatan 4: 4, 8, 12, 16, 20, 24, 32 |

### Sidebar

- Menu dibangun dari `config/navigation.php` (satu array per peran: admin, dosen, kasir). Tambah atau ubah menu di sana, bukan di Blade.
- Atas: kotak logo 40px gradient ungu + wordmark + "Panel admin/dosen/kasir", tombol kecilkan (desktop) atau tutup (HP).
- Kotak "Cari menu": memfilter item menu di browser; `Esc` mengosongkan. Tidak ada pintasan keyboard global.
- Grup tanpa judul tampil di atas dengan label "Menu". Grup lain berupa dropdown (tombol 13/500 `ink-3` + chevron, `aria-expanded`); grup yang berisi halaman aktif terbuka otomatis, status buka-tutup disimpan di localStorage, dan saat mencari atau mode ikon semua grup terbuka. Scrollbar navigasi disembunyikan.
- Item: tinggi 44px, radius 12, ikon 20px `ink-3`, teks 15/500 `ink-2`. Aktif: latar `primary-soft`, teks dan ikon `primary` 15/600, `aria-current="page"`.
- Badge angka: pil `primary` teks putih 12/600 (mis. jumlah persetujuan menunggu untuk Dosen).
- HP: drawer ditutup dengan tombol X, klik overlay, atau `Esc`.

### Topbar

- Kiri: tombol menu (HP) dan judul halaman (dari prop `title` layout).
- Kotak cari berbentuk pil `bg-page`: mencari no. transaksi / no. referensi (GET ke `transactions.index?q=`). Di HP diganti tombol ikon ke halaman transaksi.
- Grup tombol ikon dalam pil bergaris: Bantuan (popover: Esc menutup menu/dialog) dan lonceng persetujuan (khusus Dosen, titik merah jika ada yang menunggu).
- Chip pengguna: avatar inisial gradient, nama, peran, dan menu Ganti password / Keluar.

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

Tinggi tombol (`size`): 36 `sm` (aksi tabel) · 44 `md` (standar, kontrol kasir) · 48 `lg` (form utama) · 56 `xl` (aksi kasir: Bayar, Transaksi baru). Radius 12, teks 14–17/600, ikon 18px di kiri teks. Varian tambahan: **ghost** (transparan, teks `ink-2`, hover `page`) untuk aksi sekunder ringan.

### Input

- Label 15/600 selalu di atas input dan tersambung lewat `for` / `id`. Placeholder tidak menggantikan label.
- Input, select, dan textarea (`.form-control`): tinggi 44px, padding 0 14px, teks 16px, garis `line-input`, radius 12, latar putih.
- Fokus: garis `primary` + cincin `ring-4 ring-primary/15`.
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

- **Kartu (`x-card`):** latar putih, tanpa garis, `shadow-soft`, radius 20, padding 20–24. Judul 18/700. Prop `icon` menambah kotak ikon bergaris di kiri judul (gaya "Sales Overview").
- **Kartu KPI (`x-kpi`):** kotak ikon 48px radius 16 bergradient (primary = violet, teal = hijau, neutral = biru, warning = amber, danger = rose), lalu label 14px `ink-2`, angka 26/700, keterangan 13px.
- **Stat card banner (`x-stat-card`):** wadah `bg-white/15 p-1.5 rounded-2xl` di atas banner ungu; di dalamnya kartu putih berisi ikon gradient + nilai + keterangan; label putih 15/600 di bawah, opsional tombol "…" ke halaman detail.
- **Tabel (`x-table`):**
  - kartu putih radius 20 dengan `overflow-x: auto`;
  - header 13/600 `ink-3` di atas `page`, `th scope="col"`;
  - baris berubah ke `page` saat hover; sel padding 14px 16px, pemisah 1px `line`;
  - angka rata kanan dan bold untuk rupiah.
- **Kotak info/peringatan/bahaya/berhasil (`x-alert`):** radius 16, latar muda dan garis dari keluarga warnanya, ikon di kiri.

### Grafik dan progres

- **Bar chart (dashboard):** murni HTML/CSS. Sumbu Y dengan label, gridline putus-putus `line`, batang abu bergaris diagonal (`bg-stripes`), satu batang disorot `primary` dengan tooltip nilai. Setiap batang punya teks untuk pembaca layar; nilai sorotan juga tertulis.
- **Progress bar:** jalur `neutral-soft`, isi gradient `brand-300` → `primary` bergaris (`bg-stripes-light`), penanda vertikal di ujung, label persen di kanan.
- Tahap pencairan (Berjalan → Draf → Diajukan → Disetujui → Selesai): tahap aktif `teal`, tahap lain `line`, dibungkus `ol aria-label="Tahap pencairan"`.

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

**1. Token ke Tailwind.** Proyek memakai Tailwind v4 (`@tailwindcss/vite`), tanpa `tailwind.config.js`. Semua token ada di blok `@theme` di `resources/css/app.css` (lihat bagian 2). Gradient memakai sintaks v4 `bg-linear-to-br from-… to-…`.

| Elemen | Kelas Tailwind / komponen |
|---|---|
| Kontainer isi | `bg-page lg:rounded-shell p-3 sm:p-4 lg:p-5` (di layout) |
| Kartu | `x-card` → `rounded-card bg-surface p-6 shadow-soft` |
| Tombol utama | `x-button` → `h-11 rounded-control bg-primary px-5 font-semibold text-white` |
| Tombol sekunder | `x-button variant="secondary"` → `border border-line-chip bg-surface` |
| Tombol ghost / bahaya | `variant="ghost"` · `variant="danger"` / `"danger-solid"` |
| Fokus | `:focus-visible { outline: 2px solid primary; outline-offset: 2px }` (di atas ungu: `.on-dark` → putih) |
| Item menu aktif | `bg-page font-semibold text-ink` + ikon `text-primary` |
| Badge | `x-badge` / `x-chip` → `h-7 rounded-full px-2.5 text-caption font-semibold` |

**Komponen yang tersedia** di `resources/views/components/`: `icon`, `card`, `kpi`, `stat-card`, `button`, `input`, `select`, `textarea`, `label`, `input-error`, `badge` (alias `chip`), `status`, `role-chip`, `cold`, `table`, `modal`, `confirm`, `alert`, `empty` (alias `empty-state`), `page-header`, layout `layouts.app` / `layouts.guest`. Paginasi memakai `partials/pagination` (diset di `AppServiceProvider`).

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
- Isi halaman di kartu putih di atas kontainer abu muda.
- Gradient untuk kotak ikon stat card/KPI, avatar, dan kotak logo.

**Jangan:**

- Gradient sebagai latar kartu atau tombol; bayangan tebal di kartu.
- `backdrop-blur` selain di topbar.
- Hijau, kuning, merah, atau biru untuk dekorasi di luar kotak ikon.
- Menampilkan harga beli atau markup di layar kasir.
- Teal untuk chip status.
- Logo merek pihak ketiga, gambar, atau CDN eksternal (font dan ikon di-*self-host*).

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
| 2.0 | 13 Nov 2026 | Tema C mengikuti screenshot dashboard terang: sidebar putih dengan cari menu dan grup dropdown, topbar kartu, kontainer isi abu muda radius 28, brand `#5B50F0`, kartu tanpa garis dengan bayangan tipis, stat card dan KPI dengan ikon gradient, bar chart dan progress bar bergaris. Font Plus Jakarta Sans di-*self-host*, Unbounded dihapus. Menu sidebar pindah ke `config/navigation.php`. Komponen baru: `icon`, `stat-card`, `badge`, `modal`, `label`, `input-error`, `empty-state`. |
