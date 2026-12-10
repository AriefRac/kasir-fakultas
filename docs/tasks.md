# Tasks: Implementasi PRD v2.1

| | |
|---|---|
| **Versi** | 1.0 |
| **Tanggal** | 9 Desember 2026 |
| **Acuan** | `docs/PRD.md` v2.1, `docs/design.md` v2.1 |
| **Status** | Draf untuk ditinjau. Implementasi dimulai setelah disetujui |

## Cara pakai
- Kerjakan berurutan; satu task ≈ satu sesi kerja ≈ satu commit di branch kerja (bukan `main`).
- Siklus tiap task: **tulis/ubah tes dulu → jalankan, pastikan GAGAL karena alasan yang benar → implementasi minimal → semua tes lulus → refactor**. Untuk task bertanda ⚑ (logika keuangan), daftar tes ditunjukkan ke pengguna dulu sebelum implementasi.
- Rujukan "AC" memakai ID kebutuhan di PRD (FR-…) dan bagian `design.md` (§…), karena PRD tidak memakai nomor AC terpisah.
- **Definition of done (berlaku untuk setiap task):**
  1. Tes yang disebut di task lulus, dan **seluruh suite** lulus (`php artisan test --compact`).
  2. `vendor/bin/pint --dirty --format agent` bersih.
  3. `composer analyse` (Larastan level 5) bersih.
  4. Jika implementasi menyimpang dari `design.md`, dokumennya diperbarui di commit yang sama.
- **Aturan tes:** tes tidak dilemahkan atau di-skip agar lulus. Tes lama yang menguji perilaku v1.9 (markup, refund, nomor referensi, saldo terbawa) **diubah ke perilaku v2.0** dengan alasan tertulis di pesan commit. Menghapus file tes hanya dengan izin pengguna.
- **View:** UI akan dirombak (design.md TD-7), jadi perubahan view di task ini **fungsional saja**: ganti nama field/label, hapus elemen refund/nomor referensi, tambah form minimal yang diperlukan. Tanpa perubahan gaya. `FoundationTest` tetap harus lulus, jadi view baru tetap memakai token `@theme` yang ada.
- Database lokal di-reset dengan `php artisan migrate:fresh --seed` setelah task yang mengubah migrasi (design.md TD-6).

## Cakupan
Tasks ini hanya mencakup kebutuhan yang **berubah** di PRD v2.0–v2.1. Kebutuhan wajib lain (mis. FR-AUTH, FR-MD-01/04/09, FR-STK-03..06, FR-POS-01/02/04, FR-REK-06, FR-PCR-01/12/13, FR-SET-02/03/05) sudah diimplementasikan di MVP v1.9 dan dijaga oleh suite tes yang ada; definition of done (seluruh suite lulus) memastikan tidak ada regresi.

## Ringkasan urutan
```mermaid
flowchart LR
    T0["0 Persiapan"] --> T1["1 Hapus refund"]
    T1 --> T2["2 Komisi: kalkulasi & master"]
    T2 --> T3["3 Pengajuan komisi"]
    T2 --> T4["4 Snapshot transaksi"]
    T4 --> T5["5 Hapus no. referensi"]
    T5 --> T6["6 Nominal Pas / Kelebihan"]
    T6 --> T7["7 Catatan transaksi ulang"]
    T0 --> T8["8 Matcher murni"]
    T6 --> T9["9 Importer CSV"]
    T8 --> T10["10 autoMatch & tutup hari"]
    T9 --> T10
    T4 --> T11["11 Pencairan v2"]
    T10 --> T11
    T11 --> T12["12 Penyesuaian negatif"]
    T11 --> T13["13 Opname minus (Q2)"]
    T11 --> T14["14 Laporan"]
    T14 --> T15["15 Dashboard & audit"]
    T15 --> T16["16 Seeder demo"]
    T16 --> T17["17 Bersih-bersih & verifikasi"]
```
Task 8 tidak bergantung pada task lain selain 0, jadi bisa dikerjakan kapan saja sebelum task 10.

---

## Fase 0 — Persiapan

