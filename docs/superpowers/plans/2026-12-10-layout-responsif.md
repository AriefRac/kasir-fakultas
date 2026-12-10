# Layout tanpa navbar + responsif HP/tablet Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Hapus topbar, pindahkan profil ke sidebar, sidebar ikon di tablet, menu bawah di HP, dan tabel yang terbaca di HP.

**Architecture:** Semua perubahan di layer Blade + Alpine + Tailwind v4; tidak ada perubahan route, controller, atau model. Menu bawah dibaca dari `config/navigation.php` (kunci baru `mobile`), sama seperti sidebar. Kartu HP ditambahkan berdampingan dengan tabel (`md:hidden` / `max-md:hidden`) di 4 halaman.

**Tech Stack:** Laravel (PHP 8.5), Blade components, Alpine.js 3, Tailwind CSS 4, Pest.

**Spec:** `docs/superpowers/specs/2026-12-10-layout-responsif-design.md`

## Global Constraints

- Breakpoint: HP `< md` (768px), tablet `md`–`lg` (768–1023px), desktop `≥ lg` (1024px).
- Tidak ada topbar di ukuran mana pun; judul halaman hanya di konten (`x-page-header` / h1 halaman).
- `<title>` tab browser tetap `{{ $title }} · Inkubasi FST`.
- Semua tautan navigasi baru memakai `@click="$store.navGuard.intercept($event)"`.
- Menu bawah per peran (urutan persis):
  - admin: Dashboard · Transaksi · Stok · Pencairan · Lainnya
  - dosen: Persetujuan (badge) · Dashboard · Transaksi · Stok · Lainnya
  - kasir: Kasir · Riwayat · Stok · Laporan · Lainnya
- Kartu HP hanya di: `transactions/index`, `stock/index`, `payouts/index`, `cashier-recap`.
- Tidak menambah dependensi; ikuti token warna/ukuran yang ada (`resources/css/app.css`, `docs/design.md`).
- Setelah mengubah PHP: `vendor/bin/pint --dirty --format agent`.

## Review Focus

- Kasir di HP: tombol Bayar/Kosongkan di panel keranjang tidak boleh tertutup menu bawah (konten diberi padding bawah setinggi menu + safe area).
- Keranjang berisi lalu ketuk item menu bawah: modal "Keluar dari kasir?" harus muncul (navGuard), bukan langsung pindah.
- "Lainnya" di HP membuka laci sidebar lengkap termasuk blok profil; Esc dan klik latar menutupnya.
- Nama pengguna panjang di blok profil sidebar terpotong (truncate) dan tidak melebarkan sidebar, termasuk mode ikon.
- Daftar kartu HP saat data kosong menampilkan empty state, bukan area kosong.

---

### Task 1: Hapus topbar, profil pindah ke bawah sidebar

**Files:**
- Modify: `resources/views/components/layouts/app.blade.php` (hapus seluruh `<header>…</header>`, baris 27–107; hapus `$pendingApprovals` hanya jika tidak dipakai lagi — sidebar memakainya, jadi pertahankan)
- Modify: `resources/views/partials/sidebar.blade.php` (blok profil setelah `</nav>`)
- Create test: `tests/Feature/LayoutTest.php` (`php artisan make:test --pest LayoutTest`)

**Interfaces:**
- Produces: blok profil sidebar dengan `data-sidebar-profile`, berisi tautan `route('password.edit')` dan form POST `route('logout')`.

- [ ] **Step 1: Tulis test gagal**

```php
it('renders no topbar and puts the account menu in the sidebar', function () {
    $response = $this->actingAs(admin())->get(route('dashboard'))->assertOk();

    $response->assertDontSee('id="global-search"', false);
    $response->assertDontSee('aria-label="Bantuan"', false);
    $response->assertSee('data-sidebar-profile', false);
    $response->assertSeeInOrder(['data-sidebar-profile', route('password.edit'), route('logout')], false);
});
```

- [ ] **Step 2: Jalankan, pastikan gagal** — `php artisan test --compact --filter=LayoutTest` → FAIL (global-search masih ada).
- [ ] **Step 3: Implementasi.** Hapus header dari layout. Di sidebar, setelah `</nav>`, tambah `<div data-sidebar-profile class="mt-3 border-t border-line pt-3" x-data="{ open: false }">`: tombol berisi avatar inisial (gaya avatar dari header lama), nama + `roleLabel()` dengan `truncate` (disembunyikan saat `collapsed` seperti label menu), dropdown membuka **ke atas** (`bottom-full mb-2`) berisi Ganti password dan Keluar (salin markup dari header lama, termasuk navGuard). `main` tidak lagi butuh `pt-5` untuk mengimbangi header: pakai `pt-1 lg:pt-2` untuk non-bleed.
- [ ] **Step 4: Jalankan test** → PASS; lalu `php artisan test --compact tests/Feature/PagesTest.php tests/Feature/AuthTest.php` → PASS.
- [ ] **Step 5: Commit** — `feat: hapus topbar, menu akun pindah ke sidebar`.

