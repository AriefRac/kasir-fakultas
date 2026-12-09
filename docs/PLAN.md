# PLAN: Aplikasi Kasir Titip Jual (Inkubasi FST)

> **Usang sejak PRD v2.0 (3 Desember 2026).** Dokumen ini disusun untuk PRD v1.9 (markup, refund, nomor referensi, saldo terbawa). Acuan teknis sekarang ada di `docs/design.md`, dan daftar tugas akan ada di `tasks.md`. Keputusan D# yang masih berlaku dirangkum di `docs/design.md` §1. Isi di bawah ini tidak diubah dan disimpan sebagai riwayat.

| | |
|---|---|
| **Versi** | 1.0 (draf untuk review) |
| **Tanggal** | 10 November 2026 |
| **Acuan** | `docs/PRD.md` v1.9, `docs/design.md` v1.3, `docs/design-map.md` (PRD 1.9) |

## 0. Temuan saat membaca PRD dan desain

### Kontradiksi
| # | Temuan | Diselesaikan di |
|---|---|---|
| K1 | PRD bagian 10: harga/stok/nominal divalidasi ulang di server saat konfirmasi, padahal FR-STK-05 bilang transaksi tidak diblokir setelah pembeli membayar. Belum diatur juga kalau harga berubah antara Bayar dan konfirmasi. | D2 |
| K2 | Invarian 5.2 tidak memasukkan kelebihan bayar (FR-POS-08) dan penyesuaian manual pencairan, sehingga bisa tidak seimbang. | D3, D12 |
| K3 | FR-REK-07: TANPA_DANA boleh sebagian, padahal dimodelkan sebagai status transaksi. | D4 |
| K4 | FR-REK-08 (M) mewajibkan Admin melihat log pembatalan, padahal pencarian audit log (FR-AUD-02, LAP-09) opsional. | D13 |
| K5 | Rusak/kedaluwarsa yang diinput Admin tidak diverifikasi siapa pun, sedangkan opname yang diinput Admin harus disetujui Dosen. | D14 |
| K6 | design.md hanya untuk desktop (≥1280px), padahal NFR-07 dan alur 9.2/9.4 menyebut Admin dan Dosen memakai HP. | D9 |
| K7 | design.md masih memuat hitung mundur (sisa batas waktu bayar yang dihapus di PRD 1.7); tahap pencairan di desain tidak sama dengan status di PRD. | D19 |
| K8 | "Dosen Pengawas hanya satu orang", tetapi FR-AUTH-03 punya alur menyetujui akun Dosen baru oleh Dosen aktif. | D6 |

### Ambiguitas
| # | Temuan | Diselesaikan di |
|---|---|---|
| A1 | Siapa menanggung barang rusak, hilang, atau selisih opname (13.1.1). | D1 |
| A2 | Bolehkah Admin me-reset password akun Dosen. | D5 |
| A3 | Data buatan Dosen (FR-MD-09): bisa dijual sebelum ditinjau Admin? | D7 |
| A4 | Cakupan riwayat dan refund untuk Kasir. | D8 |
| A5 | Keunikan no. referensi dan alur "Admin yang memutuskan". | D11 (sementara), O2 |
| A6 | Rekonsiliasi MVP tanpa impor CSV; hari tanpa transaksi. | O1, D10 |
| A7 | Perubahan biaya dingin showcase: ikut ke penempatan atau tidak. | D15 |
| A8 | Menu Dosen belum didefinisikan; letak POS di menu Admin belum jelas. | D16 |
| A9 | Akun portal di MVP. | D17 |
| A10 | Siapa yang memutuskan barang refund layak jual. | D18 |