- [x] **0. Branch kerja & baseline** — selesai 9 Des 2026: commit docs `b1f7141` di branch `feat/prd-v2`; baseline 93 tes / 438 assertion lulus (±323 detik), Pint bersih, Larastan 0 error
  - Dengan izin pengguna: commit perubahan dokumen v2.x (`docs/PRD.md`, `docs/design.md`, `docs/PLAN.md`, `docs/tasks.md`, penghapusan `docs/design-map.md`) sebagai commit docs tersendiri, lalu buat branch `feat/prd-v2` dari `main`.
  - Jalankan dan catat baseline: `php artisan test --compact` (jumlah tes/assertion), `composer analyse`, `vendor/bin/pint --test`.
  - tes: — (baseline saja)
  - kode: —

## Fase 1 — Refund dihapus

- [x] **1. Hapus modul refund** (PRD 2.2, §6.6, §9.5; FR-STK-02; kriteria PRD 6.4 LUNAS final; design §5.1, §7.4, §7.5, §9.1, §10.1)
  - tes:
    - baru `tests/Feature/RefundRemovedTest.php`: route `refunds.*` tidak terdaftar dan URI `refund`, `transaksi/{id}/refund` → 404; halaman transaksi tidak memuat aksi refund; kotak persetujuan Dosen tidak memuat refund; `TransactionStatus` hanya `paid`, `unfunded`; `StockMovementType` tanpa `refund_restock`.
    - ubah bagian refund di `tests/Feature/PayoutTest.php`, `StockTest.php`, `PagesTest.php`.
    - **hapus `tests/Feature/RefundTest.php` — butuh izin pengguna (design §14 Q3).**
  - kode:
    - hapus: `app/Http/Controllers/RefundController.php`, `app/Services/RefundService.php`, `app/Models/Refund.php`, `app/Models/RefundItem.php`, `app/Enums/RefundStatus.php`, `resources/views/refunds/*`.
    - migrasi: `2026_11_10_000004` (hapus `transaction_items.qty_refunded`), `2026_11_10_000005` → ganti nama `..._create_reconciliation_tables.php`, hapus `refunds`, `refund_items`.
    - ubah: `app/Enums/TransactionStatus.php`, `StockMovementType.php`, `PayoutLineSource.php` (hapus `Refund`), `app/Models/Transaction.php`, `TransactionItem.php`, `app/Providers/AppServiceProvider.php` (gate `request-refund`, `decide-refund`, `pay-refund`), `routes/web.php`, `config/navigation.php`, `config/audit.php`, `app/Services/ApprovalInbox.php`, `PayoutService.php` (potongan refund), `ReportService.php`, controller `Approval`, `Transaction`, `CashierRecap`, `Dashboard`, view `approvals/index`, `cashier-recap`, `payouts/show`, `reports/index`, `transactions/index|show`, `users/form`.

## Fase 2 — Skema 15% menjadi komisi

- [x] **2. ⚑ Kalkulasi komisi & harga jual dasar di master data** (FR-MD-02, 05, 06, 07, 10; FR-STK-01 tanda terima; FR-SET-01 nilai default; PRD 5.2; design §2.1, §7.3 `products`, §7.6, TD-4)
  - tes:
    - baru `tests/Unit/PriceCalculatorTest.php`: `final = base + cold_fee`; komisi half-up dengan integer (7.000 → 1.050; 3.333 → 500; 2.500 → 375); `supplier_net = base − commission`; identitas `base = net + commission` untuk 200 nilai acak dengan seed tetap; `cold_fee_override` null mengikuti showcase.
    - ubah `tests/Unit/MoneyTest.php`, `tests/Feature/MasterDataTest.php` (field `base_selling_price`, harga akhir Rak Umum = harga dasar, Kulkas = dasar + 500; komisi & hak supplier tampil untuk Admin/Dosen).
  - kode: migrasi `000001` (`purchase_price` → `base_selling_price`), `app/Services/PriceCalculator.php`, `app/Services/Settings.php` (kunci `markup_bp` → `commission_bp`, method `commissionBp`), `app/Models/Product.php`, `Placement.php`, `database/factories/ProductFactory.php`, `tests/Pest.php` (helper), `ProductController`, `PlacementController`, `ShowcaseController` (label), view `products/*`, `placements/edit`, `showcases/form`, `suppliers/show`, `pdf/stock-receipt` (tampilkan harga jual dasar), `config/audit.php`.

