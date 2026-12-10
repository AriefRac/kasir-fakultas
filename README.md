# Inkubasi FST: Aplikasi Kasir Titip Jual

Implementasi MVP sesuai `docs/PRD.md` v2.1 dan `docs/design.md` v2.1 (desain teknis). Daftar pekerjaan v2.0 ada di `docs/tasks.md`; `docs/PLAN.md` hanya riwayat.

Stack: Laravel 13 (Blade), MySQL, Tailwind CSS v4, Alpine.js, ikon Lucide, DomPDF, Laravel Scheduler. Test: Pest, Larastan level 5, Pint.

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

Data demo (`database/seeders/DemoSeeder.php`) mengikuti contoh PRD 5.3–5.4. Minggu pencairan terakhir yang sudah lewat cutoff Jumat berisi penjualan contoh PRD 5.4 (total QRIS Rp1.545.000, belum direkonsiliasi), dan minggu berjalan berisi beberapa transaksi tambahan. Setelah semua pembayaran minggu contoh dicocokkan dan hari-harinya ditutup, draf pencairan menghasilkan angka PRD 5.4 (A 595.000, B 272.000, C 425.000, pengelola 253.000). Seeder demo tidak berjalan di `APP_ENV=production`.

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
| Riwayat transaksi | `TransactionController` (refund dihapus di PRD v2.0) | SCR-16 |
| Rekap kasir (FR-KSR) | `CashierRecapController` | SCR-17 |
| Rekonsiliasi (FR-REK) | `ReconciliationController`, `OverpaymentController`, `CsvMutationImporter`, `MutationMatcher`, `ReconciliationService` | SCR-19 |
| Pencairan (FR-PCR) | `PayoutController`, `PayoutService`, `payout:generate` | SCR-20 |
| Persetujuan Dosen | `ApprovalController`, `ApprovalInbox` | SCR-21 |
| Laporan (FR-LAP) | `ReportController`, `ReportService` | SCR-22 |
| Audit log (FR-AUD) | `AuditLogger`, `AuditLogController` | audit log, log pembatalan kasir |

Otorisasi diperiksa di server lewat Gate di `AppServiceProvider` (tabel PLAN §5); middleware `role:` hanya mengelompokkan rute.

## Keputusan implementasi yang perlu ditinjau

- **Rekonsiliasi (PRD v2.1)**: Admin mengimpor CSV mutasi GoPay; sistem memasangkan pembayaran dan mutasi bernominal sama yang waktunya berdekatan (toleransi default 10 menit). Kelompok yang jumlahnya tidak seimbang ditandai Perlu tinjauan dan dicocokkan manual. Hari bisa ditutup jika tidak ada yang belum dicek atau perlu tinjauan; total merchant opsional. Format CSV GoPay asli belum dicoba (fixture test bersifat sintetis).
- **Harga dan komisi (PRD v2.0)**: harga jual akhir = harga dasar + biaya dingin; komisi pengelola (default 15%) dipotong dari harga dasar per unit, dibulatkan per unit. Perubahan komisi diajukan Admin dan disetujui Dosen.
- **Opname minus**: supplier diganti rugi sebesar hak supplier per unit (85% harga dasar) dan dibebankan ke pengelola (keputusan Q2, 10 Des 2026).
- **Opname**: saat disetujui, selisih diterapkan sebagai mutasi `opname_adjust`, sehingga penjualan antara hitung dan persetujuan tetap terhitung. Tanpa penjualan di antaranya, stok sama dengan hitungan fisik.
- **Draf pencairan**: `payout:generate` dijadwalkan tiap jam menit ke-5 dan idempoten; draf terbentuk sekali setelah cutoff (default Jumat 00.00, jadi 00.05 WIB). Transaksi masuk draf jika semua pembayarannya cocok, atau kekurangannya sudah disetujui sebagai TANPA_DANA.
- **Penempatan diakhiri** hanya jika stoknya 0 (pindahkan atau retur dulu).
- **Reset password** membuat password sementara yang ditampilkan sekali ke Admin.
- Fitur opsional (S/C) dan showcase berbayar (T) belum dikerjakan, kecuali dashboard ringkas dan LAP-09 (CSV).
