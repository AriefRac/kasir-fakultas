<?php

use App\Enums\PayoutLineSource;
use App\Enums\PayoutPeriodStatus;
use App\Enums\PayoutStatus;
use App\Enums\RecipientType;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\PayoutAdjustment;
use App\Models\PayoutPeriod;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PayoutService;
use App\Services\ReconciliationService;
use App\Services\StockService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

afterEach(fn () => Carbon::setTestNow());

/**
 * Contoh PRD v2.0 5.4: periode 16–22 Okt 2026, dibayar Jumat 23 Okt 2026.
 *
 * @return array{period: PayoutPeriod, suppliers: array<string, Supplier>, admin: User}
 */
function prdExamplePeriod(bool $reconcile = true): array
{
    Carbon::setTestNow('2026-10-15 08:00:00');
    $admin = admin();
    $kasir = kasir();
    $suppliers = ['A' => Supplier::factory()->withBank()->create(['name' => 'Supplier A']), 'B' => Supplier::factory()->withBank()->create(['name' => 'Supplier B']), 'C' => Supplier::factory()->withBank()->create(['name' => 'Supplier C'])];
    $risoles = placementWithStock(7000, rakUmum(), 200, $suppliers['A']);
    $esTehKulkas = placementWithStock(4000, kulkas(), 100, $suppliers['B']);
    $esTehRak = placementWithStock(4000, rakUmum(), 100, product: Product::query()->find($esTehKulkas->product_id));
    $brownies = placementWithStock(10000, rakUmum(), 100, $suppliers['C']);

    Carbon::setTestNow('2026-10-19 10:00:00');
    sell($kasir, [[$risoles, 100]]);
    sell($kasir, [[$esTehKulkas, 50]]);
    sell($kasir, [[$esTehRak, 30]]);
    sell($kasir, [[$brownies, 50]]);

    Carbon::setTestNow('2026-10-23 07:00:00');
    if ($reconcile) {
        reconcileRange(Carbon::parse('2026-10-16'), Carbon::parse('2026-10-22'), $admin);
    }
    $period = app(PayoutService::class)->generate(Carbon::parse('2026-10-23 00:05:00'));

    return ['period' => $period->refresh(), 'suppliers' => $suppliers, 'admin' => $admin];
}

it('reproduces the PRD 5.4 example numbers and balances the invariant', function () {
    ['period' => $period, 'suppliers' => $s] = prdExamplePeriod();
    $payout = fn (Supplier $supplier): Payout => $period->supplierPayouts()->where('supplier_id', $supplier->id)->firstOrFail();
    $amounts = fn (Payout $p): array => $p->only(['gross', 'deductions', 'adjustments', 'net']);

    expect($period->code)->toBe('PCR-20261023')
        ->and($period->starts_at->format('Y-m-d H:i:s'))->toBe('2026-10-16 00:00:00')
        ->and($period->ends_at->format('Y-m-d H:i:s'))->toBe('2026-10-22 23:59:59')
        ->and($amounts($payout($s['A'])))->toBe(['gross' => 700000, 'deductions' => 105000, 'adjustments' => 0, 'net' => 595000])
        ->and($amounts($payout($s['B'])))->toBe(['gross' => 320000, 'deductions' => 48000, 'adjustments' => 0, 'net' => 272000])
        ->and($amounts($payout($s['C'])))->toBe(['gross' => 500000, 'deductions' => 75000, 'adjustments' => 0, 'net' => 425000])
        ->and($amounts($period->managerPayout()->firstOrFail()))->toBe(['gross' => 253000, 'deductions' => 0, 'adjustments' => 0, 'net' => 253000])
        ->and($period->summary['commission'])->toBe(228000)
        ->and($period->summary['cold_fee'])->toBe(25000)
        ->and($period->summary['supplier_net'])->toBe(1292000)
        ->and($period->summary['manager_income'])->toBe(253000)
        ->and($period->summary['qris_in'])->toBe(1545000)
        ->and($period->summary['left'])->toBe(1545000)
        ->and($period->summary['right'])->toBe(1545000)
        ->and($period->summary['balanced'])->toBeTrue();
});