- [x] **3. Pengajuan & persetujuan perubahan komisi** (FR-SET-01, PRD 4.3; design §6.4, §10.1)
  - tes: ubah `tests/Feature/SettingsTest.php`: Admin mengajukan `commission_bp` lewat `settings.commission`; ditolak jika masih ada pengajuan `requested` atau nilai sama; hanya Dosen yang bisa memutuskan lewat `approvals.commission`; Admin ditolak 403; setelah disetujui `PriceCalculator` memakai nilai baru; URI lama `pengaturan/markup` dan `persetujuan/markup/*` → 404.
  - kode: `app/Services/Settings.php` (`requestCommissionChange`, `decideChange`), `SettingController`, `ApprovalController`, `app/Services/ApprovalInbox.php`, `app/Models/SettingChangeRequest.php`, `routes/web.php`, view `settings/edit`, `approvals/index`.

- [x] **4. ⚑ Snapshot komisi di transaksi & data yang tersembunyi dari Kasir** (FR-POS-03, kriteria PRD 6.4 snapshot; NFR-02; design §7.3 `transaction_items`, §9.3)
  - tes: ubah `tests/Feature/PosTest.php`: setelah konfirmasi, `transaction_items` menyimpan `base_selling_price`, `commission_bp`, `commission_unit`, `supplier_net_unit`, `cold_fee`, `final_selling_price` sesuai contoh PRD 5.3 (total 18.500); harga yang terkunci di `pos_checkouts` tidak berubah walau komisi diubah sebelum konfirmasi (D2); respons HTML/JSON POS, struk, dan riwayat untuk Kasir **tidak memuat** kunci/nilai komisi dan hak supplier.
  - kode: migrasi `000004` (`transaction_items`: `purchase_price`, `markup_bp`, `markup_unit`, `selling_price` → kolom v2.0 + `supplier_net_unit`), `app/Models/TransactionItem.php`, `app/Services/CheckoutService.php` (isi `pos_checkouts.items` dan snapshot), `PosController`, view `pos/partials/receipt`, `transactions/show`.

## Fase 3 — POS tanpa nomor referensi & kelebihan bayar

- [x] **5. Hapus input nomor referensi** (FR-POS-05, 06, 07; FR-SET-04; PRD 2.3 no. 5; design §7.3 `pos_checkouts`, `payments`, §9.1, D11 gugur)
  - tes: ubah `tests/Feature/PosTest.php`: konfirmasi berhasil tanpa `reference_number`; field `reference_number` yang dikirim diabaikan; tidak ada lagi penolakan nomor ganda; log pembatalan tidak memuat nomor referensi. Ubah `SettingsTest.php` (pengaturan `reference_digits`, `reference_unique_days` hilang), `ReportTest.php` (LAP-01 tanpa kolom referensi), `PagesTest.php`.
  - kode: migrasi `000004` (`pos_checkouts.reference_number`, `payments.reference_number`, `payments.duplicate_approved_by`), `app/Services/CheckoutService.php` (hapus `duplicateReferences`), `app/Services/Settings.php`, `AppServiceProvider` (gate `approve-duplicate-reference`), `PosController`, `TransactionController`, `SettingController`, `app/Models/Payment.php`, `Transaction.php`, `resources/js/pos.js`, view `pos/index`, `pos/partials/receipt`, `audit/cancellations`, `transactions/show`, `settings/edit`, `tests/Pest.php` (helper), `config/audit.php`.

- [x] **6. ⚑ Tombol Nominal Pas vs Nominal Kelebihan** (FR-POS-08, PRD 9.3 langkah 5; design §4.2, §4.3, §6.1, §7.3 `overpayments`, TD-5, D3)
  - tes: tambah di `tests/Feature/PosTest.php`:
    - `mode=exact` dengan Σ pembayaran = total → LUNAS, tanpa `overpayments`.
    - `mode=exact` dengan Σ ≠ total → ditolak (422).
    - `mode=overpaid`, `received_amount` > total → LUNAS, `payments.amount = received_amount`, `overpayments.excess_amount = received − total`, status `open`.
    - `mode=overpaid` dengan `received_amount` ≤ total → ditolak.
    - kurang bayar: dua pembayaran yang jumlahnya = total → LUNAS dengan dua baris `payments`.
    - `total` selalu diambil dari `pos_checkouts`, bukan dari payload.
    - ubah `tests/Feature/ReconciliationTest.php` bagian kelebihan bayar: Admin menandai `returned` dengan bukti; Kasir 403.
  - kode: migrasi `000004` (`overpayments`: `amount` → `excess_amount`, tambah `received_amount`, UK `transaction_id`), `app/Models/Overpayment.php`, `app/Services/CheckoutService.php` (`confirm(checkout, user, mode, receivedAmount, payments)`), `PosController` (validasi), `OverpaymentController`, `resources/js/pos.js` (dua tombol + form nominal masuk, tanpa gaya baru), view `pos/index`, `overpayments/index`.

