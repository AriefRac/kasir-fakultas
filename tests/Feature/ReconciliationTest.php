<?php

use App\Enums\MutationStatus;
use App\Enums\OverpaymentStatus;
use App\Enums\ReconDayStatus;
use App\Enums\TransactionStatus;
use App\Models\AuditLog;
use App\Models\BankMutation;
use App\Models\ReconciliationDay;
use App\Models\UnfundedClaim;
use App\Services\CheckoutService;
use App\Services\PayoutService;
use App\Services\ReconciliationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

it('shows the difference between merchant total and system total and closes only when every payment is checked', function () {
    $placement = placementWithStock(stock: 10);
    $admin = admin();
    $transaction = sell(kasir(), [[$placement, 2]]);
    $service = app(ReconciliationService::class);

    $day = $service->day(today());
    $service->setMerchantTotal($day, 9000, $admin);
    expect($day->refresh()->difference())->toBe(9000 - 10000);

    expect(fn () => $service->close($day, $admin))->toThrow(ValidationException::class);

    $service->matchPayment($transaction->payments->first(), $admin);
    $service->setMerchantTotal($day, 10000, $admin);
    $service->close($day->refresh(), $admin);
    expect($day->refresh()->status)->toBe(ReconDayStatus::Closed);
});

it('closes a day without transactions manually with Rp0', function () {
    $this->actingAs(admin())->post(route('recon.merchant-total', today()->toDateString()), ['merchant_total' => 0])->assertRedirect();
    $this->actingAs(admin())->post(route('recon.close', today()->toDateString()))->assertRedirect();

    expect(ReconciliationDay::query()->whereDate('date', today())->first()->status)->toBe(ReconDayStatus::Closed);
});

it('stores a mutation without a transaction as unidentified, linked to a cancellation log', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    app(CheckoutService::class)->cancel($checkout, $kasir, 'Laptop mati');
    $log = AuditLog::query()->where('action', 'pos.cancelled')->firstOrFail();

    $this->actingAs(admin())->post(route('recon.unidentified', today()->toDateString()), [
        'amount' => '5.750', 'note' => 'Dana masuk tanpa transaksi', 'audit_log_id' => $log->id,
    ])->assertRedirect();

    $mutation = BankMutation::query()->firstOrFail();
    expect($mutation->status)->toBe(MutationStatus::Unidentified)
        ->and($mutation->audit_log_id)->toBe($log->id)
        ->and($mutation->payment_id)->toBeNull();
});

it('holds unmatched transactions from payout until matched', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $placement = placementWithStock(stock: 10);
    $admin = admin();
    $held = sell(kasir(), [[$placement, 1]]);

    Carbon::setTestNow('2026-10-23 00:05:00');
    $service = app(ReconciliationService::class);
    $service->markNoMutation($held->payments->first(), $admin, 'Tidak ada di mutasi');
    $period = app(PayoutService::class)->generate();

    expect($held->refresh()->payout_period_id)->toBeNull()
        ->and($period->summary['held'])->toBe(1);
    Carbon::setTestNow();
});

it('lets admin propose and dosen approve TANPA_DANA; full amount sets the status', function () {
    $placement = placementWithStock(stock: 10);
    $transaction = sell(kasir(), [[$placement, 2]]);
    $stockBefore = $placement->refresh()->stock;

    $this->actingAs(admin())->post(route('unfunded.store', $transaction), ['amount' => '20.000', 'reason' => 'x'])->assertSessionHasErrors('amount');
    $this->actingAs(admin())->post(route('unfunded.store', $transaction), ['amount' => '10.000', 'reason' => 'Bukti bayar palsu'])->assertRedirect();
    $claim = UnfundedClaim::query()->firstOrFail();

    $this->actingAs(admin())->post(route('approvals.unfunded', $claim), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(dosen())->post(route('approvals.unfunded', $claim), ['decision' => 'approve'])->assertRedirect();

    expect($transaction->refresh()->status)->toBe(TransactionStatus::Unfunded)
        ->and($placement->refresh()->stock)->toBe($stockBefore);
});

it('keeps partial TANPA_DANA from changing the transaction status', function () {
    $placement = placementWithStock(stock: 10);
    $transaction = sell(kasir(), [[$placement, 2]]);
    $service = app(ReconciliationService::class);

    $claim = $service->proposeUnfunded($transaction, 5000, 'Dana masuk kurang', admin());
    $service->decideUnfunded($claim, dosen(), true, null);

    expect($transaction->refresh()->status)->toBe(TransactionStatus::Paid);
});

it('filters the cashier cancellation log by amount', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);
    $service->cancel($service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]), $kasir, 'Batal A');
    $service->cancel($service->open($kasir, [['placement_id' => $placement->id, 'qty' => 2]]), $kasir, 'Batal B');

    $this->actingAs(dosen())->get(route('audit.cancellations', ['amount' => '10000']))->assertOk()->assertSee('Batal B')->assertDontSee('Batal A');
});

it('lets only admin mark an overpayment as returned, with transfer proof', function () {
    Storage::fake('local');
    $placement = placementWithStock(18500, stock: 5);
    $transaction = sell(kasir(), [[$placement, 1]], [['amount' => 20000]]);
    $overpayment = $transaction->overpayment;

    $this->actingAs(kasir())->post(route('overpayments.return', $overpayment), ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertForbidden();
    $this->actingAs(admin())->post(route('overpayments.return', $overpayment), [])->assertSessionHasErrors('proof');
    $this->actingAs(admin())->post(route('overpayments.return', $overpayment), ['buyer_contact' => '0812xxxx', 'proof' => UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();

    $overpayment->refresh();
    expect($overpayment->status)->toBe(OverpaymentStatus::Returned)
        ->and($overpayment->proof_path)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'overpayment.returned')->value('after'))->toMatchArray(['status' => 'returned', 'excess_amount' => 1500]);
    Storage::disk('local')->assertExists($overpayment->proof_path);

    $this->actingAs(admin())->get(route('overpayments.index'))->assertOk()->assertSee('Rp20.000')->assertSee('Rp1.500');
});