### Task 2: Sidebar ikon di tablet

**Files:**
- Modify: `resources/js/app.js` (`Alpine.data('sidebar')`)
- Modify: `resources/views/partials/sidebar.blade.php`, `resources/views/components/layouts/app.blade.php`

**Interfaces:**
- Produces: getter `rail` di data `sidebar` = `collapsed || isTablet`; `isTablet` boolean dari `window.matchMedia('(min-width: 768px) and (max-width: 1023.98px)')`, diperbarui lewat listener `change`.

- [ ] **Step 1: Implementasi JS.** Tambah `isTablet` + listener di `init()`, getter `rail`. Ganti semua pemakaian `collapsed` untuk tampilan di sidebar menjadi `rail` (`isGroupOpen` juga memakai `rail`). `toggle()` tetap mengubah `collapsed`.
- [ ] **Step 2: Implementasi Blade.** Di `<aside>`: sticky/terlihat mulai `md` (`md:sticky md:top-0 md:h-screen md:translate-x-0 md:shadow-none`), class mode ikon memakai `md:` alih-alih `lg:` (`'md:w-[76px] md:px-3': rail`, `md:sr-only`, `md:justify-center md:px-0`, dst.). Tombol kecilkan/lebarkan hanya `lg:flex`. Latar drawer dan tombol tutup cukup `md:hidden`. Di layout, `lg:py-3 lg:pr-3` dan `lg:rounded-shell` tetap.
- [ ] **Step 3: Build & cek manual.** `npm run build`; di browser lebar 800px sidebar tampil 76px ikon dengan tooltip `title`, tanpa tombol kecilkan; lebar 1280px perilaku lama (bisa dikecilkan, tersimpan di localStorage).
- [ ] **Step 4: Jalankan** `php artisan test --compact --filter=LayoutTest` → PASS.
- [ ] **Step 5: Commit** — `feat: sidebar mode ikon di tablet`.

### Task 3: Menu bawah HP

**Files:**
- Modify: `config/navigation.php` (kunci `mobile`)
- Create: `resources/views/partials/bottom-nav.blade.php`
- Modify: `resources/views/components/layouts/app.blade.php` (include + padding bawah konten)
- Modify: `resources/views/pos/index.blade.php` (tinggi minimum HP memperhitungkan menu bawah)
- Test: `tests/Feature/LayoutTest.php`

**Interfaces:**
- Consumes: data Alpine `sidebar` (`mobileOpen`), `$pendingApprovals` dari layout.
- Produces: `config('navigation.mobile.{admin|dosen|kasir}')` = list item `['label', 'route', 'icon', 'active', 'badge'?]` (format sama dengan item sidebar). Nav dengan `aria-label="Navigasi bawah"`.

Isi `mobile` (label pendek):
- admin: Dashboard `dashboard`, Transaksi `transactions.index`, Stok `stock.index`, Pencairan `payouts.index`
- dosen: Persetujuan `approvals.index` (badge `approvals`), Dashboard `dashboard`, Transaksi `transactions.index`, Stok `stock.index`
- kasir: Kasir `pos.index`, Riwayat `transactions.index`, Stok `stock.index`, Laporan `reports.index`

- [ ] **Step 1: Tulis test gagal**

```php
it('shows the role bottom nav in order', function (string $role, array $routes) {
    $user = $role();
    $response = $this->actingAs($user)->get(route($routes[0]))->assertOk();

    $response->assertSeeInOrder(['aria-label="Navigasi bawah"', ...array_map(fn ($r) => route($r), $routes), 'Lainnya'], false);
})->with([
    'admin' => ['admin', ['dashboard', 'transactions.index', 'stock.index', 'payouts.index']],
    'dosen' => ['dosen', ['approvals.index', 'dashboard', 'transactions.index', 'stock.index']],
    'kasir' => ['kasir', ['pos.index', 'transactions.index', 'stock.index', 'reports.index']],
]);

it('guards bottom nav links against leaving a dirty cart', function () {
    $html = $this->actingAs(kasir())->get(route('pos.index'))->getContent();
    $nav = str($html)->after('aria-label="Navigasi bawah"')->before('</nav>');

    expect(substr_count($nav, '$store.navGuard.intercept($event)'))->toBe(4);
});
```

- [ ] **Step 2: Jalankan, pastikan gagal** — `php artisan test --compact --filter=LayoutTest` → FAIL.
- [ ] **Step 3: Implementasi.** Partial: `<nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface pb-[env(safe-area-inset-bottom)] md:hidden">`, grid 5 kolom, tiap item ikon + label 11–12px, item aktif warna primary + `aria-current="page"`, badge titik/angka untuk dosen. Item ke-5 adalah `<button>` "Lainnya" (ikon `menu`) `@click="mobileOpen = true"` `aria-controls="sidebar"`. Role ditentukan seperti di sidebar (`match` isAdmin/isDosen). Di layout: include partial di dalam `x-data="sidebar"`, konten `max-md:pb-[calc(4.5rem+env(safe-area-inset-bottom))]`. Di POS, tinggi minimum HP dikurangi tinggi menu bawah.
- [ ] **Step 4: Jalankan test** → PASS; `php artisan test --compact tests/Feature/PosTest.php` → PASS.
- [ ] **Step 5: Commit** — `feat: menu bawah untuk HP`.