- [x] **7. Catatan transaksi yang dibuat ulang** (PRD 9.3 langkah 8, risiko laptop mati bagian 11; design §7.3 `transactions.note`, §12 no. 4)
  - tes: `tests/Feature/PosTest.php`: konfirmasi menerima `note` opsional (maks. 500 karakter) yang tersimpan di transaksi dan tampil di detail transaksi untuk Admin/Dosen.
  - kode: migrasi `000004` (`transactions.note`), `app/Models/Transaction.php`, `CheckoutService`, `PosController`, `resources/js/pos.js`, view `transactions/show`.

## Fase 4 — Rekonsiliasi lewat CSV

- [x] **8. ⚑ Algoritma pencocokan sebagai fungsi murni** (FR-REK-03 v2.1; design §8.2, TD-2)
  - tes: baru `tests/Unit/MutationMatcherTest.php` (input: daftar pembayaran & mutasi berisi id, nominal, waktu; output: pasangan, id `needs_review`, sisa):
    - klaster seimbang (10.01, 10.03 vs 10.02, 10.04) → dipasangkan urut waktu;
    - klaster tidak seimbang (2 pembayaran vs 1 mutasi) → ketiganya `needs_review`;
    - beda klaster (10.01 vs 10.30, t = 10) → tidak dipasangkan;
    - rantai yang menyambung (10.00, 10.09, 10.18) membentuk satu klaster;
    - nominal berbeda diproses terpisah;
    - selisih tepat = toleransi masih cocok, toleransi + 1 detik tidak;
    - masukan kosong.
  - kode: baru `app/Services/MutationMatcher.php` (`php artisan make:class`). Perbarui `design.md` §2.2/§8.2: matcher dipisah dari `ReconciliationService` agar bisa diuji tanpa database.

- [x] **9. Importer CSV GoPay Merchant** (FR-REK-02; design §2.1 `CsvMutationImporter`, §7.3 `recon_imports`, `bank_mutations`, §8.1, §12 no. 3, TD-1)
  - tes: baru `tests/Feature/CsvImportTest.php` dengan fixture sintetis `tests/Fixtures/gopay-sample.csv` (**bukan format asli**, menunggu Q1):
    - pemetaan kolom diterapkan (waktu WIB, nominal, status sukses);
    - baris berstatus gagal → `rows_skipped`;
    - baris rusak tidak membatalkan impor;
    - unggah ulang file yang sama → `rows_duplicate`, jumlah `bank_mutations` tetap;
    - rentang multi-hari mengisi `date_from`/`date_to`;
    - sel berawalan `=`/`+`/`-`/`@` disimpan sebagai teks;
    - pemetaan terakhir tersimpan di `csv_column_mapping`;
    - file non-CSV atau terlalu besar ditolak (422).
  - kode: migrasi `000005` (tabel `recon_imports`; `bank_mutations`: `recon_import_id`, `source`, `row_hash` UK, `mdr_fee`, `reference_number` → `merchant_ref`), baru `app/Models/ReconImport.php`, `app/Services/CsvMutationImporter.php`, validasi unggahan di `ReconciliationController` (mengikuti konvensi controller yang ada; folder `app/Http/Requests` belum ada), ubah `app/Models/BankMutation.php`, `app/Services/Settings.php` (`recon_time_tolerance_minutes`, `csv_column_mapping`).