## 1. Acuan & cara pakai
- Sumber: PRD v1.9, design.md v1.3, design-map (PRD 1.9). Jika PLAN.md berbeda dengan PRD, keputusan di §2 yang berlaku sampai PRD dinaikkan versinya.
- Setiap milestone selesai jika semua AC-nya punya test Pest yang lulus, plus `pint --test` dan `phpstan` bersih.
- Penamaan: tabel/kolom/kode dalam bahasa Inggris (konvensi Laravel); teks layar bahasa Indonesia. Enum disimpan sebagai string + PHP backed enum.

## 2. Keputusan hasil wawancara (10 Nov 2026)
| # | Topik | Keputusan | Ubah PRD? |
|---|---|---|---|
| D1 | Kerugian barang (13.1.1) | Rusak/kedaluwarsa ditanggung supplier (tidak dibayar). Hilang/selisih opname minus ditanggung pengelola: supplier dibayar harga beli, pendapatan pengelola berkurang. | Ya, 13.1.1 → keputusan, rumus 5.2 |
| D2 | Konfirmasi setelah bayar (K1) | Saat Bayar, server membuat `pos_checkouts` yang mengunci harga & total. Konfirmasi memakai harga terkunci dan tetap tersimpan walau stok jadi minus. | Ya, bagian 10 |
| D3 | Kelebihan bayar (K2) | Dicatat sebagai utang ke pembeli (`overpayments`), di luar invarian seperti dana belum teridentifikasi. | Ya, invarian 5.2 |
| D4 | TANPA_DANA sebagian (K3) | Tabel `unfunded_claims` bernominal. Status transaksi TANPA_DANA hanya jika nominal = total. | Ya, model data |
| D5 | Reset password Dosen | Admin boleh me-reset, tercatat di audit log, Dosen wajib ganti password saat login. | Ya, 4.3 (catatan risiko) |
| D6 | Jumlah Dosen (K8) | Satu Dosen aktif. Akun Dosen baru dibuat Admin, disetujui Dosen aktif, lalu Dosen lama otomatis nonaktif (serah terima). | Ya, 4.3 |
| D7 | Data buatan Dosen (FR-MD-09) | Tidak perlu ditinjau Admin; langsung aktif. Kolom `ditinjau_oleh` dihapus. | Ya, FR-MD-09, model data |
| D8 | Riwayat & refund Kasir | Kasir hanya melihat dan mengajukan refund untuk transaksinya sendiri, termasuk pencarian no. referensi. | Tidak (memperjelas) |
| D9 | Mobile (K6) | Responsif: login, kotak persetujuan Dosen, tambah supplier/produk/penempatan. Layar lain desktop ≥1280px. | design.md §4 |
| D10 | Hari tanpa transaksi | Tetap ditutup manual oleh Admin per tanggal (total merchant boleh Rp0), karena jadwal buka akhir pekan belum pasti. | Tidak |
| D11 | No. referensi (sementara) | Ditolak jika sama dengan pembayaran dalam N hari terakhir (setting `reference_unique_days`, default 90). Jika memang bentrok, Admin mengizinkan lewat login Admin di layar kasir (tercatat). Bisa diubah nanti. | Ya, FR-POS-05 (sementara) |

Keputusan yang saya ambil sendiri (silakan dikoreksi saat review):
| # | Topik | Keputusan |
|---|---|---|
| D12 | Penyesuaian manual pencairan (K2) | Setiap penyesuaian supplier punya lawan di pendapatan pengelola (koreksi + mengurangi pengelola, potongan − menambah), sehingga invarian tetap seimbang. |
| D13 | Log pembatalan POS (K4) | Layar "Log pembatalan kasir" (filter audit log aksi `pos.cancelled`) dibuat di M7 karena FR-REK-08 wajib. Pencarian audit log umum tetap opsional. |
| D14 | Rusak/kedaluwarsa input Admin (K5) | Langsung terverifikasi (uang pengelola tidak keluar karena D1: ditanggung supplier). Tercatat di audit log. |
| D15 | Biaya dingin (A7) | `placements.cold_fee_override` nullable; null = ikut biaya dingin showcase. Mengubah showcase berlaku ke penempatan tanpa override, untuk penjualan setelahnya. |
| D16 | Menu (A8) | Admin punya menu "Kasir" (POS) di grup Operasional. Menu Dosen: Persetujuan, Rekap kasir, Stok (lihat), Master data (tambah), Pencairan (lihat), Laporan, Audit log. |
| D17 | Akun portal (A9) | Tidak dibuat di MVP. Enum `account_type=portal` disiapkan; login akun portal menampilkan halaman coming soon. |
| D18 | Refund layak jual (A10) | Pengaju mencentang "kembalikan ke stok" per item; Dosen melihatnya saat menyetujui. Stok bertambah saat refund disetujui. |
| D19 | Sisa desain lama (K7) | Hitung mundur dihapus dari design.md; tahap pencairan disamakan dengan status PRD. |

