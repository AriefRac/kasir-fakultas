# Inkubasi FST: Aplikasi Kasir Titip Jual

Implementasi MVP dari `docs/PRD.md` v1.9, `docs/design.md` v1.3, `docs/design-map.md`, dan `docs/PLAN.md` (milestone M0–M10).

Stack: Laravel 13 (Blade), MySQL, Tailwind CSS v4 (token dari design.md), Alpine.js, ikon Lucide, DomPDF, Laravel Scheduler. Test: Pest, Larastan level 5, Pint.

## Menjalankan

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database MySQL `kasir_titip` (Laragon: user `root` tanpa password), lalu:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Buka http://localhost:8000. Untuk job terjadwal (draf pencairan Jumat 00.05, nonaktif kasir otomatis, backup harian) jalankan `php artisan schedule:work` atau pasang cron `* * * * * php artisan schedule:run`.

### Akun bawaan (ganti setelah instalasi)

| Username | Password | Peran |
|---|---|---|
| `admin` | `password` | Admin Pengelola |
| `dosen` | `password` | Dosen Pengawas |
| `kasir` | `password` | Kasir (data demo) |

Data demo (`database/seeders/DemoSeeder.php`) mengikuti contoh PRD 5.3–5.4: Risoles, Donat, Es Teh Botol (Rak Umum & Kulkas), Brownies, dan transaksi 6 hari terakhir. Seeder demo tidak berjalan di `APP_ENV=production`.

## Pemeriksaan kode

```bash
php artisan test
vendor/bin/pint --test
composer analyse
```

Test memakai SQLite in-memory. Untuk menguji di MySQL: buat database `kasir_titip_test`, lalu jalankan `DB_CONNECTION=mysql DB_DATABASE=kasir_titip_test vendor/bin/pest`.

## Peta modul

| Area | Controller / service | Layar |
|---|---|---|
| Login & akun (FR-AUTH) | `Auth\*`, `UserController`, `AccountService` | SCR-01, 02, 03 |
| Master data (FR-MD) | `SupplierController`, `ProductController`, `PlacementController`, `ShowcaseController`, `PriceCalculator` | SCR-04..07 |
| Pengaturan (FR-SET) | `SettingController`, `Settings` | SCR-23 |
| Stok (FR-STK) | `StockController`, `StockOpnameController`, `StockService` | SCR-08..12 |
| Kasir/POS (FR-POS) | `PosController`, `CheckoutService`, `resources/js/pos.js` | SCR-13..15 |
| Riwayat & refund (FR-RFD) | `TransactionController`, `RefundController`, `RefundService` | SCR-16, 18 |
| Rekap kasir (FR-KSR) | `CashierRecapController` | SCR-17 |
| Rekonsiliasi (FR-REK) | `ReconciliationController`, `OverpaymentController`, `ReconciliationService` | SCR-19 |
| Pencairan (FR-PCR) | `PayoutController`, `PayoutService`, `payout:generate` | SCR-20 |
| Persetujuan Dosen | `ApprovalController`, `ApprovalInbox` | SCR-21 |
| Laporan (FR-LAP) | `ReportController`, `ReportService` | SCR-22 |
| Audit log (FR-AUD) | `AuditLogger`, `AuditLogController` | audit log, log pembatalan kasir |

Otorisasi diperiksa di server lewat Gate di `AppServiceProvider` (tabel PLAN §5); middleware `role:` hanya mengelompokkan rute.

## Keputusan implementasi yang perlu ditinjau

- **O1 (rekonsiliasi)**: dipakai keduanya. Admin mengisi total harian merchant (selisih ditampilkan) dan menandai status per pembayaran (Cocok, Nominal beda, Tanpa mutasi). Hari baru bisa ditutup jika semua pembayaran sudah dicek.
- **Opname**: saat disetujui, selisih diterapkan sebagai mutasi `opname_adjust`, sehingga penjualan antara hitung dan persetujuan tetap terhitung. Tanpa penjualan di antaranya, stok sama dengan hitungan fisik.
- **Draf pencairan**: `payout:generate` dijadwalkan tiap jam menit ke-5 dan idempoten; draf terbentuk sekali setelah cutoff (default Jumat 00.00, jadi 00.05 WIB). Transaksi masuk draf jika semua pembayarannya cocok, atau kekurangannya sudah disetujui sebagai TANPA_DANA.
- **Penempatan diakhiri** hanya jika stoknya 0 (pindahkan atau retur dulu).
- **Reset password** membuat password sementara yang ditampilkan sekali ke Admin.
- Fitur opsional (S/C) dan showcase berbayar (T) belum dikerjakan, kecuali dashboard ringkas dan LAP-09 (CSV).
