<?php

use App\Enums\MovementStatus;
use App\Enums\OpnameStatus;
use App\Models\Placement;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockReceipt;
use App\Services\StockService;
use Illuminate\Validation\ValidationException;

function assertStockInvariant(): void
{
    foreach (Placement::all() as $placement) {
        $sum = (int) StockMovement::query()->where('placement_id', $placement->id)->where('status', MovementStatus::Verified)->sum('qty');
        expect($placement->stock)->toBe($sum);
    }
}

it('records goods in and produces a receipt; the cashier PDF has no purchase price version', function () {
    $placement = placementWithStock(stock: 0);
    $kasir = kasir();

    $this->actingAs($kasir)->post(route('stock.receipts.store'), [
        'supplier_id' => $placement->product->supplier_id,
        'lines' => [['placement_id' => $placement->id, 'qty' => 12, 'expiry_date' => now()->addWeek()->toDateString()]],
    ])->assertRedirect();

    $receipt = StockReceipt::query()->firstOrFail();
    expect($placement->refresh()->stock)->toBe(12);

    $this->actingAs($kasir)->get(route('stock.receipts.pdf', $receipt))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($kasir)->get(route('stock.receipts.pdf', [$receipt, 'versi' => 'admin']))->assertForbidden();
    $this->actingAs(admin())->get(route('stock.receipts.pdf', [$receipt, 'versi' => 'admin']))->assertOk();
    assertStockInvariant();
});

it('transfers between placements of the same product only', function () {
    $from = placementWithStock(4000, rakUmum(), 10);
    $to = Placement::factory()->for($from->product)->for(kulkas())->create();
    $other = placementWithStock(3000, kulkas(), 5);
    $service = app(StockService::class);

    $service->transfer($from, $to, 4, admin());
    expect($from->refresh()->stock + $to->refresh()->stock)->toBe(10)
        ->and($to->stock)->toBe(4);

    expect(fn () => $service->transfer($from, $other, 1, admin()))->toThrow(ValidationException::class);
    assertStockInvariant();
});

it('keeps cashier damage records pending until an admin verifies; admin input is verified at once', function () {
    $placement = placementWithStock(stock: 10);
    $kasir = kasir();

    $this->actingAs($kasir)->post(route('stock.outgoing.store'), ['type' => 'damaged', 'placement_id' => $placement->id, 'qty' => 2, 'note' => 'Penyok'])->assertRedirect();
    $movement = StockMovement::query()->where('type', 'damaged')->firstOrFail();
    expect($movement->status)->toBe(MovementStatus::Pending)->and($placement->refresh()->stock)->toBe(10);

    $this->actingAs($kasir)->post(route('stock.movements.verify', $movement), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(admin())->post(route('stock.movements.verify', $movement), ['decision' => 'approve'])->assertRedirect();
    expect($placement->refresh()->stock)->toBe(8);

    $this->actingAs(admin())->post(route('stock.outgoing.store'), ['type' => 'expired', 'placement_id' => $placement->id, 'qty' => 1, 'note' => 'Lewat tanggal'])->assertRedirect();
    expect($placement->refresh()->stock)->toBe(7);
    assertStockInvariant();
});

it('routes opname approval: cashier → admin, admin → dosen, never the counter', function () {
    $placement = placementWithStock(5000, rakUmum(), 10);
    $service = app(StockService::class);
    $kasir = kasir();
    $admin = admin();

    $kasirOpname = $service->submitOpname(rakUmum(), [$placement->id => 9], $kasir);
    $this->actingAs(dosen())->post(route('stock.opnames.decide', $kasirOpname), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($admin)->post(route('stock.opnames.decide', $kasirOpname), ['decision' => 'approve'])->assertRedirect();
    expect($placement->refresh()->stock)->toBe(9)
        ->and($kasirOpname->lines()->first()->purchase_price_snapshot)->toBe(5000);

    $adminOpname = $service->submitOpname(rakUmum(), [$placement->id => 7], $admin);
    $this->actingAs($admin)->post(route('stock.opnames.decide', $adminOpname), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(admin())->post(route('stock.opnames.decide', $adminOpname), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(dosen())->post(route('stock.opnames.decide', $adminOpname), ['decision' => 'approve'])->assertRedirect();

    expect($placement->refresh()->stock)->toBe(7)
        ->and(StockOpname::query()->where('status', OpnameStatus::Approved)->count())->toBe(2);
    assertStockInvariant();
});

it('keeps placement stock equal to the sum of verified movements after sales and refunds', function () {
    $placement = placementWithStock(stock: 20);
    $kasir = kasir();
    sell($kasir, [[$placement, 3]]);
    sell($kasir, [[$placement, 2]]);

    expect($placement->refresh()->stock)->toBe(15);
    assertStockInvariant();
});