Keputusan terbuka (tidak menghalangi milestone sebelum M7):
- **O1 Rekonsiliasi MVP**: checklist per transaksi atau total harian. Wajib diputuskan sebelum M7.
- **O2** Aturan final no. referensi (D11 sementara).
- **O3** Pertanyaan terbuka PRD 13.2–13.8 lainnya (settlement, MDR, CSV merchant).

Backlog di luar MVP (dari wawancara): satu sesi kasir aktif per tempat (akun kasir lain tidak bisa login saat ada yang aktif); aplikasi desktop di komputer kasir.

## 3. Milestone
Urutan mengikuti PRD 12.1. Kotak persetujuan Dosen (SCR-21) dibangun bertahap: tiap milestone yang punya persetujuan menambah tab-nya.

**M0 Fondasi** (scaffold, tooling, kerangka UI)
- Laravel 13 tanpa starter kit, Pest, MySQL; test pakai sqlite in-memory. Pint, Larastan level 5, Boost, CLAUDE.md, `.claude/settings.json` (deny `.env`, hook Pint).
- Tailwind v4 `@theme` dari design.md, font, layout sidebar Admin/Kasir/Dosen, komponen Blade (tombol, chip, kartu, modal 4 jenis, input rupiah), paket Lucide.
- Helper `Money::format()` (`Rp16.600`), format waktu WIB; trait/servis audit log; enum dasar.
- AC:
  - `php artisan test`, `vendor/bin/pint --test`, `composer analyse` lulus di CI lokal.
  - `Money::format(16600) === 'Rp16.600'`; `Money::format(0) === 'Rp0'`.
  - `config('app.timezone') === 'Asia/Jakarta'`.
  - Model `AuditLog` tidak bisa di-update/di-delete (melempar exception).
  - Tidak ada kelas warna bawaan Tailwind (`purple-`, `gray-`, dst.) dan tidak ada hex di `resources/views` (test grep).

**M1 Login & akun** (FR-AUTH-01–04, D5, D6, D17)
- AC:
  - Login dengan username atau email berhasil; password salah ditolak; akun `inactive`/`pending_approval` ditolak.
  - Kasir dengan `active_until` < hari ini ditolak saat login, dan job harian menonaktifkannya.
  - Membuat akun kasir tanpa NIM atau masa aktif gagal validasi; akun Dosen tanpa NIDN/NIP gagal.
  - Akun Dosen baru berstatus `pending_approval`; setelah disetujui Dosen aktif, akun baru aktif dan Dosen lama `inactive`.
  - Admin tidak bisa menonaktifkan Dosen aktif secara langsung (403).
  - Reset password oleh Admin (termasuk Dosen) mengisi `must_change_password`; pengguna dialihkan ke ganti password sampai diganti; audit log `user.password_reset` tercatat.
  - Kasir/Dosen membuka halaman kelola akun → 403.
  - Login akun portal → halaman coming soon, semua rute lain 403.

