<?php

use App\Enums\CheckoutStatus;
use App\Models\AuditLog;
use App\Models\Overpayment;
use App\Models\PosCheckout;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\Settings;

it('locks prices on Bayar and blocks a second open checkout with 409', function () {
    $placement = placementWithStock(5000, stock: 10);
    $kasir = kasir();

    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 2, 'price' => 1]]])
        ->assertCreated()
        ->assertJsonPath('checkout.total', 10000)
        ->assertJsonMissingPath('checkout.items.0.purchase_price')
        ->assertJsonMissingPath('checkout.items.0.commission_unit')
        ->assertJsonMissingPath('checkout.items.0.supplier_net_unit');

    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 1]]])->assertStatus(409);
});

it('rejects Bayar when qty exceeds stock unless negative stock is allowed', function () {
    $placement = placementWithStock(stock: 2);
    $kasir = kasir();

    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 3]]])->assertUnprocessable();

    app(Settings::class)->update(['allow_negative_stock' => true], admin());
    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 3]]])->assertCreated();
});

it('saves a LUNAS transaction with sequential numbers, snapshots and stock deduction', function () {
    $risoles = placementWithStock(5000, rakUmum(), 10);
    $esTeh = placementWithStock(4000, kulkas(), 1);
    $kasir = kasir();

    $first = sell($kasir, [[$risoles, 2], [$esTeh, 1]]);
    $second = sell($kasir, [[$risoles, 1]]);

    $date = now()->format('Ymd');
    expect($first->number)->toBe("TRX-{$date}-0001")
        ->and($second->number)->toBe("TRX-{$date}-0002")
        ->and($first->total)->toBe(14500)
        ->and($first->items->firstWhere('placement_id', $esTeh->id)->only(['purchase_price', 'markup_unit', 'cold_fee', 'selling_price', 'is_cold']))
        ->toBe(['purchase_price' => 3400, 'markup_unit' => 600, 'cold_fee' => 500, 'selling_price' => 4500, 'is_cold' => true])
        ->and($risoles->refresh()->stock)->toBe(7)
        ->and($esTeh->refresh()->stock)->toBe(0);
});

it('ignores price changes made after Bayar', function () {
    $placement = placementWithStock(5000, stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);

    $checkout = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $placement->product->update(['base_selling_price' => 9000]);
    $transaction = $service->confirm($checkout, $kasir, [['amount' => 5000, 'reference_number' => '123456']]);

    expect($transaction->total)->toBe(5000)->and($transaction->items->first()->purchase_price)->toBe(4250);
});

it('confirms still when stock has gone negative after Bayar', function () {
    $placement = placementWithStock(stock: 1);
    $service = app(CheckoutService::class);
    $a = kasir();
    $b = kasir();

    $ca = $service->open($a, [['placement_id' => $placement->id, 'qty' => 1]]);
    $cb = $service->open($b, [['placement_id' => $placement->id, 'qty' => 1]]);
    $service->confirm($ca, $a, [['amount' => $ca->total, 'reference_number' => '111111']]);
    $service->confirm($cb, $b, [['amount' => $cb->total, 'reference_number' => '222222']]);

    expect($placement->refresh()->stock)->toBe(-1);
});

it('rejects a reference used in the last 90 days unless an admin approves', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $admin = admin(['username' => 'adminpos']);
    sell($kasir, [[$placement, 1]], [['amount' => 5000, 'reference_number' => '777777']]);

    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $url = route('pos.confirm', $checkout);

    $this->actingAs($kasir)->postJson($url, ['payments' => [['amount' => 5000, 'reference_number' => '777777']]])
        ->assertUnprocessable()->assertJsonValidationErrors('duplicate_reference');
    $this->actingAs($kasir)->postJson($url, ['payments' => [['amount' => 5000, 'reference_number' => '777777']], 'admin_login' => 'adminpos', 'admin_password' => 'salah'])
        ->assertJsonValidationErrors('admin_login');
    $this->actingAs($kasir)->postJson($url, ['payments' => [['amount' => 5000, 'reference_number' => '777777']], 'admin_login' => 'adminpos', 'admin_password' => 'password'])
        ->assertOk();

    expect(AuditLog::query()->where('action', 'payment.duplicate_approved')->where('user_id', $admin->id)->exists())->toBeTrue();
});

