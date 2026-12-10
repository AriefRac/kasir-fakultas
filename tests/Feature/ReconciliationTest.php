<?php

use App\Enums\MutationStatus;
use App\Enums\OverpaymentStatus;
use App\Enums\ReconDayStatus;
use App\Enums\ReconStatus;
use App\Enums\TransactionStatus;
use App\Models\AuditLog;
use App\Models\BankMutation;
use App\Models\Payment;
use App\Models\Placement;
use App\Models\ReconciliationDay;
use App\Models\ReconImport;
use App\Models\Transaction;
use App\Models\UnfundedClaim;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PayoutService;
use App\Services\ReconciliationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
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

    matchWithMutation($transaction->payments->first(), $admin);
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

/**
 * Unggah CSV sintetis berformat fixture task 9 dengan baris [waktu, nominal].
 *
 * @param  list<array{0: string, 1: int}>  $rows
 */
function importMutationRows(User $admin, array $rows): TestResponse
{
    $csv = "Waktu Transaksi,ID Transaksi,Nominal,Biaya MDR,Status,Catatan\n";
    foreach ($rows as $index => [$time, $amount]) {
        $csv .= Carbon::parse($time)->format('d/m/Y H:i:s').',GP-'.($index + 1).','.$amount.',,Berhasil,'."\n";
    }

    return test()->actingAs($admin)->post(route('recon.import'), [
        'file' => UploadedFile::fake()->createWithContent('mutasi.csv', $csv),
        'mapping' => [
            'occurred_at' => 'Waktu Transaksi',
            'amount' => 'Nominal',
            'status' => 'Status',
            'success_value' => 'Berhasil',
            'merchant_ref' => 'ID Transaksi',
            'mdr_fee' => 'Biaya MDR',
            'datetime_format' => 'd/m/Y H:i:s',
        ],
    ]);
}

function sellAt(string $time, Placement $placement, ?array $payments = null): Transaction
{
    Carbon::setTestNow($time);

    return sell(kasir(), [[$placement, 1]], $payments);
}

it('auto-matches a balanced cluster in time order right after a CSV import', function () {
    Storage::fake('local');
    $placement = placementWithStock(4000, stock: 10);
    $first = sellAt('2026-10-19 10:01:00', $placement)->payments->first();
    $second = sellAt('2026-10-19 10:03:00', $placement)->payments->first();
    Carbon::setTestNow('2026-10-20 08:00:00');

    importMutationRows(admin(), [['2026-10-19 10:02:00', 4000], ['2026-10-19 10:04:00', 4000]])->assertRedirect();

    $early = BankMutation::query()->where('occurred_at', '2026-10-19 10:02:00')->firstOrFail();
    $late = BankMutation::query()->where('occurred_at', '2026-10-19 10:04:00')->firstOrFail();
    expect($first->refresh()->recon_status)->toBe(ReconStatus::Matched)
        ->and($second->refresh()->recon_status)->toBe(ReconStatus::Matched)
        ->and($early->payment_id)->toBe($first->id)
        ->and($late->payment_id)->toBe($second->id)
        ->and($early->status)->toBe(MutationStatus::Matched)
        ->and(ReconImport::query()->firstOrFail()->only(['matched_count', 'review_count', 'unidentified_count']))
        ->toBe(['matched_count' => 2, 'review_count' => 0, 'unidentified_count' => 0])
        ->and(AuditLog::query()->where('action', 'recon.auto_matched')->exists())->toBeTrue();
    Carbon::setTestNow();
});

it('sends an unbalanced cluster to review on both sides', function () {
    Storage::fake('local');
    $placement = placementWithStock(4000, stock: 10);
    $first = sellAt('2026-10-19 10:01:00', $placement)->payments->first();
    $second = sellAt('2026-10-19 10:03:00', $placement)->payments->first();
    Carbon::setTestNow('2026-10-20 08:00:00');

    importMutationRows(admin(), [['2026-10-19 10:02:00', 4000]])->assertRedirect();

    expect($first->refresh()->recon_status)->toBe(ReconStatus::NeedsReview)
        ->and($second->refresh()->recon_status)->toBe(ReconStatus::NeedsReview)
        ->and(BankMutation::query()->firstOrFail()->status)->toBe(MutationStatus::NeedsReview)
        ->and(ReconImport::query()->firstOrFail()->review_count)->toBe(1);
    Carbon::setTestNow();
});

it('matches a Nominal Kelebihan payment with a mutation of the received amount', function () {
    $placement = placementWithStock(18500, stock: 5);
    $payment = sellAt('2026-10-19 10:00:00', $placement, [['amount' => 20000]])->payments->first();
    $mutation = bankMutation(20000, '2026-10-19 10:01:00');

    app(ReconciliationService::class)->autoMatch(Carbon::parse('2026-10-19'), Carbon::parse('2026-10-19 23:59:59'), admin());

    expect($payment->refresh()->recon_status)->toBe(ReconStatus::Matched)
        ->and($mutation->refresh()->payment_id)->toBe($payment->id);
    Carbon::setTestNow();
});