**M2 Master data & harga jual** (FR-MD-01, 02, 04–07, 09, 10; D7, D15)
- AC:
  - Harga jual = harga beli + round_half_up(harga beli × markup_bp / 10000) + biaya dingin; contoh 2.333 → markup 350; tabel 5.2 cocok (5.750, 2.875, 4.600, 5.100).
  - Seeder membuat showcase Rak Umum (dingin 0) dan Kulkas (dingin 500) milik pengelola.
  - Tambah produk dengan dua showcase dicentang → dua penempatan; Kulkas memakai biaya dingin showcase.
  - Penempatan aktif kedua untuk pasangan produk-showcase yang sama ditolak (constraint DB + validasi).
  - Showcase dengan stok atau penempatan aktif tidak bisa dinonaktifkan.
  - Dosen bisa menambah supplier/produk/penempatan baru (langsung aktif), tidak bisa mengubah data yang ada atau harga beli (403).
  - Dosen tidak bisa membuat penempatan untuk supplier dengan `identity_number` sama dengan miliknya (403).
  - Kasir tidak bisa mengakses halaman master data; respons JSON pencarian produk kasir tidak memuat `purchase_price`/markup.
  - Perubahan harga beli/biaya dingin tercatat di audit log dengan nilai sebelum/sesudah.

**M3 Pengaturan** (FR-SET-01–05)
- AC:
  - Admin mengubah setting biasa langsung tersimpan + audit log.
  - Admin mengajukan markup baru → `setting_change_requests` pending; harga jual belum berubah.
  - Dosen menyetujui → markup berlaku sejak `approved_at`; harga jual semua penempatan ikut berubah. Admin tidak bisa menyetujui (403).
  - `reference_digits` default 6, `reference_unique_days` default 90, cutoff pencairan default Jumat 00.00.

**M4 Stok** (FR-STK-01–06, 08; D1, D14)
- AC:
  - Barang masuk menambah `placements.stock` dan membuat `stock_movements` IN; PDF tanda terima versi Kasir tidak memuat harga beli, versi Admin memuat.
  - Pindah stok antar-penempatan produk yang sama: total stok produk tetap; ke produk lain ditolak.
  - Rusak/kedaluwarsa input Kasir berstatus `pending`, stok belum berkurang; setelah Admin verifikasi stok berkurang. Input Admin langsung `verified`.
  - Opname Kasir disetujui Admin; opname Admin disetujui Dosen; Admin tidak bisa menyetujui opname miliknya sendiri.
  - Opname disetujui: stok = hitungan fisik; baris selisih minus menyimpan snapshot harga beli (bahan D1 di pencairan).
  - `placements.stock` selalu sama dengan Σ `stock_movements.qty` yang efektif (test invarian).

**M5 POS** (FR-POS-01–08, FR-KSR-01, FR-STK-05; D2, D3, D11)
- AC:
  - Bayar membuat `pos_checkouts` (harga terkunci, total dihitung server). Kasir dengan checkout `open` tidak bisa membuat yang kedua (409).
  - Bayar ditolak jika qty > stok, kecuali setting `allow_negative_stock`.
  - Konfirmasi dengan no. referensi menyimpan transaksi LUNAS, nomor `TRX-YYYYMMDD-NNNN` berurutan tanpa celah (termasuk saat dua konfirmasi bersamaan), item snapshot, payment, dan mengurangi stok penempatan yang dipilih, walau jadi minus.
  - Nilai harga/total dari request diabaikan; harga berubah setelah Bayar tidak memengaruhi transaksi.
  - No. referensi yang dipakai dalam 90 hari ditolak; dengan izin Admin (kredensial Admin) diterima dan tercatat di audit log.
  - Jumlah digit no. referensi ≠ setting ditolak.
  - Pembayaran kurang: payment kedua dalam transaksi yang sama; konfirmasi hanya jika Σ payment ≥ total. Lebih: selisih tercatat di `overpayments`.
  - Batalkan setelah Bayar tanpa alasan ditolak; dengan alasan → checkout `cancelled`, audit log berisi kasir, isi keranjang, total, no. referensi.
  - Struk menampilkan nomor, waktu, kasir, "Nama · Showcase (dingin)", total, no. referensi; tidak ada harga beli.
  - Kasir melihat riwayat hanya miliknya; rekap per kasir hanya Admin/Dosen.

