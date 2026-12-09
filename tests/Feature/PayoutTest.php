<?php

use App\Enums\PayoutPeriodStatus;
use App\Enums\PayoutStatus;
use App\Enums\RecipientType;
use App\Models\Payout;
use App\Models\PayoutPeriod;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PayoutService;
use App\Services\StockService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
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
    $payable = fn (Supplier $supplier) => $period->supplierPayouts()->where('supplier_id', $supplier->id)->value('payable');

    expect($period->code)->toBe('PCR-20261023')
        ->and($period->starts_at->format('Y-m-d H:i:s'))->toBe('2026-10-16 00:00:00')
        ->and($period->ends_at->format('Y-m-d H:i:s'))->toBe('2026-10-22 23:59:59')
        ->and($payable($s['A']))->toBe(595000)
        ->and($payable($s['B']))->toBe(272000)
        ->and($payable($s['C']))->toBe(425000)
        ->and($period->summary['markup_net'])->toBe(228000)
        ->and($period->summary['cold_net'])->toBe(25000)
        ->and($period->summary['qris_in'])->toBe(1545000)
        ->and($period->summary['left'])->toBe(1545000)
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

    expect($period->supplierPayouts()->value('payable'))->toBe(8500)
        ->and($period->summary['manager_income'])->toBe(-8500)
        ->and($period->summary['balanced'])->toBeTrue();
});

it('carries a negative balance to the next period', function () {
    ['period' => $first, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);
    $service->addAdjustment($first, $s['C'], -475000, 'Potongan uji saldo terbawa', $admin);
    $c = $first->supplierPayouts()->where('supplier_id', $s['C']->id)->first();
    expect($c->payable)->toBe(0)->and($c->carried_out)->toBe(-50000);

    Carbon::setTestNow('2026-10-30 07:00:00');
    reconcileRange(Carbon::parse('2026-10-23'), Carbon::parse('2026-10-29'), $admin);
    $second = $service->generate(Carbon::parse('2026-10-30 00:05'));
    expect($second->supplierPayouts()->where('supplier_id', $s['C']->id)->value('carried_in'))->toBe(-50000)
        ->and($second->summary['balanced'])->toBeTrue();
});

it('keeps manual adjustments on recalculation and requires a reason', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = prdExamplePeriod();
    $service = app(PayoutService::class);

    expect(fn () => $service->addAdjustment($period, $s['A'], 5000, '', $admin))->toThrow(ValidationException::class);
    $service->addAdjustment($period, $s['A'], 5000, 'Koreksi kurang bayar minggu lalu', $admin);
    $service->recalculate($period->refresh(), $admin);

    expect($period->supplierPayouts()->where('supplier_id', $s['A']->id)->value('payable'))->toBe(600000)
        ->and($period->refresh()->summary['balanced'])->toBeTrue();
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
        ->and(fn () => $payout->update(['payable' => 1]))->toThrow(LogicException::class);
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