- [x] **10. ⚑ autoMatch, pencocokan manual, tutup hari** (FR-REK-01, 03, 04, 05, 08; design §4.4, §5.2, §5.3, §6.2, §8.2, §8.3, §10.1)
  - tes: ubah/tambah `tests/Feature/ReconciliationTest.php`:
    - impor lalu `autoMatch`: klaster seimbang → `payments.recon_status = matched` dan `bank_mutations.payment_id` terisi;
    - klaster tidak seimbang → `needs_review` di kedua sisi;
    - pembayaran Nominal Kelebihan cocok dengan mutasi sebesar `received_amount`;
    - pembayaran transaksi `unfunded` tidak ikut;
    - mutasi di hari `closed` tidak diproses;
    - pencocokan manual: nominal sama berhasil; nominal beda tanpa catatan ditolak;
    - tutup hari ditolak jika ada `unreconciled`/`needs_review`; berhasil tanpa `merchant_total`;
    - route `recon.import`, `recon.imports.show`, `recon.match-all`, `recon.payment` hanya untuk Admin (Kasir & Dosen 403 untuk aksi, Dosen boleh lihat);
    - `ReconStatus` dan `MutationStatus` memuat `needs_review`.
  - kode: `app/Enums/ReconStatus.php`, `MutationStatus.php`, `app/Services/ReconciliationService.php` (`autoMatch` memakai `MutationMatcher` dalam `DB::transaction` + `lockForUpdate`, `matchManually`, aturan `close`), `ReconciliationController`, `routes/web.php`, view `recon/index`, `recon/show`, baru `recon/import-show` (minimal).

## Fase 5 — Pencairan

- [x] **11. ⚑ Perhitungan pencairan v2.0 tanpa saldo terbawa** (FR-PCR-02, 04, 05, 06; FR-REK-05, 07; PRD 5.2, 5.4; design §4.6, §6.3, §7.3 `payouts`, §7.4 `PayoutLineSource`, §7.6)
  - tes: ubah `tests/Feature/PayoutTest.php`:
    - data contoh PRD 5.4 → net A 595.000, B 272.000, C 425.000, pengelola 253.000 (komisi 228.000 + dingin 25.000), QRIS masuk 1.545.000, invarian seimbang;
    - transaksi yang pembayarannya belum `matched` ditahan dan masuk periode saat cocok;
    - TANPA_DANA yang disetujui: supplier tetap menerima haknya, pengelola berkurang sebesar klaim, invarian tetap seimbang;
    - kelebihan bayar tidak memengaruhi invarian;
    - `payout:generate` dijalankan dua kali tidak membuat data ganda;
    - pengajuan ditolak jika ada hari belum ditutup;
    - transfer dicatat → `completed` saat semua supplier > 0 dibayar; `partially_paid` jika sebagian.
  - kode: migrasi `000006` (hapus `payouts.carried_in`, `carried_out`, `payable`), `app/Enums/PayoutLineSource.php` (`base_sales`, `commission`, `cold_fee`, `unfunded`, `stock_loss`, `adjustment`, `mdr`), `app/Models/Payout.php`, `app/Services/PayoutService.php` (`generate`, `recalculate`, invarian; hapus `carriedBalances`), `PayoutController`, view `payouts/show`.

- [x] **12. Tolak penyesuaian yang membuat nilai diterima < 0** (FR-PCR-03, FR-PCR-07; design §12 no. 5)
  - tes: `tests/Feature/PayoutTest.php`: penyesuaian negatif yang membuat net supplier < 0 → 422 dan tidak tersimpan; tepat 0 diterima; penyesuaian tetap ada setelah hitung ulang; diimbangi di baris pengelola (D12); pengecekan ulang saat `submit`.
  - kode: `app/Services/PayoutService.php` (`addAdjustment`, `recalculate`, `submit`), `PayoutController`.

- [x] **13. Ganti rugi opname minus dengan dasar hak supplier** — Q2 terjawab 10 Des 2026: hak supplier (85%) (D1; design §7.3 `stock_opname_lines`, §12 no. 6)
  - tes: `tests/Feature/StockTest.php`: opname disetujui dengan selisih −2 menyimpan `supplier_net_snapshot`; `tests/Feature/PayoutTest.php`: baris `stock_loss` = 2 × hak supplier per unit di supplier (+) dan pengelola (−), invarian seimbang.
  - kode: migrasi `000003` (`purchase_price_snapshot` → `supplier_net_snapshot`), `app/Models/StockOpnameLine.php`, `app/Services/StockService.php`, `PayoutService`, view `stock/opnames/show`.
  - Jika Q2 memilih 100% harga dasar, nama kolom dan nilai di tes diganti; struktur task tetap.