**M6 Refund** (FR-RFD-01–05; D8, D18)
- AC:
  - Kasir mengajukan refund hanya untuk transaksinya (403 untuk milik kasir lain); Admin untuk semua.
  - Qty refund melebihi qty tersisa ditolak; nilai = harga jual snapshot × qty.
  - Hanya Dosen yang bisa menyetujui/menolak; disetujui → `qty_refunded` bertambah, status DIREFUND_SEBAGIAN/DIREFUND, stok kembali hanya untuk item bercentang.
  - Admin mencatat transfer + bukti → status `paid`.
  - Refund disetujui sebelum periode diajukan masuk periode itu; setelahnya menjadi penyesuaian negatif periode berikutnya.

**M7 Rekonsiliasi** (FR-REK-01, 04–08; D4, D10, D13) — **mulai setelah O1 diputuskan**
- AC (yang tidak bergantung O1):
  - Setiap tanggal punya `reconciliation_days`; tanggal belum ditutup → periode tidak bisa diajukan.
  - Transaksi belum cocok tidak masuk pencairan sampai cocok, lalu masuk periode saat cocok.
  - Mutasi tanpa transaksi tersimpan sebagai `unidentified`, tidak dicairkan dan bukan pendapatan.
  - TANPA_DANA: Admin mengusulkan nominal (≤ total), Dosen menyetujui; stok tidak kembali; nominal = total → status transaksi TANPA_DANA.
  - Log pembatalan kasir bisa difilter berdasarkan nominal dan rentang waktu.
  - LAP-08 menandai transaksi yang dilayani Admin dan transaksi kasir atas barang supplier dengan `identity_number` sama.

**M8 Pencairan Jumat** (FR-PCR-01–07, 12, 13; D1, D12)
- AC:
  - Job Jumat 00.05 membuat `PCR-YYYYMMDD` untuk periode Jumat 00.00–Kamis 23.59.59; dijalankan dua kali tidak membuat data ganda.
  - Angka contoh 5.4 menghasilkan supplier A 590.000, B 320.000, C 400.000, markup 196.500, dingin 25.000.
  - Kehilangan stok (opname minus disetujui) dibayar ke supplier dan mengurangi pendapatan pengelola.
  - Diterima < 0 → dibayar 0, sisanya saldo terbawa ke periode berikutnya.
  - Hitung ulang mempertahankan penyesuaian manual; penyesuaian tanpa alasan ditolak.
  - Pengajuan ditolak jika invarian tidak seimbang atau ada tanggal belum ditutup.
  - Dosen menyetujui/menolak; jika Dosen juga penerima (identity_number sama dengan supplier di periode itu), catatan wajib. Setelah disetujui, payout tidak bisa diubah (update melempar exception).
  - Rekening disnapshot saat disetujui; `bank_changed` true jika berbeda dari periode lalu; perbaikan rekening setelah disetujui butuh persetujuan Dosen.
  - Status SELESAI jika semua payout supplier > 0 sudah dibayar; selain itu DIBAYAR_SEBAGIAN.

**M9 Laporan** (FR-LAP-01–04; LAP-01–04, LAP-08)
- AC:
  - Setiap laporan bisa diunduh PDF dan CSV; CSV UTF-8 BOM, pemisah dari setting, angka tanpa pemisah ribuan, tanggal ISO.
  - Nama file `<ID>_<nama>_<filter>_<YYYYMMDD>.<ext>`.
  - Kasir hanya bisa LAP-01 miliknya, tanpa kolom harga beli/markup; laporan lain 403.
  - LAP-03/04 untuk periode DISETUJUI dibaca dari snapshot payout; mengubah harga beli setelahnya tidak mengubah isi.
  - PDF periode belum disetujui memuat watermark DRAF.

