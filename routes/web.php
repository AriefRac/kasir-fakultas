<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CashierRecapController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OverpaymentController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\PlacementController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware(['auth', 'usable'])->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/portal', [HomeController::class, 'portal'])->middleware('password.changed')->name('portal');
    Route::get('/', [HomeController::class, 'index'])->middleware('password.changed')->name('home');

    Route::middleware(['password.changed', 'operational'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->middleware('role:admin,dosen')->name('dashboard');

        // Kasir (POS) — FR-POS
        Route::middleware('role:admin,kasir')->prefix('kasir')->name('pos.')->group(function () {
            Route::get('/', [PosController::class, 'index'])->name('index');
            Route::post('/checkout', [PosController::class, 'open'])->name('open');
            Route::post('/checkout/{checkout}/konfirmasi', [PosController::class, 'confirm'])->name('confirm');
            Route::post('/checkout/{checkout}/batal', [PosController::class, 'cancel'])->name('cancel');
            Route::get('/struk/{transaction}', [PosController::class, 'receipt'])->name('receipt');
        });

        // Riwayat transaksi & refund — LAP-01, FR-RFD
        Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transaksi/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::post('/transaksi/{transaction}/refund', [RefundController::class, 'store'])->middleware('role:admin,kasir')->name('refunds.store');
        Route::post('/transaksi/{transaction}/tanpa-dana', [ReconciliationController::class, 'proposeUnfunded'])->middleware('role:admin')->name('unfunded.store');

        Route::middleware('role:admin,dosen')->group(function () {
            Route::get('/refund', [RefundController::class, 'index'])->name('refunds.index');
            Route::get('/refund/{refund}', [RefundController::class, 'show'])->name('refunds.show');
            Route::get('/refund/{refund}/bukti', [RefundController::class, 'proof'])->name('refunds.proof');
            Route::get('/rekap-kasir', CashierRecapController::class)->name('cashier-recap');
        });
        Route::post('/refund/{refund}/keputusan', [RefundController::class, 'decide'])->middleware('role:dosen')->name('refunds.decide');
        Route::post('/refund/{refund}/transfer', [RefundController::class, 'pay'])->middleware('role:admin')->name('refunds.pay');

        // Stok — FR-STK
        Route::prefix('stok')->name('stock.')->group(function () {
            Route::get('/', [StockController::class, 'index'])->name('index');
            Route::get('/riwayat', [StockController::class, 'movements'])->name('movements');
            Route::middleware('role:admin,kasir')->group(function () {
                Route::get('/masuk', [StockController::class, 'createReceipt'])->name('receipts.create');
                Route::post('/masuk', [StockController::class, 'storeReceipt'])->name('receipts.store');
                Route::get('/masuk/{receipt}', [StockController::class, 'showReceipt'])->name('receipts.show');
                Route::get('/masuk/{receipt}/pdf', [StockController::class, 'receiptPdf'])->name('receipts.pdf');
                Route::get('/pindah', [StockController::class, 'createTransfer'])->name('transfers.create');
                Route::post('/pindah', [StockController::class, 'storeTransfer'])->name('transfers.store');
                Route::get('/keluar', [StockController::class, 'createOutgoing'])->name('outgoing.create');
                Route::post('/keluar', [StockController::class, 'storeOutgoing'])->name('outgoing.store');
                Route::get('/opname/baru', [StockOpnameController::class, 'create'])->name('opnames.create');
                Route::post('/opname', [StockOpnameController::class, 'store'])->name('opnames.store');
            });
            Route::post('/mutasi/{movement}/verifikasi', [StockController::class, 'verify'])->middleware('role:admin')->name('movements.verify');
            Route::get('/opname', [StockOpnameController::class, 'index'])->name('opnames.index');
            Route::get('/opname/{opname}', [StockOpnameController::class, 'show'])->name('opnames.show');
            Route::post('/opname/{opname}/keputusan', [StockOpnameController::class, 'decide'])->middleware('role:admin,dosen')->name('opnames.decide');
        });

        // Master data — FR-MD
        Route::middleware('role:admin,dosen')->group(function () {
            Route::resource('supplier', SupplierController::class)->except(['destroy'])->parameters(['supplier' => 'supplier'])->names('suppliers');
            Route::resource('produk', ProductController::class)->except(['destroy'])->parameters(['produk' => 'product'])->names('products');
            Route::post('/produk/{product}/penempatan', [PlacementController::class, 'store'])->name('placements.store');
            Route::get('/penempatan/{placement}/ubah', [PlacementController::class, 'edit'])->name('placements.edit');
            Route::put('/penempatan/{placement}', [PlacementController::class, 'update'])->name('placements.update');
            Route::post('/penempatan/{placement}/akhiri', [PlacementController::class, 'end'])->name('placements.end');
            Route::resource('showcase', ShowcaseController::class)->except(['destroy', 'show'])->parameters(['showcase' => 'showcase'])->names('showcases');
        });

        // Keuangan — FR-REK, FR-PCR
        Route::middleware('role:admin,dosen')->group(function () {
            Route::get('/rekonsiliasi', [ReconciliationController::class, 'index'])->name('recon.index');
            Route::get('/rekonsiliasi/hari/{date}', [ReconciliationController::class, 'show'])->name('recon.show');
            Route::get('/kelebihan-bayar', [OverpaymentController::class, 'index'])->name('overpayments.index');
            Route::get('/pencairan', [PayoutController::class, 'index'])->name('payouts.index');
            Route::get('/pencairan/{period}', [PayoutController::class, 'show'])->name('payouts.show');
            Route::get('/pencairan/transfer/{payout}/bukti', [PayoutController::class, 'proof'])->name('payouts.proof');
        });
        Route::middleware('role:admin')->group(function () {
            Route::post('/rekonsiliasi/hari/{date}/total-merchant', [ReconciliationController::class, 'merchantTotal'])->name('recon.merchant-total');
            Route::post('/rekonsiliasi/hari/{date}/tutup', [ReconciliationController::class, 'close'])->name('recon.close');
            Route::post('/rekonsiliasi/hari/{date}/buka', [ReconciliationController::class, 'reopen'])->name('recon.reopen');
            Route::post('/rekonsiliasi/hari/{date}/cocokkan-semua', [ReconciliationController::class, 'matchAll'])->name('recon.match-all');
            Route::post('/rekonsiliasi/hari/{date}/mutasi', [ReconciliationController::class, 'addUnidentified'])->name('recon.unidentified');
            Route::post('/rekonsiliasi/tutup-hari-kosong', [ReconciliationController::class, 'closeEmpty'])->name('recon.close-empty');
            Route::post('/rekonsiliasi/pembayaran/{payment}', [ReconciliationController::class, 'updatePayment'])->name('recon.payment');
            Route::post('/rekonsiliasi/mutasi/{mutation}/kembalikan', [ReconciliationController::class, 'returnUnidentified'])->name('recon.return');
            Route::post('/kelebihan-bayar/{overpayment}/kembalikan', [OverpaymentController::class, 'markReturned'])->name('overpayments.return');
            Route::post('/pencairan', [PayoutController::class, 'generate'])->name('payouts.generate');
            Route::post('/pencairan/{period}/hitung-ulang', [PayoutController::class, 'recalculate'])->name('payouts.recalculate');
            Route::post('/pencairan/{period}/penyesuaian', [PayoutController::class, 'addAdjustment'])->name('payouts.adjustments.store');
            Route::delete('/pencairan/penyesuaian/{adjustment}', [PayoutController::class, 'removeAdjustment'])->name('payouts.adjustments.destroy');
            Route::post('/pencairan/{period}/ajukan', [PayoutController::class, 'submit'])->name('payouts.submit');
            Route::post('/pencairan/transfer/{payout}', [PayoutController::class, 'recordTransfer'])->name('payouts.transfer');
            Route::post('/pencairan/transfer/{payout}/koreksi-rekening', [PayoutController::class, 'requestBankCorrection'])->name('payouts.bank-correction');
        });
        Route::post('/pencairan/{period}/keputusan', [PayoutController::class, 'decide'])->middleware('role:dosen')->name('payouts.decide');

        // Kotak persetujuan Dosen — SCR-21
        Route::middleware('role:dosen')->prefix('persetujuan')->name('approvals.')->group(function () {
            Route::get('/', [ApprovalController::class, 'index'])->name('index');
            Route::post('/markup/{changeRequest}', [ApprovalController::class, 'markup'])->name('markup');
            Route::post('/tanpa-dana/{claim}', [ApprovalController::class, 'unfunded'])->name('unfunded');
            Route::post('/akun/{candidate}', [ApprovalController::class, 'dosen'])->name('dosen');
            Route::post('/rekening/{correction}', [ApprovalController::class, 'bankCorrection'])->name('bank-correction');
        });

        // Sistem
        Route::middleware('role:admin')->group(function () {
            Route::resource('pengguna', UserController::class)->except(['destroy', 'show'])->parameters(['pengguna' => 'user'])->names('users');
            Route::post('/pengguna/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
            Route::post('/pengguna/{user}/status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/pengaturan/markup', [SettingController::class, 'requestMarkup'])->name('settings.markup');
        });
        Route::middleware('role:admin,dosen')->group(function () {
            Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
            Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
            Route::get('/audit-log/pembatalan-kasir', [AuditLogController::class, 'cancellations'])->name('audit.cancellations');
        });

        // Laporan — FR-LAP
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/{code}/unduh', [ReportController::class, 'download'])->name('reports.download');
    });
});