it('rejects references with the wrong number of digits', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);

    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [['amount' => 5000, 'reference_number' => '12345']]])
        ->assertJsonValidationErrors('payments.0.reference_number');
});

it('needs a second payment when underpaid and records overpayment', function () {
    $placement = placementWithStock(2500, stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);

    $checkout = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [['amount' => 2300, 'reference_number' => '300001']]])
        ->assertJsonValidationErrors('payments');
    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [
        ['amount' => 2300, 'reference_number' => '300001'], ['amount' => 200, 'reference_number' => '300002'],
    ]])->assertOk();
    expect(Transaction::query()->firstOrFail()->payments)->toHaveCount(2);

    $over = sell($kasir, [[$placement, 1]], [['amount' => 3000, 'reference_number' => '300003']]);
    expect(Overpayment::query()->where('transaction_id', $over->id)->value('amount'))->toBe(500);
});

it('requires a reason to cancel after Bayar and logs the cart', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 2]]);

    $this->actingAs($kasir)->postJson(route('pos.cancel', $checkout), ['reason' => ''])->assertJsonValidationErrors('reason');
    $this->actingAs($kasir)->postJson(route('pos.cancel', $checkout), ['reason' => 'Pembeli batal', 'reference_number' => '445566'])->assertOk();

    $log = AuditLog::query()->where('action', 'pos.cancelled')->firstOrFail();
    expect($checkout->refresh()->status)->toBe(CheckoutStatus::Cancelled)
        ->and($log->after['total'])->toBe(10000)
        ->and($log->after['reference_number'])->toBe('445566')
        ->and($log->after['items'][0]['qty'])->toBe(2)
        ->and($log->user_id)->toBe($kasir->id)
        ->and(Transaction::query()->count())->toBe(0);
});

it('shows a receipt with number, showcase and reference but no purchase price', function () {
    $placement = placementWithStock(4000, kulkas(), 3);
    $kasir = kasir();
    $transaction = sell($kasir, [[$placement, 1]], [['amount' => 5100, 'reference_number' => '654321']]);

    $this->actingAs($kasir)->get(route('pos.receipt', $transaction))->assertOk()
        ->assertSee($transaction->number)
        ->assertSee($placement->product->name.' · Kulkas (dingin)')
        ->assertSee('654321')
        ->assertDontSee('Rp4.000');
});

it('lets a cashier see only their own history; recap is for admin and dosen', function () {
    $placement = placementWithStock(stock: 5);
    $mine = kasir();
    $other = kasir();
    $own = sell($mine, [[$placement, 1]]);
    $theirs = sell($other, [[$placement, 1]]);

    $this->actingAs($mine)->get(route('transactions.index'))->assertSee($own->number)->assertDontSee($theirs->number);
    $this->actingAs($mine)->get(route('transactions.show', $theirs))->assertForbidden();
    $this->actingAs($mine)->get(route('cashier-recap'))->assertForbidden();
    $this->actingAs(dosen())->get(route('cashier-recap'))->assertOk()->assertSee($mine->name);
});

it('flags transactions served by admin and self supplied goods', function () {
    $kasir = kasir(['identity_number' => '2210001']);
    $own = placementWithStock(stock: 5, supplier: Supplier::factory()->create(['type' => 'civitas', 'identity_number' => '2210001']));

    $selfSale = sell($kasir, [[$own, 1]]);
    $adminSale = sell(admin(), [[$own, 1]]);

    expect($selfSale->self_supplied)->toBeTrue()->and($selfSale->served_by_admin)->toBeFalse()
        ->and($adminSale->served_by_admin)->toBeTrue();
    expect(PosCheckout::query()->where('status', 'open')->count())->toBe(0);
});