**M10 Audit log & penutup** (FR-AUD-01)
- AC: setiap aksi di daftar FR-AUD-01 menghasilkan satu baris audit log berisi user, aksi, sebelum/sesudah, IP (test per aksi). Backup harian terjadwal (NFR-06).

## 4. Skema database
Tipe: uang `unsignedBigInteger` (kecuali kolom bertanda `signed` = `bigInteger`), persen basis poin `unsignedSmallInteger`, waktu `timestamp` WIB. Semua tabel punya `id` dan `timestamps` kecuali disebut lain.

**Akun**
- `users`: name, username (unique), email (unique, null), password, pin (null), account_type (operational|portal), role (admin|dosen|kasir, null untuk portal), identity_number (null, index, tidak unik), active_until (date, null), status (pending_approval|active|inactive), must_change_password (bool), approved_by (FK users, null), approved_at, password_reset_by (null), last_login_at, remember_token.

**Master data**
- `suppliers`: code (unique), name, type (civitas|external), identity_number (null, index), phone, email, user_id (FK users, null, portal), status, created_by.
- `supplier_bank_accounts`: supplier_id, bank_name, account_number, account_holder, valid_from, valid_to (null = berlaku), created_by. Riwayat untuk FR-PCR-12.
- `products`: code (unique), name, supplier_id, purchase_price, category (null), status (active|inactive), photo_path (null), created_by.
- `showcase_owners`: type (individual|organization), name, category, identity_or_unit_code, status. MVP satu baris "Pengelola". (Rekening & `showcase_owner_users` ditambah di tahap showcase berbayar.)
- `showcases`: code (unique), name, type (general_shelf|fridge|cabinet), location, owner_id, capacity (null), cold_fee, status.
- `placements`: product_id, showcase_id, cold_fee_override (null), showcase_fee (null, ditunda), billing_mode (null, ditunda), stock (signed int), starts_at, ends_at (null), status (active|ended), active_flag (generated: 1 jika active, null jika tidak), created_by. Unique (product_id, showcase_id, active_flag).

**Stok**
- `stock_receipts`: code (unique), supplier_id, received_by, received_at, note. Tanda terima titip.
- `stock_movements`: placement_id, type (in|sale|refund_restock|transfer_out|transfer_in|return_to_supplier|damaged|expired|opname_adjust), qty (signed), expiry_date (null), reference_type/reference_id (morph, null), note, user_id, status (pending|verified|rejected), verified_by (null), verified_at, occurred_at. Hanya `verified` yang memengaruhi `placements.stock`.
- `stock_opnames`: showcase_id, counted_by, status (submitted|approved|rejected), approved_by (null), approved_at, note.
- `stock_opname_lines`: stock_opname_id, placement_id, system_qty, counted_qty, difference (signed), purchase_price_snapshot, payout_period_id (null, diisi saat masuk pencairan untuk selisih minus).

**POS**
- `pos_checkouts` (uuid PK): user_id, items (json: placement_id, qty, harga terkunci per komponen), total, status (open|confirmed|cancelled), cancel_reason (null), locked_at, closed_at. Unique parsial: satu `open` per user (generated column).
- `transactions`: number (unique, `TRX-YYYYMMDD-NNNN`), pos_checkout_id (unique), cashier_id, total, status (paid|partially_refunded|refunded|unfunded), paid_at, payout_period_id (null), served_by_admin (bool), self_supplied (bool).
- `daily_sequences`: date (PK), last_number. Dikunci `lockForUpdate` saat membuat nomor TRX.
- `transaction_items`: transaction_id, placement_id, product_id, supplier_id, showcase_id, owner_id, product_name, showcase_name, is_cold, purchase_price, markup_bp, markup_unit, cold_fee, selling_price, qty, subtotal, showcase_fee (null), billing_mode (null), qty_refunded.
- `payments`: transaction_id, amount, reference_number (index), confirmed_by, confirmed_at, duplicate_approved_by (null), recon_status (unreconciled|matched|no_mutation).
- `overpayments`: transaction_id, amount, buyer_contact (null), status (open|returned), returned_by, returned_at, proof_path.