## Fase 6 — Laporan, dashboard, audit

- [x] **14. Laporan PDF & CSV sesuai v2.0** (PRD 7.1: LAP-01, 02, 03, 04, 08; FR-LAP-01..04)
  - tes: ubah `tests/Feature/ReportTest.php`:
    - LAP-01: kolom harga jual akhir, tanpa nomor referensi; versi Kasir tanpa komisi;
    - LAP-02: harga jual dasar, komisi per unit, total komisi, biaya dingin terpisah, MDR, TANPA_DANA, margin bersih; tanpa kolom refund/markup;
    - LAP-03: rekening/e-wallet, tanpa saldo terbawa, cek invarian;
    - LAP-04: total penjualan dasar, potongan komisi, hak bersih, penyesuaian, diterima;
    - CSV memakai BOM UTF-8 dan pemisah dari pengaturan; nilai berawalan `=`/`+`/`-`/`@` diberi prefix `'`.
  - kode: `app/Services/ReportService.php`, `ReportController`, view `pdf/report`, `pdf/layout`, `reports/index`.

- [x] **15. Dashboard & daftar aksi audit** (FR-DSB-01; FR-AUD-01)
  - tes: ubah `tests/Feature/DashboardTest.php` (kartu "Komisi" menggantikan "Markup"); tambah di test terkait bahwa impor CSV, pencocokan manual, pengembalian kelebihan bayar, dan pengajuan/keputusan komisi tercatat di `audit_logs` dengan nama aksi yang terdaftar di `config/audit.php`.
  - kode: `DashboardController`, view `dashboard`, `config/audit.php`, `resources/views/audit/*` (label aksi).

## Fase 7 — Data demo & penutup

- [x] **16. Seeder demo sesuai contoh PRD v2.0** (PRD 5.3, 5.4)
  - tes: baru `tests/Feature/DemoSeederTest.php`: setelah `DemoSeeder` dan rekonsiliasi semua pembayaran, draf pencairan periode contoh menghasilkan angka PRD 5.4.
  - kode: `database/seeders/DemoSeeder.php`, `database/factories/*`. Pastikan `php artisan migrate:fresh --seed` berjalan di MySQL lokal.

- [ ] **17. Bersih-bersih & verifikasi akhir**
  - Cari sisa istilah lama di kode (bukan di riwayat dokumen): `grep -rniE "markup|purchase_price|refund|reference_number|carried" app routes resources database config tests` → kosong, kecuali yang sengaja dipertahankan dan dijelaskan.
  - Jalankan seluruh suite, `pint`, `composer analyse`, `npm run build`, `php artisan route:list --except-vendor` (bandingkan dengan design §10.1).
  - Cek manual di browser (≈1280px): alur POS Nominal Pas/Kelebihan, impor CSV contoh, tutup hari, draf & persetujuan pencairan.
  - Perbarui `README.md` (peta modul tanpa refund, akun demo), dan `design.md` bila ada penyimpangan.
  - Laporan akhir: tes yang ditambah, hasil run, file diubah, dan **yang belum terverifikasi** (format CSV asli, render Mermaid, tampilan UI, performa impor besar).

---

## Di luar cakupan tasks ini
- Rombakan UI/visual (dokumen terpisah nanti), termasuk mengganti `FoundationTest`.
- Showcase berbayar, portal Supplier/Pemilik Showcase, dan fitur S/C di PRD 12.2–12.3.
- Push/merge ke `origin` dan deploy (hosting belum ditentukan).

## Ketergantungan pada pertanyaan terbuka (design §14)
| Pertanyaan | Task terdampak | Bisa mulai tanpa jawaban? |
|---|---|---|
| Q1 contoh CSV asli GoPay | 9, 10 | Ya, dengan fixture sintetis; pemetaan default disesuaikan setelah file asli ada |
| Q2 dasar ganti rugi opname | 13 | Terjawab 10 Des 2026: hak supplier (85%) |
| Q3 izin hapus `RefundTest.php` | 1 | Tidak; dibutuhkan sebelum task 1 selesai |
| Q4 toleransi waktu | 8, 10 | Ya; nilai default 10 menit bisa diubah lewat pengaturan |
