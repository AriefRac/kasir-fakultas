<?php

use App\Enums\PayoutLineSource;
use App\Enums\StockMovementType;
use App\Enums\TransactionStatus;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * PRD v2.0 §2.2 & §6.6: refund pembeli dihapus, transaksi LUNAS bersifat final.
 */
it('registers no refund routes', function () {
    foreach (['refunds.index', 'refunds.show', 'refunds.proof', 'refunds.decide', 'refunds.pay', 'refunds.store'] as $name) {
        expect(Route::has($name))->toBeFalse("Route {$name} masih terdaftar");
    }

    $transaction = sell(kasir(), [[placementWithStock(stock: 5), 1]]);

    $this->actingAs(admin())->get('/refund')->assertNotFound();
    $this->actingAs(admin())->post("/transaksi/{$transaction->id}/refund", [])->assertNotFound();
});

it('shows no refund action on the transaction page or in the dosen inbox', function () {
    $kasir = kasir();
    $transaction = sell($kasir, [[placementWithStock(stock: 5), 1]]);

    foreach ([admin(), $kasir] as $user) {
        $this->actingAs($user)->get(route('transactions.show', $transaction))
            ->assertOk()->assertDontSee('Refund')->assertDontSee('refund');
    }

    $this->actingAs(dosen())->get(route('approvals.index'))
        ->assertOk()->assertDontSee('Refund')->assertDontSee('refund');
});

it('drops refund states, movement types, payout sources, and tables', function () {
    expect(array_map(fn ($c) => $c->value, TransactionStatus::cases()))->toBe(['paid', 'unfunded'])
        ->and(array_map(fn ($c) => $c->value, StockMovementType::cases()))->not->toContain('refund_restock')
        ->and(array_map(fn ($c) => $c->value, PayoutLineSource::cases()))->not->toContain('refund')
        ->and(class_exists('App\\Models\\Refund'))->toBeFalse()
        ->and(Schema::hasTable('refunds'))->toBeFalse()
        ->and(Schema::hasTable('refund_items'))->toBeFalse()
        ->and(Schema::hasColumn('transaction_items', 'qty_refunded'))->toBeFalse();
});