**Refund & kerugian**
- `refunds`: code (unique), transaction_id, total, reason, requested_by, status (requested|approved|rejected|paid), decided_by, decided_at, decision_note, paid_by, paid_at, proof_path, payout_period_id (null).
- `refund_items`: refund_id, transaction_item_id, qty, amount, restock (bool).
- `unfunded_claims`: transaction_id, amount, reason, proposed_by, status (proposed|approved|rejected), decided_by, decided_at, payout_period_id (null).

**Rekonsiliasi** (sementara, menunggu O1)
- `reconciliation_days`: date (unique), merchant_total, system_total, status (open|closed), closed_by, closed_at, note.
- `bank_mutations`: date, occurred_at, amount, reference_number, raw_data (json, null), payment_id (null, unique), status (matched|unidentified|returned), note, created_by.

**Pencairan**
- `payout_periods`: code (unique), starts_at, ends_at, pay_date, status (draft|submitted|approved|partially_paid|completed; ditolak → kembali draft + `rejection_note`), submitted_by/at, approved_by/at, decision_note, conflict_note, recalculated_at.
- `payout_adjustments`: payout_period_id, supplier_id, amount (signed), reason, created_by. Bertahan saat hitung ulang.
- `payouts`: payout_period_id, recipient_type (supplier|manager), supplier_id (null untuk pengelola), gross, deductions, adjustments (signed), carried_in (signed), net (signed), payable, carried_out, bank_name/account_number/account_holder (snapshot), bank_changed (bool), transfer_fee, status (unpaid|paid|failed), proof_path, paid_at. Unique (payout_period_id, recipient_type, supplier_id).
- `payout_lines`: payout_id, source (purchase_price|markup|cold_fee|refund|unfunded|stock_loss|adjustment|carry|mdr), reference_type/reference_id, amount (signed), description.
- `bank_account_corrections`: payout_id, bank_name, account_number, account_holder, reason, requested_by, status (requested|approved|rejected), decided_by, decided_at.

**Sistem**
- `settings`: key (PK), value (json), updated_by.
- `setting_change_requests`: key, old_value, new_value, requested_by, status, decided_by, decided_at, effective_at.
- `audit_logs`: user_id (null), action, auditable_type, auditable_id, before (json), after (json), ip, user_agent, created_at (tanpa updated_at). Hanya insert.

Invarian (revisi dari 5.2 dengan D1, D3, D4, D12):
`Σ QRIS masuk (tanpa overpayment & unidentified) − Σ refund = Σ net supplier + pendapatan pengelola + Σ perubahan saldo terbawa`, dengan `pendapatan pengelola = markup + dingin − MDR − unfunded − stock_loss − Σ adjustments supplier`.

## 5. Otorisasi
Diperiksa di server lewat Policy (satu per model) + Gate untuk aksi non-model. Middleware `role:` hanya untuk mengelompokkan rute; keputusan akhir tetap di Policy.