it('splits payout lines into base sales, commission, and cold fee sources', function () {
    ['period' => $period, 'suppliers' => $s] = prdExamplePeriod();
    $sources = fn (Payout $p): array => $p->lines->map(fn ($line) => $line->source->value)->unique()->sort()->values()->all();
    $supplierB = $period->supplierPayouts()->with('lines')->where('supplier_id', $s['B']->id)->firstOrFail();
    $manager = $period->managerPayout()->with('lines')->firstOrFail();

    expect(array_map(fn ($c) => $c->value, PayoutLineSource::cases()))->toBe(['base_sales', 'commission', 'cold_fee', 'unfunded', 'stock_loss', 'adjustment', 'mdr'])
        ->and($sources($supplierB))->toBe(['base_sales', 'commission'])
        ->and((int) $supplierB->lines->where('source', PayoutLineSource::BaseSales)->sum('amount'))->toBe(320000)
        ->and((int) $supplierB->lines->where('source', PayoutLineSource::Commission)->sum('amount'))->toBe(-48000)
        ->and($sources($manager))->toBe(['cold_fee', 'commission'])
        ->and((int) $manager->lines->sum('amount'))->toBe(253000);
});

it('drops carried balances from the payout schema', function () {
    foreach (['carried_in', 'carried_out', 'payable'] as $column) {
        expect(Schema::hasColumn('payouts', $column))->toBeFalse();
    }
    expect(method_exists(PayoutService::class, 'carriedBalances'))->toBeFalse();
});

it('holds a transaction whose payment is not matched and pays it in the period it matches', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $admin = admin();
    $placement = placementWithStock(5000, rakUmum(), 10);
    $matched = sell(kasir(), [[$placement, 2]]);
    Carbon::setTestNow('2026-10-20 10:00:00');
    $held = sell(kasir(), [[$placement, 1]]);

    Carbon::setTestNow('2026-10-23 07:00:00');
    matchWithMutation($matched->payments->first(), $admin);
    $service = app(PayoutService::class);
    $first = $service->generate(Carbon::parse('2026-10-23 00:05'));

    expect($first->summary['transactions'])->toBe(1)
        ->and($first->summary['held'])->toBe(1)
        ->and($held->refresh()->payout_period_id)->toBeNull()
        ->and($first->supplierPayouts()->value('net'))->toBe(8500)
        ->and($first->summary['balanced'])->toBeTrue();

    Carbon::setTestNow('2026-10-30 07:00:00');
    matchWithMutation($held->payments->first(), $admin);
    $second = $service->generate(Carbon::parse('2026-10-30 00:05'));

    expect($held->refresh()->payout_period_id)->toBe($second->id)
        ->and($second->supplierPayouts()->value('net'))->toBe(4250)
        ->and($second->summary['qris_in'])->toBe(5000)
        ->and($second->summary['balanced'])->toBeTrue();
});

it('pays the supplier in full for an approved TANPA_DANA claim and charges the manager', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $admin = admin();
    $placement = placementWithStock(5000, rakUmum(), 10);
    sell(kasir(), [[$placement, 2]]);
    $unfunded = sell(kasir(), [[$placement, 1]]);

    Carbon::setTestNow('2026-10-23 07:00:00');
    $recon = app(ReconciliationService::class);
    $recon->markNoMutation($unfunded->payments->first(), $admin, 'Tidak ada di mutasi');
    $claim = $recon->proposeUnfunded($unfunded, 5000, 'Bukti bayar palsu', $admin);
    $recon->decideUnfunded($claim, dosen(), true, null);
    reconcileRange(Carbon::parse('2026-10-16'), Carbon::parse('2026-10-22'), $admin);
    $period = app(PayoutService::class)->generate(Carbon::parse('2026-10-23 00:05'));
    $manager = $period->managerPayout()->firstOrFail();

    expect($period->supplierPayouts()->value('net'))->toBe(12750)
        ->and($manager->only(['gross', 'deductions', 'net']))->toBe(['gross' => 2250, 'deductions' => 5000, 'net' => -2750])
        ->and($period->summary['unfunded'])->toBe(5000)
        ->and($period->summary['qris_in'])->toBe(10000)
        ->and($period->summary['right'])->toBe(10000)
        ->and($period->summary['balanced'])->toBeTrue();
});

it('keeps overpayments out of the invariant', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $admin = admin();
    $placement = placementWithStock(5000, rakUmum(), 10);
    sell(kasir(), [[$placement, 2]], [['amount' => 15000]]);

    Carbon::setTestNow('2026-10-23 07:00:00');
    reconcileRange(Carbon::parse('2026-10-16'), Carbon::parse('2026-10-22'), $admin);
    $period = app(PayoutService::class)->generate(Carbon::parse('2026-10-23 00:05'));

    expect($period->supplierPayouts()->value('net'))->toBe(8500)
        ->and($period->managerPayout()->value('net'))->toBe(1500)
        ->and($period->summary['qris_in'])->toBe(10000)
        ->and($period->summary['balanced'])->toBeTrue();
});

