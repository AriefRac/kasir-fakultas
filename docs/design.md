# System Design Document: Aplikasi Kasir Titip Jual (Inkubasi FST)

| | |
|---|---|
| **Versi** | 2.1 (System Design — Kiro SDD) |
| **Tanggal** | 5 Desember 2026 |
| **Acuan** | `docs/PRD.md` v2.1 |
| **Status** | Draf untuk ditinjau sebelum masuk ke `tasks.md` |

### Riwayat perubahan
| Versi | Perubahan |
|---|---|
| 2.0 | Dokumen desain teknis pertama untuk PRD v2.0 (arsitektur, ERD relasi, delta skema, 3 sequence diagram, TD-1..5). Menggantikan design system visual tema C. |
| 2.1 | Ditambah: use case, flow bisnis per proses, state diagram, class diagram, ERD berkolom + kamus data + enum, algoritma rekonsiliasi, matriks otorisasi, daftar route & job. TD-2 diganti (pasangkan urut jika jumlah sama). Ditambah TD-6 (ubah migrasi lama) dan TD-7 (aturan visual lama usang). |

---

## Daftar isi
1. [Overview](#1-overview)
2. [Arsitektur & komponen](#2-arsitektur--komponen)
3. [Use case](#3-use-case)
4. [Flow bisnis per proses](#4-flow-bisnis-per-proses)
5. [State diagram](#5-state-diagram)
6. [Sequence diagram](#6-sequence-diagram)
7. [Model data](#7-model-data)
8. [Algoritma rekonsiliasi](#8-algoritma-rekonsiliasi)
9. [Otorisasi](#9-otorisasi)
10. [Route & job terjadwal](#10-route--job-terjadwal)
11. [Keputusan teknis](#11-keputusan-teknis)
12. [Security, error handling & edge case](#12-security-error-handling--edge-case)
13. [Strategi pengujian](#13-strategi-pengujian)
14. [Pertanyaan terbuka](#14-pertanyaan-terbuka)

Label di dokumen ini: **(baru v2.0)** = belum ada di kode, **(dihapus v2.0)** = ada di kode dan akan dihapus, **(ubah v2.0)** = ada di kode dan diganti. Tanpa label = sudah ada di kode dan tetap.

---

## 1. Overview

Dokumen ini menerjemahkan `docs/PRD.md` v2.1 menjadi rancangan teknis: arsitektur, use case, flow bisnis, state, sequence, model data (ERD + kamus data), algoritma rekonsiliasi, otorisasi, route, keputusan teknis, edge case, dan strategi test. Setelah disetujui, isinya dipecah menjadi daftar tugas di `tasks.md`.

> **Ruang lingkup dokumen.** Dokumen ini hanya berisi **desain teknis**. Desain visual/UI sedang dirombak dan akan didokumentasikan terpisah. **Aturan visual lama di kode tidak lagi menjadi acuan**: token `@theme` di `resources/css/app.css`, komponen Blade tema C, dan `tests/Feature/FoundationTest.php` (yang menolak hex dan palet bawaan Tailwind di view). Kode tersebut dibiarkan apa adanya sampai rombakan UI dimulai (TD-7).

### Tujuan arsitektur
1. **Selaras dengan PRD v2.1.** Tiga perubahan inti:
   - Modul **refund dihapus**. Transaksi `LUNAS` bersifat final.
   - **15% menjadi komisi**, bukan markup. Supplier menentukan harga jual dasar, pembeli membayar harga dasar + biaya dingin (Kulkas), supplier menerima 85% saat pencairan Jumat dari **GoPay** pengelola, dan **tidak ada saldo terbawa**.
   - **Input 6 digit nomor referensi di POS dihapus.** Rekonsiliasi memakai **impor CSV GoPay Merchant (wajib)** dengan pencocokan otomatis berdasarkan **waktu (±10 menit) dan nominal**.
2. **Integritas finansial.** Semua harga, komisi, stok, dan pencairan dihitung di server dengan bilangan bulat rupiah, `DB::transaction`, dan `lockForUpdate()`. Nilai dari browser tidak dipercaya.
3. **Auditabilitas & pemisahan tugas.** Aksi kritis dicatat ke `audit_logs` (insert-only). Otorisasi diperiksa di server lewat `Gate` di `AppServiceProvider`.

### Keputusan lama yang tetap berlaku
Diambil dari `docs/PLAN.md` (dokumen itu sudah usang sejak PRD v2.0, tetapi keputusan berikut tetap dipakai):

| # | Keputusan | Status di v2.0 |
|---|---|---|
| D1 | Rusak/kedaluwarsa ditanggung supplier; hilang/selisih opname minus ditanggung pengelola | Tetap. Dasar nilai ganti rugi berubah ke `supplier_net_unit` (perlu konfirmasi, §14) |
| D2 | Harga dikunci di server saat Bayar (`pos_checkouts`); konfirmasi tetap tersimpan walau stok jadi minus | Tetap |
| D3 | Kelebihan bayar = utang ke pembeli (`overpayments`), di luar invarian | Tetap; dicatat lewat tombol "Nominal Kelebihan" |
| D4 | TANPA_DANA lewat tabel `unfunded_claims` bernominal | Tetap |
| D5 | Admin boleh reset password Dosen, tercatat di audit log, wajib ganti password | Tetap |
| D6 | Satu Dosen aktif; serah terima lewat persetujuan Dosen aktif | Tetap |
| D7 | Data master yang ditambah Dosen langsung aktif | Tetap |
| D8 | Kasir hanya melihat transaksinya sendiri | Tetap (bagian refund gugur) |
| D10 | Hari tanpa transaksi ditutup manual oleh Admin | Tetap |
| D11 | Nomor referensi unik 90 hari | **Gugur** (tidak ada nomor referensi) |
| D12 | Penyesuaian manual supplier diimbangi di pendapatan pengelola | Tetap |
| D13 | Layar log pembatalan kasir | Tetap |
| D14 | Rusak/kedaluwarsa yang diinput Admin langsung terverifikasi | Tetap |
| D15 | `placements.cold_fee_override` nullable (null = ikut showcase) | Tetap |
| D17 | Akun portal tidak dibuat di MVP | Tetap |
| D18 | Centang "kembalikan ke stok" saat refund | **Gugur** |

---

## 2. Arsitektur & komponen

Monolit **Laravel 13 (PHP 8.3+)** dengan pola **Controller → Service → Eloquent Model**, tampilan **Blade + Alpine.js** (desain visual sedang dirombak), dan **Laravel Scheduler** untuk job terjadwal.

```mermaid
flowchart TB
    subgraph Client["Browser: laptop kasir, HP Admin/Dosen"]
        UI["Blade views"]
        POSJS["Alpine.js - resources/js/pos.js"]
    end

    subgraph Web["Laravel HTTP layer"]
        MW["Middleware: auth, usable, password.changed, operational, role"]
        CTRL["Controllers - app/Http/Controllers"]
        GATE["Gates - AppServiceProvider"]
    end

    subgraph Domain["Service layer - app/Services"]
        CALC["PriceCalculator"]
        CHK["CheckoutService"]
        STK["StockService"]
        IMP["CsvMutationImporter (baru)"]
        REK["ReconciliationService"]
        PCR["PayoutService"]
        RPT["ReportService"]
        AUD["AuditLogger"]
        SET["Settings"]
        ACC["AccountService"]
        APP["ApprovalInbox"]
    end

    subgraph Infra["Data & job"]
        DB[("MySQL, SQLite untuk test")]
        FS[("storage/app/private: bukti transfer, file CSV")]
        CRON["Scheduler - routes/console.php"]
        PDF["DomPDF"]
    end

    UI --> MW
    POSJS --> MW
    MW --> CTRL
    CTRL --> GATE
    CTRL --> Domain
    REK --> IMP
    Domain --> DB
    IMP --> FS
    PCR --> FS
    RPT --> PDF
    CRON --> PCR
    CRON --> ACC
```

### 2.1 Tanggung jawab komponen
| Komponen | Tanggung jawab (v2.0) |
|---|---|
| `PriceCalculator` | `final_selling_price = base_selling_price + cold_fee`; `commission_unit = round_half_up(base_selling_price × commission_bp / 10000)`; `supplier_net_unit = base_selling_price − commission_unit`. |
| `CheckoutService` | Mengunci harga & total di `pos_checkouts` saat Bayar; konfirmasi **Nominal Pas** / **Nominal Kelebihan** (membuat `overpayments`); nomor `TRX-YYYYMMDD-NNNN` tanpa celah; potong stok; simpan `payments` **tanpa nomor referensi**; batal dengan alasan. |
| `CsvMutationImporter` **(baru v2.0)** | Membaca CSV GoPay Merchant sesuai pemetaan kolom, menormalkan waktu (WIB) dan nominal, menghitung `row_hash` untuk idempotensi, menyimpan `recon_imports` + `bank_mutations`. Tidak berisi logika pencocokan. |
| `ReconciliationService` | Pencocokan otomatis (§8), pencocokan manual, tandai `no_mutation`, mutasi tanpa transaksi, tutup/buka hari rekonsiliasi, usul dan putuskan TANPA_DANA. |
| `PayoutService` | Draf mingguan `PCR-YYYYMMDD` (idempoten), hitung penjualan dasar, komisi, hak supplier, biaya dingin, MDR, TANPA_DANA, ganti rugi opname, penyesuaian (hasil wajib ≥ 0, **tanpa saldo terbawa**), cek invarian, ajukan, putuskan, catat transfer dari GoPay, koreksi rekening. |
| `StockService` | Barang masuk + tanda terima, pindah, retur, rusak/kedaluwarsa (verifikasi), opname (persetujuan). Tanpa `refund_restock`. |
| `ReportService` | PDF (DomPDF) dan CSV (UTF-8 BOM) untuk LAP-01..04, LAP-07..09. |
| `Settings` | Nilai pengaturan + cache; pengajuan dan persetujuan perubahan **komisi** (sebelumnya markup). |
| `AccountService`, `ApprovalInbox`, `AuditLogger` | Tetap; `ApprovalInbox` tidak lagi memuat refund. |
| `RefundService` | **(dihapus v2.0)** |

### 2.2 Class diagram (service layer)
Method yang ditandai `+` adalah publik. Nama method mengikuti kode sekarang kecuali diberi label.

```mermaid
classDiagram
    direction LR
    class PriceCalculator {
        +compute(baseSellingPrice, coldFee, commissionBp) PriceBreakdown
        +forPlacement(Placement) PriceBreakdown
    }
    class CheckoutService {
        +openCheckoutFor(User) PosCheckout
        +open(User, items) PosCheckout
        +confirm(PosCheckout, User, mode, receivedAmount, payments) Transaction
        +cancel(PosCheckout, User, reason) void
    }
    class StockService {
        +apply(StockMovement) void
        +receive(...) StockReceipt
        +transfer(...) void
        +returnToSupplier(...) void
        +recordLoss(...) StockMovement
        +verifyLoss(...) void
        +submitOpname(...) StockOpname
        +decideOpname(...) void
        +canDecideOpname(User, StockOpname) bool
    }
    class CsvMutationImporter {
        +import(UploadedFile, mapping, User) ReconImport
    }
    class MutationMatcher {
        +pair(payments, mutations, toleranceSeconds) MatchResult
    }
    class ReconciliationService {
        +autoMatch(from, to) MatchSummary
        +matchManually(Payment, BankMutation, User, note) void
        +markNoMutation(Payment, User, note) void
        +resetPayment(Payment, User) void
        +addUnidentified(...) BankMutation
        +markUnidentifiedReturned(...) void
        +setMerchantTotal(...) void
        +close(ReconciliationDay, User, note) void
        +reopen(...) void
        +closeEmptyDays(from, to, User) int
        +proposeUnfunded(...) UnfundedClaim
        +decideUnfunded(...) void
    }
    class PayoutService {
        +generate(cutoff) PayoutPeriod
        +recalculate(PayoutPeriod) void
        +addAdjustment(PayoutPeriod, Supplier, amount, reason, User) PayoutAdjustment
        +removeAdjustment(...) void
        +submit(PayoutPeriod, User) void
        +decide(PayoutPeriod, User, approve, note) void
        +recordTransfer(Payout, ...) void
        +requestBankCorrection(...) BankAccountCorrection
        +decideBankCorrection(...) void
    }
    class Settings {
        +get(key) mixed
        +commissionBp() int
        +update(key, value, User) void
        +requestCommissionChange(bp, reason, User) SettingChangeRequest
        +decideChange(SettingChangeRequest, User, approve, note) void
    }
    class AuditLogger {
        +log(action, subject, before, after, User) AuditLog
        +logChanges(...) AuditLog
    }
    CheckoutService --> PriceCalculator
    CheckoutService --> StockService
    CheckoutService --> AuditLogger
    ReconciliationService --> CsvMutationImporter
    ReconciliationService --> MutationMatcher
    ReconciliationService --> AuditLogger
    PayoutService --> ReconciliationService
    PayoutService --> Settings
    PayoutService --> AuditLogger
    PriceCalculator --> Settings
    StockService --> AuditLogger
    Settings --> AuditLogger
```

Perubahan nama method: `Settings::markupBp` → `commissionBp`, `requestMarkupChange` → `requestCommissionChange` **(ubah v2.0)**. `ReconciliationService::matchPayment` dipecah jadi `autoMatch` dan `matchManually` **(ubah v2.0)**. `CheckoutService::duplicateReferences` dan `PayoutService::carriedBalances` **(dihapus v2.0)**.

`MutationMatcher` **(baru v2.1)** memuat algoritma klaster §8.2 sebagai fungsi murni tanpa database (masukan array, keluaran array), terpisah dari `ReconciliationService` agar bisa diuji dengan unit test (`tests/Unit/MutationMatcherTest.php`). `autoMatch` hanya memilih kandidat, memanggil `MutationMatcher::pair`, lalu menulis status hasilnya di dalam transaksi DB.

### 2.3 Deployment
```mermaid
flowchart LR
    U["Browser pengguna"] -->|HTTPS| W["Web server: PHP-FPM + Laravel"]
    W --> M[("MySQL")]
    W --> S[("Disk privat: bukti transfer, CSV, backup")]
    C["cron: php artisan schedule:run tiap menit"] --> W
```
Hosting belum ditentukan (PRD bagian 10), tetapi wajib mendukung cron. File bukti dan CSV disimpan di disk privat dan hanya disajikan lewat controller yang memeriksa Gate.

---

## 3. Use case

Mermaid tidak punya diagram use case bawaan, jadi dipakai `flowchart`: aktor berbentuk kotak, use case berbentuk elips.

### 3.1 Kasir
```mermaid
flowchart LR
    K["Kasir"]
    K --> UC1(["Login & ganti password"])
    K --> UC2(["Transaksi POS"])
    K --> UC3(["Konfirmasi Nominal Pas"])
    K --> UC4(["Catat Nominal Kelebihan"])
    K --> UC5(["Batalkan transaksi berjalan"])
    K --> UC6(["Lihat struk & riwayat transaksi sendiri"])
    K --> UC7(["Catat barang masuk"])
    K --> UC8(["Pindah stok antar-showcase"])
    K --> UC9(["Catat retur, rusak, kedaluwarsa"])
    K --> UC10(["Input stok opname"])
    K --> UC11(["Unduh LAP-01 miliknya"])
```

### 3.2 Admin Pengelola
```mermaid
flowchart LR
    A["Admin"]
    A --> A1(["Kelola akun & reset password"])
    A --> A2(["Kelola supplier, produk, penempatan, showcase"])
    A --> A3(["Semua use case Kasir"])
    A --> A4(["Verifikasi rusak/kedaluwarsa dari Kasir"])
    A --> A5(["Impor CSV GoPay Merchant"])
    A --> A6(["Cocokkan manual & tutup hari rekonsiliasi"])
    A --> A7(["Usulkan TANPA_DANA"])
    A --> A8(["Kembalikan kelebihan bayar"])
    A --> A9(["Tinjau draf, tambah penyesuaian, ajukan pencairan"])
    A --> A10(["Catat transfer GoPay & bukti"])
    A --> A11(["Ajukan perubahan komisi & pengaturan"])
    A --> A12(["Laporan & audit log"])
```

### 3.3 Dosen Pengawas
```mermaid
flowchart LR
    D["Dosen Pengawas"]
    D --> D1(["Setujui/tolak pencairan"])
    D --> D2(["Setujui/tolak perubahan komisi"])
    D --> D3(["Setujui/tolak TANPA_DANA"])
    D --> D4(["Setujui koreksi rekening"])
    D --> D5(["Setujui akun Dosen baru"])
    D --> D6(["Setujui opname yang diinput Admin"])
    D --> D7(["Daftarkan supplier, produk, penempatan baru"])
    D --> D8(["Lihat rekap kasir, laporan, audit log"])
```

Supplier dan Pemilik Showcase (akun portal) **ditunda** (D17); login portal menampilkan halaman "segera hadir".

### 3.4 Use case → FR
| Use case | FR PRD |
|---|---|
| Transaksi POS, Nominal Pas, Nominal Kelebihan, batal | FR-POS-01..08 |
| Riwayat & struk | FR-POS-07, D8 |
| Stok masuk, pindah, retur, rusak, opname | FR-STK-01..06 |
| Master data | FR-MD-01..10 |
| Impor CSV, pencocokan, tutup hari, TANPA_DANA | FR-REK-01..08 |
| Kelebihan bayar | FR-POS-08 |
| Pencairan | FR-PCR-01..07, 12, 13 |
| Komisi & pengaturan | FR-SET-01..06 |
| Akun | FR-AUTH-* |
| Laporan, audit log | FR-LAP-*, FR-AUD-01 |

---

## 4. Flow bisnis per proses

### 4.1 Pendaftaran barang & barang masuk
```mermaid
flowchart TD
    subgraph Supplier
        S1["Datang membawa barang + harga jual dasar"]
    end
    subgraph AdminDosen["Admin / Dosen"]
        A1{"Supplier & produk sudah terdaftar?"}
        A2["Daftarkan supplier + rekening/e-wallet"]
        A3["Daftarkan produk: harga jual dasar, pilih showcase"]
        A4["Sistem membuat satu penempatan per showcase"]
    end
    subgraph Kasir["Kasir / Admin"]
        K1["Catat barang masuk per penempatan: qty, kedaluwarsa"]
        K2["Sistem: stok bertambah, mutasi in terverifikasi"]
        K3["Tanda terima titip PDF dikirim ke supplier"]
    end
    S1 --> A1
    A1 -- Belum --> A2 --> A3 --> A4 --> K1
    A1 -- Sudah --> K1
    K1 --> K2 --> K3
```
Aturan: Dosen tidak boleh membuat penempatan untuk barangnya sendiri (`create-placement-for`). Harga jual akhir dan proyeksi komisi/hak supplier tampil untuk Admin/Dosen saja.

### 4.2 Transaksi POS
```mermaid
flowchart TD
    A["Kasir menambah item: cari nama/kode"] --> B{"Produk punya lebih dari 1 penempatan aktif?"}
    B -- Ya --> C["Pilih showcase: nama, harga, stok"]
    B -- Tidak --> D["Masuk keranjang"]
    C --> D
    D --> E["Kasir tekan Bayar"]
    E --> F{"Stok cukup? atau izinkan stok minus"}
    F -- Tidak --> D
    F -- Ya --> G["Server mengunci harga & total di pos_checkouts"]
    G --> H["Layar bayar: total huruf besar, pembeli scan QRIS cetak GoPay"]
    H --> I{"Kasir cek dana masuk di HP pembeli / GoPay Merchant"}
    I -- "Kurang" --> J["Tambah pembayaran kedua untuk sisa"] --> I
    I -- "Pas" --> K["Tombol Nominal Pas"]
    I -- "Lebih" --> L["Tombol Nominal Kelebihan: isi nominal masuk"]
    L --> M["Sistem hitung kelebihan = nominal masuk - total"]
    K --> N["Simpan LUNAS: TRX-YYYYMMDD-NNNN, items snapshot, payments, potong stok"]
    M --> N
    N --> O["Struk di layar"]
    M -.-> P["overpayments status open: request ke Admin"]
    H -- "Batal / keluar" --> Q["Konfirmasi + alasan wajib"] --> R["Checkout cancelled + audit log pembatalan"]
    D -- "Batal sebelum Bayar" --> S["Keranjang direset, tidak disimpan"]
```

### 4.3 Request kelebihan bayar
```mermaid
flowchart LR
    K["Kasir: Nominal Kelebihan"] --> O["overpayments open: received_amount, excess_amount, kontak pembeli opsional"]
    O --> A["Admin melihat daftar kelebihan bayar"]
    A --> T["Admin transfer balik selisih ke pembeli dari GoPay"]
    T --> R["Catat bukti: status returned + audit log"]
```
Kelebihan bayar **bukan refund barang** dan berada di luar invarian pencairan (D3).

### 4.4 Impor CSV & rekonsiliasi
```mermaid
flowchart TD
    A["Admin ekspor CSV dari GoPay Merchant: 1 hari atau rentang"] --> B["Unggah + konfirmasi pemetaan kolom"]
    B --> C["CsvMutationImporter: parse, normalisasi WIB & nominal, hitung row_hash"]
    C --> D{"row_hash sudah ada?"}
    D -- Ya --> E["Lewati baris: duplikat"]
    D -- Tidak --> F["Simpan bank_mutations status unidentified"]
    F --> G["autoMatch: kelompok per nominal dalam toleransi waktu"]
    G --> H{"Jumlah pembayaran = jumlah mutasi di kelompok?"}
    H -- Ya --> I["Pasangkan urut waktu: matched"]
    H -- "Tidak, dan keduanya > 0" --> J["Semua di kelompok: needs_review"]
    H -- "Hanya mutasi" --> K["Mutasi tetap unidentified"]
    H -- "Hanya pembayaran" --> L["Pembayaran tetap unreconciled"]
    J --> M["Admin cocokkan manual + catatan"]
    L --> N{"Admin periksa"}
    N -- "Dana memang tidak ada" --> O["Tandai no_mutation: ditahan dari pencairan"]
    O --> P["Usulkan TANPA_DANA"]
    K --> Q["Cek log pembatalan kasir pada nominal & waktu sama"]
    Q --> R["Beri catatan / kembalikan dana: returned"]
    I --> S{"Semua pembayaran & mutasi hari itu beres?"}
    M --> S
    O --> S
    S -- Ya --> T["Admin tutup hari rekonsiliasi"]
```
Detail algoritma di §8.

### 4.5 TANPA_DANA
```mermaid
flowchart LR
    A["Pembayaran no_mutation"] --> B["Admin usulkan TANPA_DANA + alasan + nominal"]
    B --> C{"Dosen memutuskan"}
    C -- Setuju --> D["Transaksi status unfunded, masuk periode saat disetujui"]
    C -- Tolak --> E["Kembali ke pemeriksaan rekonsiliasi"]
    D --> F["Supplier tetap menerima haknya, pendapatan pengelola berkurang sebesar nominal klaim"]
```

### 4.6 Pencairan Jumat
```mermaid
flowchart TD
    A["Jumat 00.05: payout:generate membuat draf PCR-YYYYMMDD"] --> B["Admin menyelesaikan impor CSV & tutup semua hari dalam periode"]
    B --> C["Hitung ulang draf"]
    C --> D["Admin tinjau, tambah penyesuaian beralasan"]
    D --> E{"Penyesuaian membuat diterima supplier < 0?"}
    E -- Ya --> F["Ditolak sistem"] --> D
    E -- Tidak --> G["Admin ajukan"]
    G --> H{"Semua hari tertutup & invarian seimbang?"}
    H -- Tidak --> I["Pengajuan ditolak sistem"] --> B
    H -- Ya --> J{"Dosen memutuskan, catatan wajib jika konflik kepentingan"}
    J -- Tolak --> K["Kembali ke draf + catatan"] --> D
    J -- Setuju --> L["Angka & snapshot rekening terkunci"]
    L --> M["Admin transfer dari GoPay ke bank/e-wallet supplier, unggah bukti"]
    M --> N{"Semua supplier dengan nilai > 0 sudah dibayar?"}
    N -- Belum --> O["DIBAYAR_SEBAGIAN"] --> M
    N -- Ya --> P["SELESAI"]
```

### 4.7 Stok: pindah, retur, rusak/kedaluwarsa, opname
```mermaid
flowchart TD
    subgraph Pindah
        P1["Pilih penempatan asal & tujuan produk yang sama"] --> P2["transfer_out + transfer_in, total stok tetap"]
    end
    subgraph Retur
        R1["Catat retur barang tidak laku ke supplier"] --> R2["return_to_supplier, stok berkurang"]
    end
    subgraph Rusak["Rusak / kedaluwarsa"]
        L1{"Diinput oleh?"} -- Kasir --> L2["Mutasi pending"] --> L3{"Admin verifikasi"}
        L3 -- Setuju --> L4["verified: stok berkurang, ditanggung supplier"]
        L3 -- Tolak --> L5["rejected"]
        L1 -- Admin --> L4
    end
    subgraph Opname
        O1["Hitung fisik per showcase"] --> O2["submitted"]
        O2 --> O3{"Penghitung Admin?"}
        O3 -- Ya --> O4["Dosen memutuskan"]
        O3 -- "Tidak, Kasir" --> O5["Admin memutuskan"]
        O4 --> O6["approved: selisih jadi mutasi opname_adjust"]
        O5 --> O6
        O6 --> O7["Selisih minus: ganti rugi ke supplier, beban pengelola"]
    end
```

### 4.8 Akun
```mermaid
flowchart TD
    subgraph SerahTerima["Serah terima Dosen (D6)"]
        S1["Admin membuat akun Dosen baru: pending_approval"] --> S2{"Dosen aktif menyetujui?"}
        S2 -- Ya --> S3["Dosen baru active, Dosen lama otomatis inactive"]
        S2 -- Tidak --> S4["Akun baru inactive"]
    end
    subgraph Reset["Reset password (D5)"]
        R1["Admin reset password"] --> R2["Password sementara tampil sekali, must_change_password = true"]
        R2 --> R3["Login berikutnya wajib ganti password"]
    end
    subgraph Kedaluwarsa
        E1["Job harian 00.01 accounts:deactivate-expired"] --> E2["active_until lewat: inactive"]
    end
```

---

## 5. State diagram

### 5.1 Transaksi & checkout
```mermaid
stateDiagram-v2
    direction LR
    state "pos_checkouts" as CO {
        [*] --> open: Bayar, harga dikunci
        open --> confirmed: Nominal Pas / Nominal Kelebihan
        open --> cancelled: batal + alasan
    }
    state "transactions" as TX {
        [*] --> paid: dibuat saat konfirmasi
        paid --> unfunded: klaim TANPA_DANA disetujui Dosen
    }
```
`transactions.status` hanya `paid` dan `unfunded`; `partially_refunded` dan `refunded` **(dihapus v2.0)**.

### 5.2 Pembayaran & mutasi
```mermaid
stateDiagram-v2
    state "payments.recon_status" as P {
        [*] --> unreconciled
        unreconciled --> matched: autoMatch / manual
        unreconciled --> needs_review: kelompok tidak seimbang
        needs_review --> matched: manual
        unreconciled --> no_mutation: Admin, dana tidak ada
        needs_review --> no_mutation: Admin
        matched --> unreconciled: reset, hari masih open
        no_mutation --> unreconciled: reset, hari masih open
    }
```
```mermaid
stateDiagram-v2
    state "bank_mutations.status" as M {
        [*] --> unidentified: impor / input manual
        unidentified --> matched: autoMatch / manual
        unidentified --> needs_review: kelompok tidak seimbang
        needs_review --> matched: manual
        needs_review --> unidentified: Admin lepas dari kelompok
        unidentified --> returned: dana dikembalikan ke pengirim
        matched --> unidentified: reset pasangan
    }
```
`needs_review` **(baru v2.0)** di kedua enum.

### 5.3 Rekonsiliasi harian & kelebihan bayar
```mermaid
stateDiagram-v2
    state "reconciliation_days" as RD {
        [*] --> open
        open --> closed: tidak ada unreconciled/needs_review di tanggal itu
        closed --> open: buka ulang, periode belum diajukan
    }
    state "overpayments" as OP {
        state "open" as op_open
        [*] --> op_open: Nominal Kelebihan
        op_open --> returned: Admin transfer balik + bukti
    }
```
`merchant_total` menjadi **opsional** saat menutup hari (FR-REK-01 v2.0: cek silang cepat) **(ubah v2.0)**.

### 5.4 Pencairan
```mermaid
stateDiagram-v2
    state "payout_periods" as PP {
        [*] --> draft: payout:generate
        draft --> draft: hitung ulang / penyesuaian
        draft --> submitted: Admin ajukan, invarian seimbang
        submitted --> draft: Dosen tolak + catatan
        submitted --> approved: Dosen setuju
        approved --> partially_paid: sebagian transfer tercatat
        approved --> completed: semua supplier > 0 dibayar
        partially_paid --> completed
    }
    state "payouts" as PO {
        [*] --> unpaid
        unpaid --> paid: transfer + bukti
        unpaid --> failed: transfer gagal
        failed --> paid: transfer ulang
    }
```

### 5.5 Stok, opname, persetujuan, akun
```mermaid
stateDiagram-v2
    state "stock_movements" as SM {
        [*] --> pending: rusak/kedaluwarsa oleh Kasir
        [*] --> verified: jenis lain, atau oleh Admin
        pending --> verified: Admin setuju
        pending --> rejected: Admin tolak
    }
    state "stock_opnames" as SO {
        state "approved" as so_approved
        state "rejected" as so_rejected
        [*] --> submitted
        submitted --> so_approved: penyetuju sesuai role
        submitted --> so_rejected
    }
```
```mermaid
stateDiagram-v2
    state "setting_change_requests / unfunded_claims / bank_account_corrections" as RQ {
        [*] --> requested: Admin mengajukan
        requested --> approved: Dosen setuju
        requested --> rejected: Dosen tolak
    }
    state "users.status" as US {
        [*] --> active: Admin/Kasir dibuat
        [*] --> pending_approval: Dosen baru
        pending_approval --> active: disetujui Dosen aktif
        active --> inactive: dinonaktifkan / kedaluwarsa / diganti
        inactive --> active: diaktifkan Admin
    }
```
`unfunded_claims` memakai nilai `proposed` (bukan `requested`) sesuai enum `ClaimStatus`.

---

## 6. Sequence diagram

### 6.1 POS checkout (Nominal Pas vs Nominal Kelebihan)
```mermaid
sequenceDiagram
    autonumber
    participant K as Kasir (Alpine POS)
    participant C as PosController
    participant S as CheckoutService
    participant DB as MySQL

    K->>C: POST /kasir/checkout (items: placement_id, qty)
    C->>S: open(user, items)
    S->>DB: cek stok, hitung harga akhir (base + cold_fee) dari server
    S->>DB: insert pos_checkouts (open, items & total terkunci)
    S-->>K: layar bayar (total huruf besar)

    Note over K: Pembeli scan QRIS cetak GoPay dan bayar.<br/>Kasir cek dana di HP pembeli / GoPay Merchant.

    alt Nominal Pas
        K->>C: POST /kasir/checkout/{id}/konfirmasi (mode=exact)
    else Nominal Kelebihan
        K->>C: POST /kasir/checkout/{id}/konfirmasi (mode=overpaid, received_amount)
    end
    C->>S: confirm(checkout, user, mode, received_amount, payments)
    S->>DB: BEGIN
    S->>DB: lockForUpdate daily_sequences, buat TRX-YYYYMMDD-NNNN
    S->>DB: insert transactions (paid), transaction_items (snapshot), payments (amount per pembayaran)
    opt mode=overpaid
        S->>DB: insert overpayments (received_amount, excess_amount, open)
    end
    S->>DB: kurangi placements.stock + stock_movements (sale)
    S->>DB: pos_checkouts = confirmed, audit_logs
    S->>DB: COMMIT
    S-->>K: struk (tanpa nomor referensi)
```
Validasi `confirm`: `Σ payments.amount ≥ total`; `mode=exact` mewajibkan `Σ = total`; `mode=overpaid` mewajibkan `received_amount > total`. Nilai `total` selalu diambil dari `pos_checkouts`, bukan dari browser.

### 6.2 Impor CSV & pencocokan otomatis
```mermaid
sequenceDiagram
    autonumber
    participant A as Admin
    participant C as ReconciliationController
    participant I as CsvMutationImporter
    participant R as ReconciliationService
    participant DB as MySQL

    A->>C: POST /rekonsiliasi/impor (file, mapping)
    C->>I: import(file, mapping, admin)
    I->>I: parse baris sukses, waktu WIB, nominal bruto, row_hash
    I->>DB: insert recon_imports + bank_mutations baru (lewati row_hash yang sudah ada)
    I-->>C: ReconImport (rentang tanggal)
    C->>R: autoMatch(from - toleransi, to + toleransi)
    R->>DB: ambil payments unreconciled/needs_review & mutations unidentified/needs_review
    R->>R: kelompokkan per nominal, bentuk klaster waktu (§8)
    R->>DB: klaster seimbang = matched, tidak seimbang = needs_review
    R->>DB: update ringkasan recon_imports + audit_logs
    R-->>A: ringkasan: cocok otomatis, perlu tinjauan, tanpa transaksi
```

### 6.3 Pencairan Jumat
```mermaid
sequenceDiagram
    autonumber
    participant CRON as Scheduler (tiap jam menit 05)
    participant P as PayoutService
    participant A as Admin
    participant D as Dosen
    participant DB as MySQL

    CRON->>P: generate(latestCutoff)
    P->>DB: periode sudah ada? (idempoten)
    P->>DB: transaksi paid/unfunded dengan pembayaran matched, belum punya periode
    P->>P: per supplier: base_sales - commission + stock_loss + adjustments
    P->>P: pengelola: commission + cold_fee - mdr - unfunded - stock_loss - adjustments
    P->>DB: simpan payout_periods (draft), payouts, payout_lines
    A->>P: addAdjustment (tolak jika net supplier < 0)
    A->>P: submit (semua hari tertutup, invarian seimbang)
    D->>P: decide(approve, note)
    P->>DB: kunci angka & snapshot rekening
    A->>P: recordTransfer (dari GoPay, bukti, biaya transfer)
```

### 6.4 Perubahan komisi
```mermaid
sequenceDiagram
    autonumber
    participant A as Admin
    participant S as Settings
    participant D as Dosen
    participant DB as MySQL

    A->>S: requestCommissionChange(bp, reason)
    S->>DB: tolak jika masih ada pengajuan requested atau nilai sama
    S->>DB: insert setting_change_requests (key=commission_bp, requested) + audit log
    D->>S: decideChange(request, approve, note)
    alt setuju
        S->>DB: settings.commission_bp = baru, effective_at = now
    else tolak
        S->>DB: status rejected
    end
    S->>DB: audit log
    Note over S,DB: Berlaku untuk checkout yang dibuka setelah effective_at.<br/>Transaksi lama memakai snapshot commission_bp.
```

---

## 7. Model data

### 7.1 Konvensi
- Nama tabel/kolom bahasa Inggris; teks layar Bahasa Indonesia.
- Uang: `unsignedBigInteger` rupiah; nilai bertanda (penyesuaian, selisih) `bigInteger`.
- Persentase: basis poin (`1500` = 15%).
- Enum disimpan sebagai `string` dan dipetakan ke PHP backed enum di `app/Enums`.
- Zona waktu WIB (Asia/Jakarta). Semua `timestamp` disimpan sesuai konfigurasi aplikasi.
- Data keuangan yang sudah final (transaksi `paid`, pencairan `approved`) tidak di-update; koreksi lewat baris baru.

### 7.2 ERD (skema target v2.0)
Atribut ditulis ringkas (PK, FK, UK, dan kolom bisnis utama). Daftar kolom lengkap ada di kamus data §7.3.

```mermaid
erDiagram
    USERS {
        bigint id PK
        string username UK
        string account_type
        string role
        string identity_number
        string status
        bigint approved_by FK
    }
    SUPPLIERS {
        bigint id PK
        string code UK
        string name
        string type
        string identity_number
        bigint user_id FK
        string status
    }
    SUPPLIER_BANK_ACCOUNTS {
        bigint id PK
        bigint supplier_id FK
        string bank_name
        string account_number
        timestamp valid_from
        timestamp valid_to
    }
    SHOWCASE_OWNERS {
        bigint id PK
        string type
        string name
        string category
    }
    SHOWCASES {
        bigint id PK
        string code UK
        string type
        bigint owner_id FK
        bigint cold_fee
        string status
    }
    PRODUCTS {
        bigint id PK
        string code UK
        bigint supplier_id FK
        bigint base_selling_price
        string status
    }
    PLACEMENTS {
        bigint id PK
        bigint product_id FK
        bigint showcase_id FK
        bigint cold_fee_override
        int stock
        string status
    }
    STOCK_RECEIPTS {
        bigint id PK
        string code UK
        bigint supplier_id FK
        bigint received_by FK
    }
    STOCK_MOVEMENTS {
        bigint id PK
        bigint placement_id FK
        string type
        int qty
        string status
        bigint user_id FK
    }
    STOCK_OPNAMES {
        bigint id PK
        string code UK
        bigint showcase_id FK
        bigint counted_by FK
        string status
    }
    STOCK_OPNAME_LINES {
        bigint id PK
        bigint stock_opname_id FK
        bigint placement_id FK
        int difference
        bigint supplier_net_snapshot
        bigint payout_period_id FK
    }
    POS_CHECKOUTS {
        uuid id PK
        bigint user_id FK
        json items
        bigint total
        string status
    }
    DAILY_SEQUENCES {
        date date PK
        int last_number
    }
    TRANSACTIONS {
        bigint id PK
        string number UK
        uuid pos_checkout_id FK
        bigint cashier_id FK
        bigint total
        string status
        timestamp paid_at
        bigint payout_period_id FK
    }
    TRANSACTION_ITEMS {
        bigint id PK
        bigint transaction_id FK
        bigint placement_id FK
        bigint supplier_id FK
        bigint base_selling_price
        int commission_bp
        bigint commission_unit
        bigint supplier_net_unit
        bigint cold_fee
        bigint final_selling_price
        int qty
        bigint subtotal
    }
    PAYMENTS {
        bigint id PK
        bigint transaction_id FK
        bigint amount
        timestamp confirmed_at
        string recon_status
    }
    OVERPAYMENTS {
        bigint id PK
        bigint transaction_id FK
        bigint received_amount
        bigint excess_amount
        string status
    }
    RECON_IMPORTS {
        bigint id PK
        string file_path
        json mapping
        date date_from
        date date_to
        bigint imported_by FK
    }
    BANK_MUTATIONS {
        bigint id PK
        bigint recon_import_id FK
        string row_hash UK
        timestamp occurred_at
        bigint amount
        bigint payment_id FK
        string status
    }
    RECONCILIATION_DAYS {
        bigint id PK
        date date UK
        bigint merchant_total
        string status
    }
    UNFUNDED_CLAIMS {
        bigint id PK
        bigint transaction_id FK
        bigint amount
        string status
        bigint payout_period_id FK
    }
    PAYOUT_PERIODS {
        bigint id PK
        string code UK
        timestamp starts_at
        timestamp ends_at
        string status
        bigint approved_by FK
    }
    PAYOUT_ADJUSTMENTS {
        bigint id PK
        bigint payout_period_id FK
        bigint supplier_id FK
        bigint amount
    }
    PAYOUTS {
        bigint id PK
        bigint payout_period_id FK
        string recipient_type
        bigint supplier_id FK
        bigint gross
        bigint deductions
        bigint adjustments
        bigint net
        string status
    }
    PAYOUT_LINES {
        bigint id PK
        bigint payout_id FK
        string source
        bigint amount
    }
    BANK_ACCOUNT_CORRECTIONS {
        bigint id PK
        bigint payout_id FK
        string status
    }
    SETTINGS {
        string key PK
        json value
    }
    SETTING_CHANGE_REQUESTS {
        bigint id PK
        string key
        string status
        bigint requested_by FK
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string auditable_type
        string auditable_id
    }

    USERS |o--o| SUPPLIERS : "akun portal"
    SUPPLIERS ||--o{ SUPPLIER_BANK_ACCOUNTS : memiliki
    SUPPLIERS ||--o{ PRODUCTS : menitipkan
    SHOWCASE_OWNERS ||--o{ SHOWCASES : memiliki
    PRODUCTS ||--o{ PLACEMENTS : ditempatkan
    SHOWCASES ||--o{ PLACEMENTS : berisi
    SUPPLIERS ||--o{ STOCK_RECEIPTS : menerima
    PLACEMENTS ||--o{ STOCK_MOVEMENTS : mencatat
    SHOWCASES ||--o{ STOCK_OPNAMES : diopname
    STOCK_OPNAMES ||--|{ STOCK_OPNAME_LINES : berisi
    PLACEMENTS ||--o{ STOCK_OPNAME_LINES : dihitung
    USERS ||--o{ POS_CHECKOUTS : membuka
    POS_CHECKOUTS |o--o| TRANSACTIONS : menjadi
    USERS ||--o{ TRANSACTIONS : melayani
    TRANSACTIONS ||--|{ TRANSACTION_ITEMS : berisi
    PLACEMENTS ||--o{ TRANSACTION_ITEMS : terjual
    TRANSACTIONS ||--|{ PAYMENTS : dibayar
    TRANSACTIONS ||--o| OVERPAYMENTS : kelebihan
    TRANSACTIONS ||--o{ UNFUNDED_CLAIMS : klaim
    RECON_IMPORTS ||--o{ BANK_MUTATIONS : menghasilkan
    PAYMENTS |o--o| BANK_MUTATIONS : dicocokkan
    PAYOUT_PERIODS ||--o{ TRANSACTIONS : mencakup
    PAYOUT_PERIODS ||--o{ PAYOUTS : menghasilkan
    PAYOUTS ||--|{ PAYOUT_LINES : rincian
    PAYOUT_PERIODS ||--o{ PAYOUT_ADJUSTMENTS : penyesuaian
    PAYOUTS ||--o{ BANK_ACCOUNT_CORRECTIONS : koreksi
    PAYOUT_PERIODS ||--o{ UNFUNDED_CLAIMS : membebankan
    PAYOUT_PERIODS ||--o{ STOCK_OPNAME_LINES : membebankan
```

### 7.3 Kamus data
Kolom `id` (bigint auto increment PK), `created_at`, dan `updated_at` ada di semua tabel kecuali disebut lain dan tidak ditulis ulang. Kolom `*_by` adalah FK ke `users`, `nullOnDelete` kecuali ditandai wajib.

#### Akun & sistem
**`users`** (migrasi `0001_01_01_000000`)
| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:-:|---|---|
| name | string | | | |
| username | string | | | UK |
| email | string | ✔ | | UK |
| password | string | | | hash |
| pin | string | ✔ | | hash; kunci layar (S, FR-AUTH-05) |
| account_type | string(20) | | `operational` | `AccountType` |
| role | string(20) | ✔ | | `Role`; null untuk portal |
| identity_number | string(50) | ✔ | | index; tidak unik (satu orang bisa punya dua akun) |
| active_until | date | ✔ | | masa aktif Kasir |
| status | string(30) | | `active` | `UserStatus` |
| must_change_password | boolean | | false | |
| approved_by, approved_at | FK, timestamp | ✔ | | persetujuan Dosen baru |
| password_reset_by, created_by | FK | ✔ | | |
| last_login_at | timestamp | ✔ | | |
| remember_token | string | ✔ | | |

**`settings`**: `key` string(60) PK, `value` json, `updated_by` FK. Kunci v2.0:

| Key | Default | Keterangan |
|---|---|---|
| `commission_bp` | 1500 | **(ubah v2.0)**, sebelumnya `markup_bp`; perubahan lewat persetujuan Dosen |
| `default_cold_fee` | 500 | |
| `merchant_nmid`, `merchant_name` | `''` | GoPay Merchant |
| `recon_time_tolerance_minutes` | 10 | **(baru v2.0)** |
| `csv_column_mapping` | null | **(baru v2.0)**; json pemetaan terakhir yang dipakai, misalnya `{"occurred_at":"Waktu Transaksi","amount":"Nominal","status":"Status","success_value":"Berhasil","merchant_ref":"ID Transaksi","datetime_format":"d/m/Y H:i:s"}` |
| `csv_separator` | `;` | |
| `mdr_bp` | 0 | |
| `payout_cutoff_day`, `payout_cutoff_time` | 5, `00:00` | Jumat 00.00 |
| `report_unit_name`, `report_address`, `report_signer_name`, `report_logo_path` | | kop laporan |
| `allow_negative_stock` | false | |
| `reference_digits`, `reference_unique_days` | | **(dihapus v2.0)** |

**`setting_change_requests`**: `key` string(60), `old_value` json null, `new_value` json, `reason` text null, `requested_by` FK wajib, `status` string(20) default `requested` (`RequestStatus`), `decided_by` FK, `decided_at`, `decision_note`, `effective_at`.

**`audit_logs`** (insert-only, tanpa `updated_at`): `user_id` FK null, `action` string(80) index, `auditable_type` string null, `auditable_id` string(64) null, `before` json, `after` json, `ip` string(45), `user_agent` text, `created_at` index. Index gabungan `(auditable_type, auditable_id)`.

#### Master data (migrasi `000001`)
**`suppliers`**: `code` string(30) UK, `name`, `type` string(20) (`SupplierType`), `identity_number` string(50) null index, `phone` string(30) null, `email` null, `user_id` FK null (akun portal), `status` default `active` (`RecordStatus`), `created_by`.

**`supplier_bank_accounts`** (riwayat rekening/e-wallet): `supplier_id` FK cascade, `bank_name` string(60) (nama bank atau e-wallet), `account_number` string(40), `account_holder`, `valid_from` timestamp, `valid_to` timestamp null (null = berlaku), `created_by`.

**`showcase_owners`**: `type` string(20), `name`, `category` string(30), `identity_or_unit_code` string(50) null, `status`. MVP berisi satu baris "Pengelola".

**`showcases`**: `code` string(30) UK, `name`, `type` string(30) (`ShowcaseType`), `location` null, `owner_id` FK `showcase_owners`, `capacity` uint null, `cold_fee` ubigint default 0, `status`.

**`products`**
| Kolom | Tipe | Null | Keterangan |
|---|---|:-:|---|
| code | string(30) | | UK |
| name | string | | |
| supplier_id | FK `suppliers` | | |
| **base_selling_price** | ubigint | | **(ubah v2.0)**, sebelumnya `purchase_price`. Harga jual dasar dari supplier (Rak Umum) |
| category | string(60) | ✔ | |
| status | string(20) | | default `active` |
| photo_path | string | ✔ | |
| created_by | FK | ✔ | |

**`placements`**: `product_id` FK, `showcase_id` FK, `cold_fee_override` ubigint null (null = ikut showcase, D15), `showcase_fee` ubigint null dan `billing_mode` string(20) null (disiapkan untuk showcase berbayar, kosong di MVP), `stock` int default 0 (boleh minus jika diizinkan), `starts_at`, `ends_at` null, `status` (`PlacementStatus`), `active_flag` virtual (`1` jika active), `created_by`. UK `(product_id, showcase_id, active_flag)` = satu penempatan aktif per pasangan.

#### Stok (migrasi `000003`)
**`stock_receipts`**: `code` UK, `supplier_id` FK, `received_by` FK wajib, `received_at`, `note`.

**`stock_movements`**: `placement_id` FK, `type` string(30) (`StockMovementType`), `qty` int bertanda, `expiry_date` date null, `reference_type`/`reference_id` morph null (mis. transaksi, receipt, opname), `note`, `user_id` FK wajib, `status` default `verified` (`MovementStatus`), `verified_by`, `verified_at`, `decision_note`, `occurred_at`. Index `(placement_id, status)`. Hanya baris `verified` yang mengubah `placements.stock`.

**`stock_opnames`**: `code` UK, `showcase_id` FK, `counted_by` FK wajib, `counter_role` string(20), `status` default `submitted` (`OpnameStatus`), `approved_by`, `approved_at`, `decision_note`, `note`.

**`stock_opname_lines`**: `stock_opname_id` FK cascade, `placement_id` FK, `system_qty` int, `counted_qty` int, `difference` int, **`supplier_net_snapshot`** ubigint **(ubah v2.0)**, sebelumnya `purchase_price_snapshot`; ganti rugi minus = `|difference| × supplier_net_snapshot` (perlu konfirmasi, §14), `payout_period_id` FK null.

#### POS (migrasi `000004`)
**`pos_checkouts`**: `id` uuid PK, `user_id` FK, `items` json (harga terkunci per baris, termasuk snapshot komisi), `total` ubigint, `status` default `open` (`CheckoutStatus`), `open_flag` virtual, `cancel_reason` text null, `locked_at`, `closed_at` null. UK `(user_id, open_flag)` = satu checkout open per user. `reference_number` **(dihapus v2.0)**.

**`daily_sequences`**: `date` date PK, `last_number` uint default 0. Tanpa timestamps. Dikunci dengan `lockForUpdate`.

**`transactions`**
| Kolom | Tipe | Null | Keterangan |
|---|---|:-:|---|
| number | string(30) | | UK, `TRX-YYYYMMDD-NNNN` |
| pos_checkout_id | uuid FK | | UK |
| cashier_id | FK `users` | | Kasir atau Admin |
| total | ubigint | | Σ subtotal |
| status | string(30) | | `paid` / `unfunded` **(ubah v2.0)** |
| paid_at | timestamp | | index, waktu konfirmasi WIB |
| payout_period_id | FK | ✔ | diisi saat masuk draf pencairan |
| served_by_admin, self_supplied | boolean | | penanda LAP-08 |
| note | text | ✔ | **(baru v2.0)**: catatan transaksi yang dibuat ulang setelah laptop mati |

**`transaction_items`** (semua snapshot saat LUNAS)
| Kolom | Tipe | Keterangan |
|---|---|---|
| transaction_id | FK cascade | |
| placement_id, product_id, supplier_id, showcase_id, owner_id | FK | |
| product_name, showcase_name | string | |
| is_cold | boolean | showcase berjenis Kulkas |
| **base_selling_price** | ubigint | **(ubah v2.0)** dari `purchase_price` |
| **commission_bp** | usmallint | **(ubah v2.0)** dari `markup_bp` |
| **commission_unit** | ubigint | **(ubah v2.0)** dari `markup_unit` |
| **supplier_net_unit** | ubigint | **(baru v2.0)** = base − commission_unit |
| cold_fee | ubigint | |
| **final_selling_price** | ubigint | **(ubah v2.0)** dari `selling_price` = base + cold_fee |
| qty | uint | |
| subtotal | ubigint | final_selling_price × qty |
| showcase_fee, billing_mode | null | showcase berbayar (ditunda) |
| qty_refunded | | **(dihapus v2.0)** |

**`payments`**: `transaction_id` FK cascade, `amount` ubigint (nominal yang benar-benar masuk untuk pembayaran ini; pada Nominal Kelebihan = `received_amount`), `confirmed_by` FK wajib, `confirmed_at` index, `recon_status` default `unreconciled` (`ReconStatus`), `reconciled_by`, `reconciled_at`, `recon_note`. `reference_number` dan `duplicate_approved_by` **(dihapus v2.0)**.

**`overpayments`**: `transaction_id` FK cascade (UK, satu per transaksi), **`received_amount`** ubigint **(baru v2.0)** = Σ `payments.amount`, **`excess_amount`** ubigint **(ubah v2.0)**, sebelumnya `amount`; = received − total, `buyer_contact` null, `status` default `open` (`OverpaymentStatus`), `returned_by`, `returned_at`, `proof_path`, `note`.

#### Rekonsiliasi (migrasi `000005`, berganti nama, lihat §7.5)
**`recon_imports`** **(baru v2.0)**
| Kolom | Tipe | Null | Keterangan |
|---|---|:-:|---|
| original_name | string | | nama file asli |
| file_path | string | | disk privat |
| mapping | json | | pemetaan kolom yang dipakai |
| date_from, date_to | date | ✔ | rentang waktu baris CSV; null jika tidak ada baris sukses |
| rows_total, rows_new, rows_duplicate, rows_skipped | uint | | rows_skipped = baris status gagal/tidak valid |
| skip_reasons | json | ✔ | nomor baris dan alasan baris dilewati (§8.1: baris gagal dicatat di ringkasan) |
| matched_count, review_count, unidentified_count | uint | | hasil `autoMatch` |
| imported_by | FK wajib | | |

**`bank_mutations`**
| Kolom | Tipe | Null | Keterangan |
|---|---|:-:|---|
| recon_import_id | FK | ✔ | **(baru v2.0)**; null untuk input manual |
| source | string(10) | | **(baru v2.0)** `csv` / `manual` |
| row_hash | string(64) | ✔ | **(baru v2.0)** UK; sha256 dari waktu + nominal + merchant_ref + kolom mentah kunci; null untuk manual |
| date | date | | index (tanggal WIB dari occurred_at) |
| occurred_at | timestamp | | wajib untuk CSV **(ubah v2.0)** |
| amount | ubigint | | nominal bruto yang dibayar pembeli |
| mdr_fee | ubigint | ✔ | **(baru v2.0)** jika CSV menyediakan |
| merchant_ref | string(64) | ✔ | **(ubah v2.0)** dari `reference_number`; hanya informasi |
| raw_data | json | ✔ | baris asli |
| payment_id | FK | ✔ | UK, pasangan 1:1 |
| status | string(20) | | `MutationStatus` |
| audit_log_id | FK | ✔ | rujukan log pembatalan kasir (FR-REK-08) |
| note | text | ✔ | |
| created_by | FK wajib | | |

**`reconciliation_days`**: `date` UK, `merchant_total` ubigint null (opsional v2.0), `system_total` ubigint default 0, `status` default `open` (`ReconDayStatus`), `closed_by`, `closed_at`, `note`.

**`unfunded_claims`**: `transaction_id` FK, `amount` ubigint (bisa sebagian, D4), `reason`, `proposed_by` FK wajib, `status` default `proposed` (`ClaimStatus`), `decided_by`, `decided_at`, `decision_note`, `payout_period_id` FK null.

`refunds`, `refund_items` **(dihapus v2.0)**.

#### Pencairan (migrasi `000002` untuk `payout_periods`, `000006` sisanya)
**`payout_periods`**: `code` string(30) UK `PCR-YYYYMMDD`, `starts_at`, `ends_at`, `pay_date` date, `status` default `draft` (`PayoutPeriodStatus`), `summary` json (total & hasil cek invarian), `submitted_by`, `submitted_at`, `approved_by`, `approved_at`, `decision_note`, `rejection_note`, `has_conflict` boolean, `recalculated_at`.

**`payout_adjustments`**: `payout_period_id` FK cascade, `supplier_id` FK, `amount` bigint bertanda, `reason` text wajib, `created_by` FK wajib.

**`payouts`**
| Kolom | Tipe | Keterangan |
|---|---|---|
| payout_period_id | FK cascade | |
| recipient_type | string(20) | `RecipientType`: supplier / manager |
| supplier_id | FK null | null untuk pengelola |
| gross | ubigint | supplier: Σ base × qty + ganti rugi opname; pengelola: Σ komisi + Σ biaya dingin |
| deductions | ubigint | supplier: Σ komisi; pengelola: MDR + TANPA_DANA + ganti rugi opname |
| adjustments | bigint | supplier: Σ penyesuaian; pengelola: −Σ penyesuaian supplier (D12) |
| net | bigint | gross − deductions + adjustments; supplier wajib ≥ 0 |
| bank_name, account_number, account_holder | string null | snapshot rekening saat disetujui |
| bank_changed | boolean | rekening berbeda dari periode lalu |
| transfer_fee | ubigint | biaya transfer GoPay (jika ada), di luar invarian |
| status | string(20) | `PayoutStatus` |
| proof_path, paid_at, paid_by, note | | |
| carried_in, carried_out, payable | | **(dihapus v2.0)**; `net` sudah final karena tidak ada saldo terbawa |

UK `(payout_period_id, recipient_type, supplier_id)`.

**`payout_lines`**: `payout_id` FK cascade, `source` string(30) (`PayoutLineSource`), `reference_type`/`reference_id` morph null, `amount` bigint bertanda, `description`.

**`bank_account_corrections`**: `payout_id` FK cascade, `bank_name`, `account_number`, `account_holder`, `reason`, `requested_by` FK wajib, `status` default `requested`, `decided_by`, `decided_at`, `decision_note`.

### 7.4 Enum
| Enum | Nilai v2.0 | Perubahan |
|---|---|---|
| `AccountType` | operational, portal | |
| `Role` | admin, dosen, kasir | |
| `UserStatus` | pending_approval, active, inactive | |
| `SupplierType` | civitas, external | |
| `RecordStatus` | active, inactive | |
| `ShowcaseType` | general_shelf, fridge, cabinet | cabinet ditunda |
| `PlacementStatus` | active, ended | |
| `StockMovementType` | in, sale, transfer_out, transfer_in, return_to_supplier, damaged, expired, opname_adjust | `refund_restock` dihapus |
| `MovementStatus` | pending, verified, rejected | |
| `OpnameStatus` | submitted, approved, rejected | |
| `CheckoutStatus` | open, confirmed, cancelled | |
| `TransactionStatus` | paid, unfunded | `partially_refunded`, `refunded` dihapus |
| `ReconStatus` | unreconciled, matched, needs_review, no_mutation | `needs_review` baru |
| `MutationStatus` | matched, unidentified, needs_review, returned | `needs_review` baru |
| `ReconDayStatus` | open, closed | |
| `OverpaymentStatus` | open, returned | |
| `ClaimStatus` | proposed, approved, rejected | |
| `RequestStatus` | requested, approved, rejected | |
| `PayoutPeriodStatus` | draft, submitted, approved, partially_paid, completed | |
| `PayoutStatus` | unpaid, paid, failed | |
| `RecipientType` | supplier, manager | |
| `PayoutLineSource` | base_sales, commission, cold_fee, unfunded, stock_loss, adjustment, mdr | `purchase_price` → `base_sales`, `markup` → `commission`; `refund`, `carry` dihapus |
| `DashboardPeriod` | today, week, month, year | |
| `RefundStatus` | | **dihapus** |

### 7.5 Perubahan terhadap migrasi `2026_11_10_*`
Skema v2.0 diterapkan dengan **mengubah file migrasi yang ada** lalu `php artisan migrate:fresh --seed` (TD-6). Tidak ada migrasi alter.

| File | Perubahan |
|---|---|
| `000001_create_master_data_tables` | `products.purchase_price` → `base_selling_price` |
| `000002_create_system_tables` | Tidak ada perubahan struktur (kunci setting diatur di `Settings`/seeder) |
| `000003_create_stock_tables` | `stock_opname_lines.purchase_price_snapshot` → `supplier_net_snapshot` |
| `000004_create_pos_tables` | `pos_checkouts`: hapus `reference_number`. `transactions`: tambah `note`. `transaction_items`: ganti kolom harga sesuai §7.3, hapus `qty_refunded`. `payments`: hapus `reference_number`, `duplicate_approved_by`. `overpayments`: `amount` → `excess_amount`, tambah `received_amount`, UK `transaction_id` |
| `000005_create_refund_and_reconciliation_tables` | **Ganti nama** jadi `000005_create_reconciliation_tables`. Hapus `refunds`, `refund_items`. Tambah `recon_imports` (sebelum `bank_mutations`). `bank_mutations`: tambah `recon_import_id`, `source`, `row_hash` UK, `mdr_fee`; `reference_number` → `merchant_ref` |
| `000006_create_payout_tables` | `payouts`: hapus `carried_in`, `carried_out`, `payable` |

Seeder (`DemoSeeder`) disesuaikan ke contoh PRD 5.3 dan 5.4 v2.0.

### 7.6 Rumus & invarian (dalam istilah kolom)
Per baris transaksi (dihitung `PriceCalculator`, disimpan di `transaction_items`):
```
cold_fee            = placement.cold_fee_override ?? showcase.cold_fee
final_selling_price = base_selling_price + cold_fee
commission_unit     = round_half_up(base_selling_price × commission_bp / 10000)   // per unit (TD-4)
supplier_net_unit   = base_selling_price − commission_unit
subtotal            = final_selling_price × qty
transactions.total  = Σ subtotal
```
Implementasi pembulatan dengan bilangan bulat (tanpa float): `intdiv(base × bp + 5000, 10000)`. Contoh: 3.333 × 1500 = 4.999.500 → (4.999.500 + 5.000) div 10.000 = 500.

Per periode, transaksi yang masuk adalah transaksi `paid`/`unfunded` yang **semua pembayarannya `matched`** (atau punya klaim TANPA_DANA yang disetujui) dan belum punya `payout_period_id` (FR-REK-05).
```
supplier.gross       = Σ base_selling_price × qty + Σ ganti_rugi_opname
supplier.deductions  = Σ commission_unit × qty
supplier.adjustments = Σ payout_adjustments.amount
supplier.net         = gross − deductions + adjustments          // ditolak jika < 0

manager.gross        = Σ commission_unit × qty + Σ cold_fee × qty
manager.deductions   = mdr + Σ unfunded_claims.amount (disetujui) + Σ ganti_rugi_opname
manager.adjustments  = − Σ payout_adjustments.amount             // D12
manager.net          = gross − deductions + adjustments
```
**Invarian** (wajib sama sebelum diajukan):
```
QRIS_masuk = Σ bank_mutations.amount (matched ke pembayaran transaksi periode ini)
           − mdr
           − Σ overpayments.excess_amount (transaksi periode ini)

QRIS_masuk = Σ supplier.net + manager.net
```
Kenapa seimbang: jumlah semua `net` = Σ (base + cold) × qty − mdr − unfunded = Σ total transaksi − mdr − unfunded. Mutasi yang cocok berisi Σ total + kelebihan bayar dari transaksi yang dananya masuk. Transaksi TANPA_DANA tidak punya mutasi, jadi totalnya keluar dari QRIS_masuk sebesar klaimnya. Ganti rugi opname dan penyesuaian saling meniadakan antara supplier dan pengelola.

> Bentuk ini setara dengan invarian PRD 5.2 (`Σ QRIS masuk = Σ diterima supplier + pendapatan_pengelola − Σ penyesuaian supplier`), karena di PRD penyesuaian tidak dimasukkan ke pendapatan pengelola. Rumus `pendapatan_pengelola` di PRD 5.2 belum memuat ganti rugi opname minus (D1); lihat §14.

Pemeriksaan dengan contoh PRD v2.0:
- **5.3:** total 2 × 7.000 + 1 × 4.500 = 18.500. Supplier A 2 × 5.950 = 11.900; B 3.400; komisi 2 × 1.050 + 600 = 2.700; dingin 500. Jumlah 18.500 ✔.
- **5.4:** QRIS 700.000 + 225.000 + 120.000 + 500.000 = 1.545.000. Net A 595.000 + B 272.000 + C 425.000 + pengelola (228.000 + 25.000) = 1.545.000 ✔.

---

## 8. Algoritma rekonsiliasi

### 8.1 Impor CSV
1. Admin mengunggah file + pemetaan kolom (`occurred_at`, `amount`, `status` + nilai sukses, opsional `merchant_ref`, `mdr_fee`, format tanggal). Pemetaan terakhir disimpan di `csv_column_mapping` sebagai isian awal unggahan berikutnya (TD-1).
2. Baris dengan status selain sukses → `rows_skipped`. Baris yang gagal di-parse → `rows_skipped` + dicatat di ringkasan (tidak membatalkan seluruh impor).
3. `row_hash = sha256(occurred_at ISO + "|" + amount + "|" + merchant_ref + "|" + baris mentah yang dinormalkan)`. Jika hash sudah ada → `rows_duplicate`. Unggah ulang file yang sama tidak menambah data.
4. Baris baru disimpan `bank_mutations` dengan `status = unidentified`, `source = csv`.
5. Tanggal yang **sudah `closed`** tetap menerima mutasi baru, tetapi mutasi itu tidak ikut `autoMatch` dan tampil sebagai peringatan "hari sudah ditutup, buka ulang untuk memproses".

### 8.2 Pencocokan otomatis (`autoMatch`, TD-2)
Masukan: pembayaran `P` dengan `recon_status ∈ {unreconciled, needs_review}` dan mutasi `M` dengan `status ∈ {unidentified, needs_review}`, semuanya di rentang impor ± toleransi `t` (default 10 menit), dan tanggalnya belum `closed`. Pembayaran milik transaksi `unfunded` tidak ikut.

```
untuk setiap nominal a:
    Pa = pembayaran dengan amount = a, urut confirmed_at
    Ma = mutasi dengan amount = a, urut occurred_at
    bentuk klaster: graf dengan sisi p—m jika |p.confirmed_at − m.occurred_at| ≤ t,
                    klaster = komponen terhubung
    untuk setiap klaster K berisi Pk dan Mk:
        jika |Pk| = 0:            mutasi tetap unidentified
        jika |Mk| = 0:            pembayaran tetap unreconciled
        jika |Pk| = |Mk| dan untuk setiap i, |Pk[i].t − Mk[i].t| ≤ t:
                                  pasangkan Pk[i] ↔ Mk[i] → matched (urut waktu)
        selain itu:               semua anggota K → needs_review
```
Kenapa aman memasangkan urut waktu: dalam satu klaster semua nominal sama. Pasangan mana pun menghasilkan angka keuangan yang identik untuk transaksi, supplier, dan invarian. Yang penting hanya **transaksi mana yang tidak punya dana**, dan itu hanya terjadi jika jumlah pembayaran ≠ jumlah mutasi. Kasus itulah yang dikirim ke tinjauan manual. [Medium confidence: asumsinya jam laptop kasir dan jam GoPay selisihnya jauh di bawah `t`; perlu diuji dengan CSV asli.]

Contoh:
| Pembayaran Rp4.000 | Mutasi Rp4.000 | Hasil |
|---|---|---|
| 10.01, 10.03 | 10.02, 10.04 | Seimbang → 10.01↔10.02, 10.03↔10.04 matched |
| 10.01, 10.03 | 10.02 | Tidak seimbang → ketiganya needs_review |
| 10.01 | 10.30 | Beda klaster → pembayaran unreconciled, mutasi unidentified |

**Implementasi (v2.1):** pseudocode di atas ada di `App\Services\MutationMatcher::pair(payments, mutations, toleranceSeconds)`, fungsi murni tanpa database. Pembagian kerja:
- `ReconciliationService::autoMatch` memilih kandidat sesuai paragraf "Masukan" di atas, mengubahnya menjadi `{id, amount, at}` (`at` = `confirmed_at` untuk pembayaran, `occurred_at` untuk mutasi), memanggil matcher dengan `recon_time_tolerance_minutes × 60`, lalu menulis status di dalam `DB::transaction` + `lockForUpdate`.
- Toleransi dalam **detik**, perbandingan inklusif (`≤`). Selisih tepat = `t` masih cocok, `t` + 1 detik tidak. Pecahan detik diabaikan.
- Keluaran: `pairs` (payment_id → mutation_id), `needs_review_payment_ids`, `needs_review_mutation_ids`, `unmatched_payment_ids`, `unmatched_mutation_ids`. Entri "unmatched" adalah klaster satu sisi; `autoMatch` membiarkannya `unreconciled`/`unidentified` (bukan `needs_review`).
- Urutan dalam klaster: waktu, lalu id jika waktunya sama, agar hasilnya deterministik.

Nominal Kelebihan tidak butuh aturan khusus: `payments.amount` sudah berisi nominal yang benar-benar masuk (`received_amount`), jadi dicocokkan langsung dengan nominal mutasi.

### 8.3 Pencocokan manual & tutup hari
- `matchManually(payment, mutation, note)`: nominal harus sama, atau beda dengan catatan wajib (audit log). Anggota klaster lain yang tersisa kembali ke `unreconciled`/`unidentified` jika klasternya tidak lagi memuat pasangan.
- `markNoMutation(payment, note)`: dana terbukti tidak ada; transaksi ditahan dan bisa diusulkan TANPA_DANA.
- Hari bisa ditutup jika di tanggal itu tidak ada pembayaran `unreconciled`/`needs_review` dan tidak ada mutasi `needs_review`. `merchant_total` opsional; jika diisi, selisihnya ditampilkan.
- Hari tanpa transaksi ditutup manual lewat `closeEmptyDays` (D10).

---

## 9. Otorisasi

### 9.1 Matriks Gate × role
✔ = boleh, kondisi ditulis jika ada. Gate dari `app/Providers/AppServiceProvider.php`.

| Gate | Admin | Dosen | Kasir | Catatan v2.0 |
|---|:-:|:-:|:-:|---|
| `manage-users` | ✔ | | | |
| `approve-dosen` | | ✔ bukan dirinya | | |
| `manage-master-data` | ✔ | | | |
| `create-master-data` | ✔ | ✔ | | |
| `view-master-data` | ✔ | ✔ | | |
| `create-placement-for` | ✔ | ✔ bukan barangnya sendiri | | |
| `view-cost` | ✔ | ✔ | | Arti v2.0: melihat komisi & hak bersih supplier |
| `manage-showcases` | ✔ | | | |
| `record-stock` | ✔ | | ✔ | |
| `view-stock` | ✔ | ✔ | ✔ | |
| `verify-stock` | ✔ | | | |
| `decide-opname` | ✔ jika penghitung Kasir | ✔ jika penghitung Admin | | bukan penghitungnya sendiri |
| `use-pos` | ✔ | | ✔ | |
| `view-transaction` | ✔ | ✔ | ✔ miliknya | |
| `view-cashier-recap` | ✔ | ✔ | | |
| `view-finance` | ✔ | ✔ | | |
| `reconcile` | ✔ | | | Mencakup impor CSV, pencocokan, kelebihan bayar |
| `propose-unfunded` | ✔ | | | |
| `manage-payouts` | ✔ | | | |
| `decide` | | ✔ | | |
| `decide-payout` | | ✔ jika `submitted` | | |
| `manage-settings` | ✔ | | | Perubahan komisi tetap lewat persetujuan Dosen |
| `view-settings` | ✔ | ✔ | | |
| `view-audit` | ✔ | ✔ | | |
| `view-report` | ✔ | ✔ | ✔ hanya LAP-01 | |
| `approve-duplicate-reference` | | | | **dihapus v2.0** |
| `request-refund`, `decide-refund`, `pay-refund` | | | | **dihapus v2.0** |

### 9.2 Aturan pemisahan tugas (PRD 4.3)
- Admin tidak bisa menyetujui pencairan, perubahan komisi, TANPA_DANA, koreksi rekening, atau akun Dosen; Admin tidak menggantikan Dosen.
- Dosen tidak bisa mengubah angka pencairan, hanya setuju/tolak. Konflik kepentingan (Dosen juga supplier di periode itu) → catatan wajib, tercatat di audit log dan LAP-03.
- Middleware `role:` hanya mengelompokkan route; keputusan akhir tetap di Gate.

### 9.3 Data yang tidak boleh sampai ke Kasir
Respons HTML/JSON untuk Kasir (POS, riwayat, struk, LAP-01) **tidak boleh memuat**: `commission_bp`, `commission_unit`, `supplier_net_unit`, rekening supplier, laporan margin (LAP-02/03), dan data transaksi kasir lain. Harga yang tampil ke Kasir hanya `final_selling_price`. Ini diuji dengan feature test yang memeriksa isi respons.

---

## 10. Route & job terjadwal

### 10.1 Route (v2.0)
Hanya route domain; route auth (`masuk`, `keluar`, `password`), `/`, `portal`, dan `dashboard` tetap. Total 98 route setelah implementasi v2.0 (`php artisan route:list --except-vendor`, dicek 10 Des 2026).

| Modul | Metode & URI | Nama | Gate | Status |
|---|---|---|---|---|
| POS | GET `kasir` | pos.index | use-pos | |
| | POST `kasir/checkout` | pos.open | use-pos | |
| | POST `kasir/checkout/{checkout}/konfirmasi` | pos.confirm | use-pos | Payload v2.0: `mode` (exact/overpaid), `received_amount`, `payments[]`; tanpa `reference_number` |
| | POST `kasir/checkout/{checkout}/batal` | pos.cancel | use-pos | |
| | GET `kasir/struk/{transaction}` | pos.receipt | view-transaction | |
| Transaksi | GET `transaksi`, `transaksi/{transaction}` | transactions.index/show | view-transaction | |
| | POST `transaksi/{transaction}/tanpa-dana` | unfunded.store | propose-unfunded | |
| | POST `transaksi/{transaction}/refund` | refunds.store | | **dihapus v2.0** |
| Refund | GET `refund`, `refund/{refund}`, `refund/{refund}/bukti`; POST `refund/{refund}/keputusan`, `refund/{refund}/transfer` | refunds.* | | **dihapus v2.0** |
| Kelebihan bayar | GET `kelebihan-bayar` | overpayments.index | reconcile | |
| | POST `kelebihan-bayar/{overpayment}/kembalikan` | overpayments.return | reconcile | |
| Rekonsiliasi | GET `rekonsiliasi` | recon.index | view-finance | |
| | POST `rekonsiliasi/impor` | recon.import | reconcile | **baru v2.0** |
| | GET `rekonsiliasi/impor/{import}` | recon.imports.show | view-finance | **baru v2.0**: ringkasan hasil impor |
| | GET `rekonsiliasi/hari/{date}` | recon.show | view-finance | |
| | POST `rekonsiliasi/pembayaran/{payment}` | recon.payment | reconcile | Aksi: cocokkan manual dengan `mutation_id`, tandai no_mutation, reset |
| | POST `rekonsiliasi/hari/{date}/cocokkan-semua` | recon.match-all | reconcile | **ubah v2.0**: menjalankan `autoMatch` untuk tanggal itu |
| | POST `rekonsiliasi/hari/{date}/mutasi` | recon.unidentified | reconcile | input mutasi manual |
| | POST `rekonsiliasi/hari/{date}/total-merchant` | recon.merchant-total | reconcile | opsional |
| | POST `rekonsiliasi/hari/{date}/tutup`, `.../buka` | recon.close/reopen | reconcile | |
| | POST `rekonsiliasi/mutasi/{mutation}/kembalikan` | recon.return | reconcile | |
| | POST `rekonsiliasi/tutup-hari-kosong` | recon.close-empty | reconcile | |
| Pencairan | GET `pencairan`, `pencairan/{period}` | payouts.index/show | view-finance | |
| | POST `pencairan` | payouts.generate | manage-payouts | |
| | POST `pencairan/{period}/hitung-ulang`, `/ajukan` | payouts.recalculate/submit | manage-payouts | |
| | POST `pencairan/{period}/keputusan` | payouts.decide | decide-payout | |
| | POST `pencairan/{period}/penyesuaian`; DELETE `pencairan/penyesuaian/{adjustment}` | payouts.adjustments.* | manage-payouts | |
| | POST `pencairan/transfer/{payout}`; GET `.../bukti`; POST `.../koreksi-rekening` | payouts.transfer/proof/bank-correction | manage-payouts | |
| Persetujuan | GET `persetujuan` | approvals.index | decide | |
| | POST `persetujuan/akun/{candidate}` | approvals.dosen | approve-dosen | |
| | POST `persetujuan/komisi/{changeRequest}` | approvals.commission | decide | **ubah v2.0** dari `persetujuan/markup` / approvals.markup |
| | POST `persetujuan/rekening/{correction}` | approvals.bank-correction | decide | |
| | POST `persetujuan/tanpa-dana/{claim}` | approvals.unfunded | decide | |
| Pengaturan | GET/PUT `pengaturan` | settings.edit/update | view-settings / manage-settings | |
| | POST `pengaturan/komisi` | settings.commission | manage-settings | **ubah v2.0** dari `pengaturan/markup` / settings.markup |
| Master data | `supplier`, `produk`, `produk/{product}/penempatan`, `penempatan/*`, `showcase` | suppliers.*, products.*, placements.*, showcases.* | manage/create/view-master-data, create-placement-for, manage-showcases | Field `purchase_price` → `base_selling_price` |
| Stok | `stok`, `stok/masuk*`, `stok/pindah`, `stok/keluar`, `stok/riwayat`, `stok/mutasi/{movement}/verifikasi`, `stok/opname*` | stock.* | record/view/verify-stock, decide-opname | |
| Laporan | GET `laporan`, `laporan/{code}/unduh` | reports.index/download | view-report | |
| | GET `rekap-kasir` | cashier-recap | role admin, dosen | rekap per kasir |
| Audit | GET `audit-log`, `audit-log/pembatalan-kasir` | audit.index/cancellations | view-audit | |
| Akun | `pengguna*` | users.* | manage-users | |

### 10.2 Job terjadwal (`routes/console.php`)
| Perintah | Jadwal | Fungsi |
|---|---|---|
| `payout:generate` | tiap jam menit ke-5, `withoutOverlapping` | Membuat draf setelah cutoff terakhir (default Jumat 00.00 → draf Jumat 00.05). Idempoten |
| `accounts:deactivate-expired` | harian 00.01 | Menonaktifkan akun yang `active_until`-nya lewat |
| `backup:database` | harian 02.00 | Backup database ke disk privat |

---

## 11. Keputusan teknis

| # | Keputusan | Alternatif ditolak | Alasan & trade-off |
|---|---|---|---|
| **TD-1** | Pemetaan kolom CSV fleksibel per unggahan, pemetaan terakhir disimpan di `settings.csv_column_mapping` | Hardcode header CSV GoPay | Format ekspor belum diketahui dan bisa berubah. Trade-off: Admin mengonfirmasi pemetaan saat unggah pertama |
| **TD-2** | **Dalam klaster nominal sama (±toleransi), jika jumlah pembayaran = jumlah mutasi → pasangkan urut waktu; jika berbeda → seluruh klaster `needs_review`** (diputuskan pengguna 5 Des 2026, menggantikan versi 2.0) | (a) Semua klaster berisi >1 kandidat → manual; (b) greedy berdasarkan selisih detik terdekat | (a) membuat antrean manual besar karena harga kios sedikit dan berulang. (b) bisa diam-diam salah memilih transaksi yang dananya tidak ada. Memasangkan klaster seimbang tidak mengubah angka keuangan apa pun (§8.2) |
| **TD-3** | Hapus tabel/kolom refund & saldo terbawa (skema bersih) | Biarkan kolom mati | Menghilangkan dead code, menyederhanakan invarian dan query pencairan |
| **TD-4** | Pembulatan komisi half-up per unit | Pembulatan di total periode | Menjamin `base = supplier_net_unit + commission_unit` di setiap baris, sehingga LAP-02 dan LAP-04 selalu cocok sampai Rp1 |
| **TD-5** | Kelebihan bayar dicatat di layar bayar POS | Ditemukan saat rekonsiliasi | Nominal masuk tercatat sejak transaksi, jadi pencocokan CSV langsung memakai `payments.amount` |
| **TD-6** | **Ubah 6 migrasi `2026_11_10_*` + `migrate:fresh`** | Migrasi alter baru | Belum ada data produksi dan hosting belum ditentukan. Riwayat migrasi tetap bersih. Trade-off: database lokal/demo harus di-reset (`migrate:fresh --seed`) |
| **TD-7** | **Aturan visual lama dinyatakan usang** (token `@theme`, komponen tema C, `FoundationTest`), kodenya tidak disentuh | Menghapusnya sekarang | UI akan dirombak; menghapus sekarang menambah pekerjaan tanpa manfaat. `FoundationTest` tetap jalan sampai rombakan UI memutuskan penggantinya |

---

## 12. Security, error handling & edge case

1. **Otorisasi:** semua aksi lewat Gate (§9). File bukti dan CSV hanya disajikan lewat controller yang memeriksa Gate, tidak lewat `public/`.
2. **Konkurensi:** penomoran `TRX` memakai `DB::transaction` + `lockForUpdate()` pada `daily_sequences`. Satu checkout `open` per user dijaga constraint unik `pos_checkouts_one_open_unique` (409 jika membuka yang kedua). `autoMatch` dijalankan di dalam transaksi dengan `lockForUpdate` atas baris yang diproses supaya dua impor bersamaan tidak memasangkan baris yang sama.
3. **Impor CSV:**
   - Unggah ulang idempoten lewat `row_hash` unik.
   - Pemetaan harus menunjuk ke nominal **bruto**. Jika merchant hanya menyediakan netto, MDR dihitung lewat `mdr_bp` dan dicatat di `mdr_fee`.
   - Baris rusak tidak membatalkan impor; dicatat di ringkasan.
   - Batas ukuran file dan validasi MIME (`text/csv`, `text/plain`) di controller, mengikuti konvensi validasi yang ada (belum ada folder `app/Http/Requests`).
   - Nilai sel yang diawali `=`, `+`, `-`, `@` tidak dieksekusi (hanya disimpan sebagai teks di `raw_data`). Saat diekspor ulang ke CSV laporan, nilai itu diberi prefix `'` untuk mencegah formula injection.
4. **Laptop mati sebelum struk tampil:** kasir mengecek riwayat dan membuat ulang transaksi dengan `note`. **Risiko:** jika transaksi pertama ternyata sudah tersimpan, akan ada dua transaksi untuk satu mutasi, dan stok terpotong dua kali. Ini terdeteksi saat rekonsiliasi (satu pembayaran tersisa `unreconciled` → `no_mutation`) dan diselesaikan lewat TANPA_DANA + koreksi stok lewat opname. Tanpa nomor referensi, sistem tidak bisa menolaknya di awal.
5. **Penyesuaian negatif:** `PayoutService::addAdjustment` melempar `ValidationException` jika `net` supplier menjadi < 0. Hal yang sama dicek ulang saat hitung ulang dan saat pengajuan, karena TANPA_DANA tidak memengaruhi `net` supplier, tetapi penghapusan transaksi dari periode bisa.
6. **Opname minus (D1):** ganti rugi ke supplier = `|difference| × supplier_net_snapshot`, dibebankan ke pengelola di periode saat opname disetujui. Dasar 85% (hak supplier) diputuskan pengguna 10 Des 2026 (Q2): supplier menerima sama seperti jika barang itu terjual.
7. **Perubahan komisi saat checkout terbuka:** checkout yang sudah `open` memakai `commission_bp` yang terkunci saat Bayar (D2).
8. **Data uang:** semua integer; tidak ada float di perhitungan. Transaksi `paid` dan pencairan `approved` tidak di-update.

---

## 13. Strategi pengujian

Pest, SQLite in-memory. Milestone dianggap selesai jika AC-nya punya test yang lulus, Pint bersih, dan Larastan bersih.

1. **Unit (`tests/Unit/`)**
   - `PriceCalculator`: harga akhir (base + cold_fee), komisi half-up (3.333 → 500), `supplier_net_unit`, dan identitas `base = net + commission` untuk rentang nilai acak.
   - Algoritma klaster `autoMatch` sebagai fungsi murni: klaster seimbang, tidak seimbang, beda klaster, rantai waktu yang menyambung (10.00, 10.09, 10.18 dengan t = 10).
2. **Feature (`tests/Feature/`)**
   - **POS:** Nominal Pas; Nominal Kelebihan membuat `overpayments` dengan `excess_amount` benar; pembayaran kurang + pembayaran kedua; batal dengan alasan; payload `reference_number` diabaikan; respons Kasir tidak memuat komisi (§9.3).
   - **Refund dihapus:** route `refund*` mengembalikan 404.
   - **Impor CSV:** multi-hari, pemetaan kolom, baris gagal dilewati, unggah ulang tidak menambah data, hari `closed` tidak diproses.
   - **Pencocokan:** klaster seimbang → matched urut waktu; tidak seimbang → needs_review; pencocokan manual; Nominal Kelebihan cocok dengan mutasi sebesar `received_amount`; tutup hari ditolak jika masih ada `needs_review`.
   - **Pencairan:** angka contoh PRD 5.4 (595.000 / 272.000 / 425.000 / 228.000 / 25.000); invarian seimbang termasuk TANPA_DANA dan ganti rugi opname; penyesuaian yang membuat net < 0 ditolak; transfer dari GoPay; idempotensi `payout:generate`.
   - **Komisi:** pengajuan & persetujuan Dosen; transaksi lama tetap memakai snapshot.
   - **Laporan & otorisasi:** LAP-01..04, LAP-08 PDF/CSV dengan kolom baru; matriks Gate §9.1.
3. **Test yang terdampak:** `RefundTest.php` akan **dihapus** (butuh izin pengguna di tahap tasks). Bagian refund di `PayoutTest`, `StockTest`, `PagesTest` diperbarui. `FoundationTest` tidak disentuh (TD-7).
4. **Quality gate:** `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `composer analyse` (Larastan level 5).

---

## 14. Pertanyaan terbuka

| # | Pertanyaan | Dampak jika belum dijawab |
|---|---|---|
| Q1 | Contoh **CSV asli GoPay Merchant**: nama kolom, format tanggal, apakah waktunya waktu transaksi atau settlement, nominal bruto atau netto (PRD 13.2 no. 1) | Pemetaan default dan toleransi waktu masih tebakan; TD-2 belum teruji dengan data nyata |
| Q2 | ~~Dasar nilai ganti rugi **opname minus** (D1): `supplier_net_unit` (85%) atau `base_selling_price` (100%)?~~ **Terjawab 10 Des 2026: `supplier_net_unit` (85%).** | Kolom `supplier_net_snapshot` dan rumus `stock_loss`. PRD 5.2 perlu menambahkan komponen ini ke pendapatan pengelola |
| Q3 | Izin menghapus `tests/Feature/RefundTest.php` | Diperlukan di tahap tasks |
| Q4 | Toleransi waktu default 10 menit cukup kecil untuk menghindari klaster panjang saat ramai? | Bisa diturunkan lewat `recon_time_tolerance_minutes` setelah melihat CSV asli |