| Aksi | Admin | Dosen | Kasir | Policy |
|---|---|---|---|---|
| Buat/ubah/nonaktifkan akun kasir & admin | ✔ (bukan dirinya untuk nonaktif) | - | - | UserPolicy |
| Buat akun Dosen | ✔ (pending) | - | - | UserPolicy |
| Setujui akun Dosen (serah terima) | - | ✔ Dosen aktif | - | UserPolicy@approve |
| Nonaktifkan Dosen aktif | - (hanya lewat serah terima/artisan) | - | - | UserPolicy |
| Reset password (termasuk Dosen) | ✔ + audit | - | - | UserPolicy@resetPassword |
| Tambah supplier/produk/penempatan | ✔ | ✔ (bukan untuk dirinya sendiri) | - | SupplierPolicy, ProductPolicy, PlacementPolicy |
| Ubah supplier/produk/penempatan, harga beli | ✔ | - | - | sama |
| Lihat harga beli & markup | ✔ | 👁 | - | Gate `view-cost` |
| Kelola showcase | ✔ | 👁 | - | ShowcasePolicy |
| Barang masuk, pindah, retur | ✔ | 👁 | ✔ | StockMovementPolicy |
| Rusak/kedaluwarsa | ✔ (langsung verified) + verifikasi input Kasir | 👁 | ✔ input (pending) | StockMovementPolicy@verify |
| Opname input | ✔ | - | ✔ | StockOpnamePolicy |
| Opname setujui | ✔ input Kasir | ✔ input Admin | - | StockOpnamePolicy@approve (penyetuju ≠ penginput) |
| POS: Bayar, konfirmasi, batalkan | ✔ miliknya | - | ✔ miliknya | PosCheckoutPolicy |
| Izinkan no. referensi duplikat | ✔ (kredensial Admin) | - | - | Gate `approve-duplicate-reference` |
| Lihat riwayat transaksi | semua | semua | miliknya | TransactionPolicy@view |
| Ajukan refund | semua transaksi | - | transaksinya | RefundPolicy@create |
| Setujui/tolak refund | - | ✔ | - | RefundPolicy@decide |
| Catat transfer refund | ✔ | - | - | RefundPolicy@pay |
| Kelebihan bayar: tandai dikembalikan | ✔ | 👁 | - | OverpaymentPolicy |
| Rekonsiliasi & tutup hari | ✔ | 👁 | - | Gate `reconcile` |
| Usulkan / setujui TANPA_DANA | usulkan | setujui | - | UnfundedClaimPolicy |
| Draf pencairan, penyesuaian, ajukan | ✔ | 👁 | - | PayoutPeriodPolicy |
| Setujui/tolak pencairan | - | ✔ (catatan wajib jika konflik) | - | PayoutPeriodPolicy@decide |
| Catat transfer pencairan, biaya transfer | ✔ | 👁 | - | PayoutPolicy |
| Koreksi rekening setelah disetujui | ajukan | setujui | - | BankAccountCorrectionPolicy |
| Pengaturan (selain markup) | ✔ | 👁 | - | SettingPolicy |
| Ubah markup | ajukan | setujui | - | SettingChangeRequestPolicy |
| Rekap kasir | ✔ | ✔ | - | Gate `view-cashier-recap` |
| Laporan | semua | semua | LAP-01 miliknya | ReportPolicy |
| Audit log & log pembatalan kasir | ✔ | ✔ | - | AuditLogPolicy |
| Akun portal | - | - | - | semua rute 403, hanya coming soon |

Aturan lintas:
- Admin tidak pernah lolos aksi `decide`/`approve` milik Dosen, apa pun kondisinya (test negatif per aksi).
- Akun nonaktif atau kasir lewat masa aktif ditolak di middleware pada setiap request, tidak hanya saat login.
- "Dirinya sendiri" ditentukan dari `users.identity_number` = `suppliers.identity_number`.
- Respons ke Kasir tidak pernah memuat `purchase_price`, `markup_*`, atau rekening (diuji di level HTTP).

## 6. Perubahan dokumen lain yang perlu menyusul
- PRD → v1.10: D1–D7, D11, invarian revisi, model data (§4 di atas).
- design.md: D9 (layar responsif), D16 (menu Dosen & Kasir di menu Admin), D19.
- design-map: layar baru "Log pembatalan kasir" (D13), menu Dosen.