it('is idempotent when the Friday job runs twice', function () {
    Carbon::setTestNow('2026-10-23 00:05:00');
    $this->artisan('payout:generate')->assertSuccessful();
    $this->artisan('payout:generate')->assertSuccessful();

    expect(PayoutPeriod::query()->count())->toBe(1)->and(PayoutPeriod::query()->value('code'))->toBe('PCR-20261023');
});

it('pays suppliers for approved stock loss and reduces manager income', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $placement = placementWithStock(5000, rakUmum(), 10);
    $opname = app(StockService::class)->submitOpname(rakUmum(), [$placement->id => 8], kasir());
    app(StockService::class)->decideOpname($opname, admin(), true);

    Carbon::setTestNow('2026-10-23 07:00:00');
    reconcileRange(Carbon::parse('2026-10-16'), Carbon::parse('2026-10-22'), admin());
    $period = app(PayoutService::class)->generate(Carbon::parse('2026-10-23 00:05'));

    $supplier = $period->supplierPayouts()->with('lines')->firstOrFail();
    expect($opname->lines()->firstOrFail()->supplier_net_snapshot)->toBe(4250)
        ->and($supplier->net)->toBe(8500)
        ->and($supplier->lines->map(fn ($line) => $line->source)->all())->toBe([PayoutLineSource::StockLoss])
        ->and($supplier->lines->first()->amount)->toBe(2 * 4250)
        ->and($period->managerPayout()->value('deductions'))->toBe(8500)
        ->and($period->summary['manager_income'])->toBe(-8500)
        ->and($period->summary['balanced'])->toBeTrue();
});

it('keeps manual adjustments on recalculation and requires a reason', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);

    expect(fn () => $service->addAdjustment($period, $s['A'], 5000, '', $admin))->toThrow(ValidationException::class);
    $service->addAdjustment($period, $s['A'], 5000, 'Koreksi kurang bayar minggu lalu', $admin);
    $service->recalculate($period->refresh(), $admin);

    expect($period->supplierPayouts()->where('supplier_id', $s['A']->id)->value('net'))->toBe(600000)
        ->and($period->managerPayout()->firstOrFail()->only(['adjustments', 'net']))->toBe(['adjustments' => -5000, 'net' => 248000])
        ->and($period->refresh()->summary['balanced'])->toBeTrue();
});

it('rejects an adjustment that makes the supplier net negative and stores nothing', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();

    $this->actingAs($admin)->postJson(route('payouts.adjustments.store', $period), [
        'supplier_id' => $s['C']->id, 'direction' => 'minus', 'amount' => '425.001', 'reason' => 'Potongan melebihi hak',
    ])->assertUnprocessable()->assertJsonValidationErrors('amount');

    expect(fn () => app(PayoutService::class)->addAdjustment($period->refresh(), $s['C'], -425001, 'Potongan melebihi hak', $admin))
        ->toThrow(ValidationException::class);
    expect(PayoutAdjustment::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'payout.adjustment_added')->count())->toBe(0)
        ->and($period->supplierPayouts()->where('supplier_id', $s['C']->id)->value('net'))->toBe(425000)
        ->and($period->refresh()->summary['balanced'])->toBeTrue();
});

it('accepts an adjustment that brings the supplier net to exactly Rp0 and offsets it in the manager row', function () {
    Storage::fake('local');
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);
    $service->addAdjustment($period, $s['C'], -425000, 'Barang C ditarik, hak dibayar lewat jalur lain', $admin);
    $period->refresh();

    expect($period->supplierPayouts()->where('supplier_id', $s['C']->id)->value('net'))->toBe(0)
        ->and($period->managerPayout()->firstOrFail()->only(['adjustments', 'net']))->toBe(['adjustments' => 425000, 'net' => 678000])
        ->and($period->summary['balanced'])->toBeTrue();

    $service->submit($period, $admin);
    $service->decide($period->refresh(), dosen(), true, null);
    foreach ($period->supplierPayouts()->where('net', '>', 0)->get() as $payout) {
        $this->actingAs($admin)->post(route('payouts.transfer', $payout), [
            'status' => 'paid', 'paid_at' => now()->toDateTimeString(), 'transfer_fee' => '0', 'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();
    }

    expect($period->refresh()->status)->toBe(PayoutPeriodStatus::Completed);
});

it('rejects removing an adjustment when the remaining ones make the supplier net negative', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);
    $bonus = $service->addAdjustment($period, $s['C'], 100000, 'Koreksi kurang bayar', $admin);
    $service->addAdjustment($period->refresh(), $s['C'], -500000, 'Potongan titipan rusak', $admin);

    $this->actingAs($admin)->deleteJson(route('payouts.adjustments.destroy', $bonus))->assertUnprocessable()->assertJsonValidationErrors('adjustment');

    expect(PayoutAdjustment::query()->count())->toBe(2)
        ->and($period->supplierPayouts()->where('supplier_id', $s['C']->id)->value('net'))->toBe(25000);
});