### Task 4: Kolom pertama tabel terkunci di HP

**Files:**
- Modify: `resources/views/components/table.blade.php`

- [ ] **Step 1: Implementasi.** Pada `<table>` tambah varian `max-md:[&_tr>*:first-child]:sticky max-md:[&_tr>*:first-child]:left-0 max-md:[&_tr>*:first-child]:z-[1] max-md:[&_tr>*:first-child]:bg-surface` dan bayangan kanan tipis (`shadow-[1px_0_0_var(--color-line)]`). Perbarui komentar komponen.
- [ ] **Step 2: Cek manual** di 375px pada `recon.index` dan `audit.index`: kolom pertama tetap saat digeser, latar tidak tembus, hover baris masih terlihat.
- [ ] **Step 3: Jalankan** `php artisan test --compact tests/Feature/PagesTest.php` → PASS.
- [ ] **Step 4: Commit** — `feat: kunci kolom pertama tabel di HP`.

### Task 5: Kartu HP untuk 4 halaman

**Files:**
- Modify: `resources/views/transactions/index.blade.php`, `resources/views/stock/index.blade.php`, `resources/views/payouts/index.blade.php`, `resources/views/cashier-recap.blade.php`
- Test: `tests/Feature/LayoutTest.php`

**Interfaces:**
- Produces: tiap halaman punya `<ul data-mobile-list class="md:hidden …">`; `x-table` halaman itu diberi `class="max-md:hidden"`.

Isi kartu (kiri atas tebal · kanan atas · baris bawah):
- Transaksi: nomor (tautan ke show, seluruh kartu dapat diketuk) · total · waktu, kasir, jumlah barang, badge status
- Stok: nama produk · total stok · supplier, lalu stok per showcase sebagai chip kecil
- Pencairan: kode (tautan ke show) · ke supplier · periode, tanggal bayar, badge status
- Rekap kasir: nama kasir · total QRIS lunas · jumlah transaksi, ditandai LAP-08, rentang waktu

- [ ] **Step 1: Tulis test gagal**

```php
it('renders a mobile card list on the four phone pages', function () {
    $admin = admin();
    $placement = placementWithStock(4000, rakUmum(), 20);
    $trx = sell(kasir(), [[$placement, 1]]);

    foreach (['transactions.index', 'stock.index', 'payouts.index', 'cashier-recap'] as $name) {
        $this->actingAs($admin)->get(route($name))->assertOk()->assertSee('data-mobile-list', false);
    }
    $this->actingAs($admin)->get(route('transactions.index'))
        ->assertSeeInOrder(['data-mobile-list', $trx->number], false);
});

it('shows an empty state in the mobile list when there is no data', function () {
    $html = $this->actingAs(admin())->get(route('payouts.index'))->getContent();

    expect(str($html)->after('data-mobile-list')->before('</ul>')->toString())->toContain('Belum ada');
});
```

- [ ] **Step 2: Jalankan, pastikan gagal** — `php artisan test --compact --filter=LayoutTest` → FAIL.
- [ ] **Step 3: Implementasi** per halaman memakai loop data yang sama dengan tabel (`@forelse … @empty`), pakai `x-badge`/`x-status` yang dipakai tabel untuk status, empty state memakai teks kosong yang sama dengan baris kosong tabel (pastikan mengandung "Belum ada"; kalau teks tabel berbeda, sesuaikan assertion ke teks itu). Paginasi tetap satu, di bawah keduanya.
- [ ] **Step 4: Jalankan test** → PASS; `php artisan test --compact tests/Feature/PagesTest.php tests/Feature/PayoutTest.php tests/Feature/StockTest.php` → PASS.
- [ ] **Step 5: Commit** — `feat: tampilan kartu HP untuk transaksi, stok, pencairan, rekap kasir`.

### Task 6: Verifikasi akhir

- [ ] **Step 1:** `vendor/bin/pint --dirty --format agent` lalu `php artisan test --compact` → semua PASS.
- [ ] **Step 2:** `npm run build`; di browser (preview `kasir`) cek 375px, 800px, 1280px sebagai admin, dosen, kasir: tidak ada judul/search dobel; menu bawah tidak menutupi Bayar; "Lainnya" membuka laci + profil; keranjang berisi → ketuk menu bawah → modal navGuard muncul; nama panjang terpotong.
- [ ] **Step 3:** Screenshot tiap ukuran untuk pengguna. Commit bila ada perbaikan: `fix: rapikan layout responsif`.