it('leaves payments of unfunded transactions and mutations on closed days out of autoMatch', function () {
    $admin = admin();
    $service = app(ReconciliationService::class);
    $placement = placementWithStock(4000, stock: 10);
    $unfunded = sellAt('2026-10-19 10:00:00', $placement);
    $service->decideUnfunded($service->proposeUnfunded($unfunded, 4000, 'Bukti palsu', $admin), dosen(), true, null);
    $unfundedMutation = bankMutation(4000, '2026-10-19 10:01:00');

    $service->closeEmptyDays(Carbon::parse('2026-10-18'), Carbon::parse('2026-10-18'), $admin);
    $lateMutation = bankMutation(5000, '2026-10-18 23:58:00');
    $nextDay = sellAt('2026-10-19 00:02:00', placementWithStock(5000, stock: 5))->payments->first();

    $service->autoMatch(Carbon::parse('2026-10-18'), Carbon::parse('2026-10-19 23:59:59'), $admin);

    expect($unfunded->payments->first()->refresh()->recon_status)->toBe(ReconStatus::Unreconciled)
        ->and($unfundedMutation->refresh()->status)->toBe(MutationStatus::Unidentified)
        ->and($lateMutation->refresh()->status)->toBe(MutationStatus::Unidentified)
        ->and($nextDay->refresh()->recon_status)->toBe(ReconStatus::Unreconciled);
    Carbon::setTestNow();
});

it('matches manually: same amount works, a different amount needs a note, leftovers leave review', function () {
    $admin = admin();
    $placement = placementWithStock(4000, stock: 10);
    $first = sellAt('2026-10-19 10:01:00', $placement)->payments->first();
    $second = sellAt('2026-10-19 10:03:00', $placement)->payments->first();
    $mutation = bankMutation(4000, '2026-10-19 10:02:00');
    $service = app(ReconciliationService::class);
    $service->autoMatch(Carbon::parse('2026-10-19'), Carbon::parse('2026-10-19 23:59:59'), $admin);
    expect($second->refresh()->recon_status)->toBe(ReconStatus::NeedsReview);
    $this->actingAs($admin)->get(route('recon.show', '2026-10-19'))->assertOk()->assertSee('Perlu tinjauan')->assertSee('name="mutation_id"', false);

    $this->actingAs($admin)->post(route('recon.payment', $first), ['action' => 'match', 'mutation_id' => $mutation->id])->assertRedirect();

    expect($first->refresh()->recon_status)->toBe(ReconStatus::Matched)
        ->and($mutation->refresh()->payment_id)->toBe($first->id)
        ->and($mutation->status)->toBe(MutationStatus::Matched)
        ->and($second->refresh()->recon_status)->toBe(ReconStatus::Unreconciled);

    $short = bankMutation(3500, '2026-10-19 10:04:00');
    $this->actingAs($admin)->post(route('recon.payment', $second), ['action' => 'match', 'mutation_id' => $short->id])->assertSessionHasErrors('note');
    expect($second->refresh()->recon_status)->toBe(ReconStatus::Unreconciled);
    $this->actingAs($admin)->post(route('recon.payment', $second), ['action' => 'match', 'mutation_id' => $short->id, 'note' => 'Dana masuk kurang Rp500'])->assertRedirect();
    expect($second->refresh()->recon_status)->toBe(ReconStatus::Matched)
        ->and(AuditLog::query()->where('action', 'recon.payment_matched')->latest('id')->value('after'))
        ->toMatchArray(['mutation_amount' => 3500, 'note' => 'Dana masuk kurang Rp500']);

    $this->actingAs($admin)->post(route('recon.payment', $second), ['action' => 'reset'])->assertRedirect();
    expect($short->refresh()->payment_id)->toBeNull()
        ->and($short->status)->toBe(MutationStatus::Unidentified)
        ->and($second->refresh()->recon_status)->toBe(ReconStatus::Unreconciled);
    Carbon::setTestNow();
});

it('closes a day only without unchecked or in-review items, merchant total optional', function () {
    $admin = admin();
    $placement = placementWithStock(4000, stock: 10);
    $first = sellAt('2026-10-19 10:01:00', $placement)->payments->first();
    sellAt('2026-10-19 10:03:00', $placement);
    $mutation = bankMutation(4000, '2026-10-19 10:02:00');
    $service = app(ReconciliationService::class);
    $service->autoMatch(Carbon::parse('2026-10-19'), Carbon::parse('2026-10-19 23:59:59'), $admin);

    $this->actingAs($admin)->post(route('recon.close', '2026-10-19'))->assertSessionHasErrors('day');

    $service->matchManually($first, $mutation, $admin);
    $service->markNoMutation(Payment::query()->where('recon_status', ReconStatus::Unreconciled)->firstOrFail(), $admin, 'Tidak ada di mutasi');
    $this->actingAs($admin)->post(route('recon.close', '2026-10-19'))->assertSessionHasNoErrors();

    expect(ReconciliationDay::query()->whereDate('date', '2026-10-19')->firstOrFail())
        ->status->toBe(ReconDayStatus::Closed)
        ->merchant_total->toBeNull();
    Carbon::setTestNow();
});

it('lets only admin run autoMatch and manual actions; dosen may view', function () {
    $placement = placementWithStock(4000, stock: 10);
    $payment = sellAt('2026-10-19 10:01:00', $placement)->payments->first();
    $mutation = bankMutation(4000, '2026-10-19 10:02:00');

    foreach ([kasir(), dosen()] as $user) {
        $this->actingAs($user)->post(route('recon.match-all', '2026-10-19'))->assertForbidden();
        $this->actingAs($user)->post(route('recon.payment', $payment), ['action' => 'match', 'mutation_id' => $mutation->id])->assertForbidden();
    }
    $this->actingAs(dosen())->get(route('recon.show', '2026-10-19'))->assertOk();
    $this->actingAs(kasir())->get(route('recon.show', '2026-10-19'))->assertForbidden();

    $this->actingAs(admin())->post(route('recon.match-all', '2026-10-19'))->assertRedirect();
    expect($payment->refresh()->recon_status)->toBe(ReconStatus::Matched);
    Carbon::setTestNow();
});

it('has a needs_review case in both reconciliation enums', function () {
    expect(ReconStatus::from('needs_review'))->toBe(ReconStatus::NeedsReview)
        ->and(MutationStatus::from('needs_review'))->toBe(MutationStatus::NeedsReview);
});