it('keeps adjustments on recalculation and re-checks a negative net on recalculate and submit', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);
    $service->addAdjustment($period, $s['C'], -425000, 'Potongan penuh', $admin);

    $recon = app(ReconciliationService::class);
    $recon->reopen($recon->day(Carbon::parse('2026-10-19')), $admin);
    $brownies = Payment::query()->where('amount', 500000)->firstOrFail();
    $recon->markNoMutation($brownies, $admin, 'Ternyata tidak ada di mutasi');
    reconcileRange(Carbon::parse('2026-10-19'), Carbon::parse('2026-10-19'), $admin);

    $this->actingAs($admin)->post(route('payouts.recalculate', $period))->assertSessionHasErrors('period');
    $period->refresh();
    expect(PayoutAdjustment::query()->count())->toBe(1)
        ->and($period->supplierPayouts()->where('supplier_id', $s['C']->id)->value('net'))->toBe(-425000)
        ->and($period->summary['negative_suppliers'])->toBe([$s['C']->id]);

    $this->actingAs($admin)->post(route('payouts.submit', $period))->assertSessionHasErrors('period');
    expect($period->refresh()->status)->toBe(PayoutPeriodStatus::Draft);
});

it('refuses submission while a date in the period is not closed', function () {
    ['period' => $period, 'admin' => $admin] = prdExamplePeriod(reconcile: false);

    $this->actingAs($admin)->post(route('payouts.submit', $period))->assertSessionHasErrors('period');
    expect($period->refresh()->status)->toBe(PayoutPeriodStatus::Draft);
});

it('lets only dosen decide; conflict requires a note; approved payouts are locked', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $this->actingAs($admin)->post(route('payouts.submit', $period))->assertSessionHasNoErrors();
    expect($period->refresh()->status)->toBe(PayoutPeriodStatus::Submitted);

    $s['C']->update(['type' => 'civitas', 'identity_number' => '0055667788']);
    $dosen = dosen(['identity_number' => '0055667788']);

    $this->actingAs($admin)->post(route('payouts.decide', $period), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($dosen)->post(route('payouts.decide', $period), ['decision' => 'approve'])->assertSessionHasErrors('note');
    $this->actingAs($dosen)->post(route('payouts.decide', $period), ['decision' => 'approve', 'note' => 'Saya juga supplier C; angka sudah dicek.'])->assertRedirect();

    $period->refresh();
    $payout = $period->supplierPayouts()->where('supplier_id', $s['A']->id)->first();
    expect($period->status)->toBe(PayoutPeriodStatus::Approved)
        ->and($period->has_conflict)->toBeTrue()
        ->and($payout->account_number)->toBe($s['A']->bankAccount->account_number)
        ->and(fn () => $payout->update(['net' => 1]))->toThrow(LogicException::class);
});

it('marks the period completed only when every supplier above Rp0 is paid', function () {
    Storage::fake('local');
    ['period' => $period, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);
    $service->submit($period, $admin);
    $service->decide($period->refresh(), dosen(), true, null);

    $payouts = $period->supplierPayouts()->get();
    $this->actingAs($admin)->post(route('payouts.transfer', $payouts[0]), ['status' => 'failed', 'paid_at' => now()->toDateTimeString(), 'transfer_fee' => '2.500'])->assertRedirect();
    expect($period->refresh()->status)->toBe(PayoutPeriodStatus::PartiallyPaid);

    foreach ($payouts as $payout) {
        $this->actingAs($admin)->post(route('payouts.transfer', $payout), [
            'status' => 'paid', 'paid_at' => now()->toDateTimeString(), 'transfer_fee' => '2.500', 'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertRedirect();
    }

    expect($period->refresh()->status)->toBe(PayoutPeriodStatus::Completed)
        ->and(Payout::query()->where('recipient_type', RecipientType::Supplier)->where('status', PayoutStatus::Paid)->count())->toBe(3);
});
