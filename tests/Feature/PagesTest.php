<?php

use App\Models\PayoutPeriod;
use App\Models\Refund;
use App\Models\StockOpname;
use App\Models\StockReceipt;
use App\Services\CheckoutService;
use App\Services\PayoutService;
use App\Services\RefundService;
use App\Services\StockService;

/**
 * Smoke test: setiap halaman terbuka untuk role yang berhak dengan data contoh.
 */
beforeEach(function () {
    $this->admin = admin();
    $this->dosen = dosen();
    $this->kasir = kasir();
    $this->placement = placementWithStock(4000, rakUmum(), 20);
    $this->cold = placementWithStock(4000, kulkas(), 10, product: $this->placement->product);
    $this->transaction = sell($this->kasir, [[$this->placement, 2], [$this->cold, 1]]);
    $this->refund = app(RefundService::class)->request($this->transaction, $this->kasir, [$this->transaction->items->first()->id => ['qty' => 1]], 'Uji');
    $this->opname = app(StockService::class)->submitOpname(rakUmum(), [$this->placement->id => 18], $this->admin);
    $this->period = app(PayoutService::class)->generate();
    $checkout = app(CheckoutService::class);
    $checkout->cancel($checkout->open($this->kasir, [['placement_id' => $this->placement->id, 'qty' => 1]]), $this->kasir, 'Uji batal');
});

it('opens every admin page', function () {
    $p = $this->placement;
    $routes = [
        route('dashboard'), route('pos.index'), route('pos.receipt', $this->transaction), route('transactions.index'),
        route('transactions.index', ['q' => $this->transaction->payments->first()->reference_number]),
        route('transactions.show', $this->transaction), route('cashier-recap'), route('stock.index'), route('stock.movements'),
        route('stock.receipts.create', ['supplier' => $p->product->supplier_id]), route('stock.receipts.show', StockReceipt::query()->first()),
        route('stock.transfers.create'), route('stock.outgoing.create'), route('stock.opnames.index'),
        route('stock.opnames.create', ['showcase' => rakUmum()->id]), route('stock.opnames.show', $this->opname),
        route('recon.index'), route('recon.show', today()->toDateString()), route('overpayments.index'),
        route('payouts.index'), route('payouts.show', $this->period), route('refunds.index'), route('refunds.show', $this->refund),
        route('products.index'), route('products.create'), route('products.show', $p->product), route('products.edit', $p->product),
        route('placements.edit', $p), route('suppliers.index'), route('suppliers.create'), route('suppliers.show', $p->product->supplier),
        route('suppliers.edit', $p->product->supplier), route('showcases.index'), route('showcases.create'), route('showcases.edit', rakUmum()),
        route('users.index'), route('users.create'), route('users.edit', $this->kasir), route('settings.edit'),
        route('audit.index'), route('audit.cancellations'), route('reports.index'), route('password.edit'),
    ];

    foreach ($routes as $url) {
        $this->actingAs($this->admin)->get($url)->assertOk();
    }
});

it('opens the dosen approval inbox tabs and supervision pages', function () {
    foreach (['refund', 'payout', 'unfunded', 'markup', 'opname', 'account', 'bank'] as $tab) {
        $this->actingAs($this->dosen)->get(route('approvals.index', ['tab' => $tab]))->assertOk();
    }
    $this->actingAs($this->dosen)->get(route('approvals.index', ['tab' => 'refund']))->assertSee($this->refund->code);
    $this->actingAs($this->dosen)->get(route('approvals.index', ['tab' => 'opname']))->assertSee($this->opname->code);

    foreach ([route('dashboard'), route('payouts.show', $this->period), route('stock.opnames.show', $this->opname), route('refunds.show', $this->refund), route('products.index'), route('settings.edit'), route('recon.index'), route('reports.index')] as $url) {
        $this->actingAs($this->dosen)->get($url)->assertOk();
    }
    $this->actingAs($this->dosen)->get(route('pos.index'))->assertForbidden();
});

it('opens cashier pages and blocks admin-only ones', function () {
    foreach ([route('pos.index'), route('transactions.index'), route('transactions.show', $this->transaction), route('stock.index'), route('stock.receipts.create'), route('stock.opnames.index'), route('reports.index')] as $url) {
        $this->actingAs($this->kasir)->get($url)->assertOk();
    }
    foreach ([route('dashboard'), route('payouts.index'), route('recon.index'), route('settings.edit'), route('audit.index'), route('suppliers.index')] as $url) {
        $this->actingAs($this->kasir)->get($url)->assertForbidden();
    }
});

it('restores an open checkout on the POS page so it cannot be lost', function () {
    $open = app(CheckoutService::class)->open($this->kasir, [['placement_id' => $this->placement->id, 'qty' => 1]]);

    $this->actingAs($this->kasir)->get(route('pos.index'))->assertOk()->assertSee($open->id);
    expect(PayoutPeriod::query()->count())->toBe(1)->and(Refund::query()->count())->toBe(1)->and(StockOpname::query()->count())->toBe(1);
});
